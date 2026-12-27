<?php

namespace App\Services\Imports;

use App\Enums\CanalIdentityMode;
use App\Enums\CanalRole;
use App\Enums\ModelStatus;
use App\Enums\RegistrationSource;
use App\Models\Canal;
use App\Models\Municipality;
use App\Models\User;
use App\Services\Canals\CanalAuditor;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ImportedCanalManager
{
    public function __construct(
        private readonly ImportedProfileDescriber $describer = new ImportedProfileDescriber,
        private readonly DuplicateResolver $duplicates = new DuplicateResolver,
    ) {}

    /**
     * @param  string|null  $website  web organizátora z OrganizerWebsiteFinder —
     *                                zberný kanál ho ignoruje, dostane web zdroja
     */
    public function resolveOrCreate(string $canalName, ?string $detectedName, string $sourceOrigin, ?string $website = null): Canal
    {
        // Fuzzy name lookup: AI-detected organizer name matched against existing canals
        if ($detectedName !== null) {
            $existing = $this->findByFuzzyName($detectedName);
            if ($existing instanceof Canal) {
                // Prevzatý kanál spravuje organizátor — import doň len
                // priraďuje podujatia, dáta ani vlastníka nemení.
                if ($existing->isClaimed()) {
                    return $existing;
                }

                if ($website !== null && empty($existing->website)) {
                    $existing->update(['website' => $website]);
                }

                $this->ensureSystemOwnership($existing);

                return $existing->fresh();
            }

            // A named organizer that has no existing match gets its own canal by
            // slug. It must never fall into the "website == source origin" bucket
            // below: that bucket is shared by every event from this scraper with
            // no detected name, and would otherwise pull unrelated organizers in.
            $existing = Canal::query()
                ->where('slug', Str::slug($canalName))
                ->first();
        } else {
            // Žiadny organizátor sa nenašiel: podujatie patrí do jedného
            // zberného kanála na zdroj, pomenovaného po hostovi (vyveska.sk).
            // Hľadá sa výlučne podľa slugu toho mena — $canalName je v tejto
            // vetve vždy hostLabel(), takže zhoda je deterministická.
            //
            // Pôvodné `->where('website', $sourceOrigin)` bola tichá zámena:
            // website == origin zdroja nesie KAŽDÝ importovaný kanál z toho
            // scrapera, teda aj každý reálny organizátor. ->first() preto
            // vrátil kanál s najnižším id a všetky nepriradené podujatia sa
            // nalepili naň — na tkkbs.sk skončilo 21 podujatí (Godzone tour,
            // HONTfest, Lurdy…) pod kanálom „Františkáni“, na ecav.sk pod
            // „Rada pre ekumenizmus Bratislavskej arcidiecézy“.
            $existing = Canal::query()
                ->where('slug', Str::slug($canalName))
                ->first();
        }

        // Pomenovaný organizátor, ktorého nenašla ani presná, ani „holá" zhoda:
        // skôr než založíme nový kanál, overíme, či nejde o ten istý subjekt
        // pod iným zápisom ("Farnosť Nitra – Kalvária" vs "Kalvária Nitra").
        if (! $existing instanceof Canal && $detectedName !== null) {
            $existing = $this->duplicates->findCanal($canalName, $website);
        }

        if ($existing?->isClaimed()) {
            return $existing;
        }

        if ($existing) {
            $updates = [];

            if ($detectedName !== null && $this->shouldUpgradeName($existing->name, $detectedName, $sourceOrigin)) {
                $updates['name'] = $detectedName;
            }

            // Web zdroja patrí len zbernému kanálu. Menovanému organizátorovi
            // by v kontakte svietila „www.vyveska.sk", hoci s ňou nemá nič
            // spoločné — dostane len web, ktorý sa naozaj dohľadal, alebo nič.
            if (empty($existing->website)) {
                $fill = $detectedName === null ? $sourceOrigin : $website;

                if ($fill !== null) {
                    $updates['website'] = $fill;
                }
            }

            if ($updates !== []) {
                $existing->update($updates);
            }

            $this->ensureSystemOwnership($existing);

            return $existing->fresh();
        }

        $canal = Canal::query()->create([
            // Obec sa pri zakladaní kanála ešte nevie — miesto sa rieši až po ňom.
            // Doplní ju CanalSeatDeriver, keď bude jasné, kde sa podujatia konajú.
            'municipality_id' => Municipality::nationwideId(),
            'name' => $canalName,
            'title_prefix' => null,
            'title_suffix' => null,
            'body' => $this->describer->forCanal($detectedName ?? $canalName, $sourceOrigin),
            'published_at' => now(),
            'status' => ModelStatus::Published->value,
            'website' => $detectedName === null ? $sourceOrigin : $website,
            'registration_source' => RegistrationSource::IMPORT->value,
            // Importované kanály nikdy nie sú osobné — patria organizátorovi
            // (farnosť, mesto, klub), nie fyzickej osobe, ktorá sa registrovala.
            'identity_mode' => CanalIdentityMode::Organization->value,
        ]);

        $this->duplicates->markCreated($canal);
        $this->ensureSystemOwnership($canal);

        return $canal->fresh();
    }

    /**
     * Vyhradený systémový účet, ktorý drží technické vlastníctvo neprevzatých
     * importovaných a systémových kanálov. Nemá rolu `super-admin`, neprihlasuje
     * sa a nedostáva e-maily ani notifikácie — osobný dashboard administrátorov
     * tak ostáva čistý len s ich vlastnými kanálmi.
     */
    public function systemOwner(): User
    {
        $email = (string) config('canals.system_owner.email', 'system@tixio.eu');

        $systemUser = User::withTrashed()
            ->where('registered_via', 'system')
            ->orderBy('id')
            ->first()
            ?? User::withTrashed()->where('email', $email)->first();

        if ($systemUser instanceof User) {
            if ($systemUser->trashed()) {
                $systemUser->restore();
            }

            if ($systemUser->registered_via !== 'system') {
                $systemUser->forceFill(['registered_via' => 'system'])->save();
            }

            return $systemUser;
        }

        return User::withoutEvents(function () use ($email): User {
            $user = new User;
            $user->forceFill([
                'uuid' => (string) Str::uuid(),
                'email' => $email,
                'password' => Hash::make(Str::random(64)),
                'registered_via' => 'system',
                'email_verified_at' => null,
                'blocked_at' => now(),
                'blocked_reason' => 'Systémový účet pre neprevzaté importy',
                'status' => ModelStatus::Published->value,
                'canal_id' => null,
            ]);
            $user->save();

            return $user;
        });
    }

    private function ensureSystemOwnership(Canal $canal): void
    {
        $systemOwner = $this->systemOwner();

        // Rola musí ísť s `is_owner` ruka v ruke (viď App\Enums\CanalRole).
        $changes = $systemOwner->canals()->syncWithoutDetaching([
            $canal->id => [
                'is_owner' => true,
                'role' => CanalRole::Owner->value,
                'status' => ModelStatus::Published->value,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $systemOwner->canals()->updateExistingPivot($canal->id, [
            'is_owner' => true,
            'role' => CanalRole::Owner->value,
            'status' => ModelStatus::Published->value,
            'updated_at' => now(),
        ]);

        // Práva sa kešujú na používateľa — bez zabudnutia by v tej istej
        // požiadavke ostala platiť rola spred priradenia.
        $systemOwner->forgetCanalRoles();

        if ($changes['attached'] !== []) {
            app(CanalAuditor::class)->memberChanged($canal, $systemOwner, null, CanalRole::Owner, notify: false, context: ['reason' => 'import_technical_owner']);
        }
    }

    private function findByFuzzyName(string $name): ?Canal
    {
        $slug = Str::slug($name);
        $canal = Canal::query()
            ->where(function ($q) use ($name, $slug) {
                $q->where('slug', $slug)->orWhere('name', $name);
            })
            ->orderBy('id')
            ->first();

        if ($canal instanceof Canal) {
            return $canal;
        }

        // LIKE '%nový názov%' zaberie len vtedy, keď je existujúci názov dlhší.
        // Keď AI pridá alias v zátvorke — "Spoločenstvo evanjelických žien"
        // → "… žien (SEŽ)" — je dlhší ten nový a zhoda zlyhá, takže vznikne
        // druhý kanál pre tú istú organizáciu. Porovnanie holých slugov to
        // podchytí v oboch smeroch (aj "ACN – Pomoc" vs "ACN .- Pomoc").
        $canal = ImportedNameMatcher::firstByBaseName(Canal::query(), $name);

        if ($canal instanceof Canal) {
            return $canal;
        }

        // Voľné "obsahuje" je až posledná záchrana a nesmie rozhodovať o
        // krátkych názvoch: „Dom Quo Vadis" je obsiahnutý v názvoch ako
        // „Múzeum obetí komunizmu, ÚPN a Dom Quo Vadis", takže podujatia Domu
        // Quo Vadis končili pod cudzím organizátorom.
        if (mb_strlen($name) < 25) {
            return null;
        }

        return Canal::query()
            ->where('name', 'like', '%'.addslashes(Str::limit($name, 100, '')).'%')
            ->orderBy('id')
            ->first();
    }

    private function shouldUpgradeName(string $currentName, string $detectedName, string $sourceOrigin): bool
    {
        $current = trim($currentName);
        $detected = trim($detectedName);

        if ($detected === '' || mb_strtolower($current) === mb_strtolower($detected)) {
            return false;
        }

        $host = preg_replace('/^https?:\/\//i', '', $sourceOrigin) ?? $sourceOrigin;
        $host = preg_replace('/^www\./i', '', $host) ?? $host;

        return mb_strtolower($current) === mb_strtolower($host);
    }
}
