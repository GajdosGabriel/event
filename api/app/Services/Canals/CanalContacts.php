<?php

namespace App\Services\Canals;

use App\Models\Canal;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\CanalFollowerMessage;
use App\Services\SystemLog\Recorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Kontakty kanála (napr. členov zboru): kto sa zaregistruje s takou adresou,
 * má kanál rovno medzi sledovanými — ticho, bez jediného e-mailu.
 *
 * Pravidlá:
 * - z adresy sa ukladá len odtlačok; popri ňom meno (alebo maskovaná adresa);
 * - páruje sa výhradne s **overeným** e-mailom účtu, inak by registrácia
 *   cudzej adresy prezradila, do ktorého zboru jej majiteľ patrí;
 * - kto sledovanie raz zrušil, import mu ho znova nezapne;
 * - správca vidí, kto zo zoznamu má overený účet a kanál sleduje; kto
 *   sledovanie zruší, javí sa ako nezaregistrovaný.
 */
class CanalContacts
{
    /** Strop jedného kanála. */
    public const LIMIT = 3000;

    /** Po koľkých mesiacoch od posledného importu zmizne nezaregistrovaný kontakt. */
    public const KEEP_MONTHS = 12;

    public function __construct(private CanalFollowing $following) {}

    /**
     * @param  list<array{email: string, name?: string|null}>  $contacts  platné adresy
     */
    public function import(Canal $canal, array $contacts, ?User $actor = null): void
    {
        abort_if($this->isBlocked($canal), 403, __('canal_team.contacts_blocked'));

        $rows = collect($contacts)
            ->map(function (array $contact) {
                $email = mb_strtolower(trim($contact['email']));

                return ['email' => $email, 'hash' => Subscription::hashEmail($email), 'name' => trim((string) ($contact['name'] ?? ''))];
            })
            // Pri zdvojenej adrese vyhrá riadok s menom.
            ->sortBy(fn (array $row) => $row['name'] !== '')
            ->keyBy('hash');

        // Kto požiadal o výmaz, sa späť nedostane — a správca sa to nedozvie.
        $rows = $rows->except(DB::table('canal_contact_suppressions')
            ->whereIn('email_hash', $rows->keys())->pluck('email_hash')->all());

        $known = DB::table('canal_contacts')->where('canal_id', $canal->id)->pluck('email_hash');
        $new = $rows->except($known->all());

        abort_if($known->count() + $new->count() > self::LIMIT, 422, __('canal_team.contacts_limit', ['limit' => self::LIMIT]));

        DB::table('canal_contacts')->insertOrIgnore($new->map(fn (array $row) => [
            'canal_id' => $canal->id,
            'email_hash' => $row['hash'],
            'name' => $row['name'] !== '' ? $row['name'] : $this->mask($row['email']),
            'added_by' => $actor?->id,
            'created_at' => now(),
        ])->values()->all());

        // Doklad o importe a potvrdení správcu (bez adries).
        Recorder::info('contacts', 'imported', 'Import kontaktov s potvrdením správcu', status: 'ok',
            userId: $actor?->id, subject: $canal, context: ['canal_id' => $canal->id, 'new' => $new->count(), 'sent' => $rows->count()]);

        // Opakovaný import potvrdzuje, že kontakt stále platí — rok plynie odznova.
        DB::table('canal_contacts')->where('canal_id', $canal->id)
            ->whereIn('email_hash', $rows->only($known->all())->keys())
            ->update(['created_at' => now()]);

        // Opakovaný import smie doplniť či opraviť meno.
        foreach ($rows->only($known->all())->where('name', '!=', '') as $row) {
            DB::table('canal_contacts')->where('canal_id', $canal->id)->where('email_hash', $row['hash'])
                ->update(['name' => $row['name']]);
        }

        // Kto účet už má, nečaká na ďalšiu registráciu.
        User::query()
            ->whereNotNull('email_verified_at')
            ->whereIn('email', $rows->pluck('email'))
            ->get()
            ->each(fn (User $user) => $this->following->followSilently($canal, $user->email));
    }

    /**
     * @return list<array{id: int, name: string, registered: bool}>
     */
    public function list(Canal $canal): array
    {
        $contacts = DB::table('canal_contacts')->where('canal_id', $canal->id)->orderBy('name')->get(['id', 'name', 'email_hash']);

        $followers = Subscription::query()->active()
            ->where('subscribable_type', Canal::class)
            ->where('subscribable_id', $canal->id)
            ->whereIn('email_hash', $contacts->pluck('email_hash'))
            ->pluck('email');

        $registered = User::query()
            ->whereNotNull('email_verified_at')
            ->whereIn('email', $followers)
            ->pluck('email')
            ->mapWithKeys(fn (string $email) => [Subscription::hashEmail($email) => true]);

        return $contacts->map(fn (object $contact) => [
            'id' => (int) $contact->id,
            'name' => $contact->name,
            'registered' => $registered->has($contact->email_hash),
        ])->all();
    }

    /**
     * Koľko ľudí kanál sleduje: `emails` dostávajú novinky e-mailom, `silent`
     * sú z importu kontaktov (len majú kanál medzi sledovanými).
     *
     * @return array{total: int, emails: int, silent: int}
     */
    public function followerStats(Canal $canal): array
    {
        $rows = Subscription::query()->active()
            ->where('subscribable_type', Canal::class)
            ->where('subscribable_id', $canal->id)
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN silent = 1 THEN 1 ELSE 0 END) as silent')
            ->first();

        $total = (int) ($rows->total ?? 0);
        $silent = (int) ($rows->silent ?? 0);

        return ['total' => $total, 'emails' => $total - $silent, 'silent' => $silent];
    }

    /**
     * Správa sledovateľom, ktorí dostávajú e-maily (nie tichým z importu).
     * Najviac raz za týždeň na kanál — limit sa rezervuje atomicky, aby
     * dvojklik neposlal správu dvakrát.
     *
     * @return int počet adresátov
     */
    public function messageFollowers(Canal $canal, string $subject, string $body, ?User $actor = null): int
    {
        $subscriptions = Subscription::query()->active()
            ->where('subscribable_type', Canal::class)
            ->where('subscribable_id', $canal->id)
            ->whereNotNull('confirmed_at')
            ->where('silent', false)
            ->get();

        abort_if($subscriptions->isEmpty(), 422, __('canal_team.followers_message_none'));

        $reserved = DB::table('canals')->where('id', $canal->id)
            ->where(fn ($q) => $q->whereNull('followers_messaged_at')->orWhere('followers_messaged_at', '<=', now()->subDays(7)))
            ->update(['followers_messaged_at' => now()]);

        abort_if($reserved === 0, 429, __('canal_team.followers_message_limit'));

        foreach ($subscriptions as $subscription) {
            $notification = new CanalFollowerMessage($canal, $subscription, $subject, $body);

            if ($subscription->locale) {
                $notification->locale($subscription->locale);
            }

            Notification::route('mail', $subscription->email)->notify($notification);
        }

        Recorder::info('contacts', 'followers_messaged', 'Správa sledovateľom kanála', status: 'ok',
            userId: $actor?->id, subject: $canal, context: ['canal_id' => $canal->id, 'recipients' => $subscriptions->count()]);

        return $subscriptions->count();
    }

    public function isBlocked(Canal $canal): bool
    {
        return DB::table('canals')->where('id', $canal->id)->whereNotNull('contacts_blocked_at')->exists();
    }

    /** @return list<array<string, mixed>> kanály so zoznamom alebo so zastaveným importom */
    public function overview(): array
    {
        $stats = DB::table('canal_contacts')
            ->selectRaw('canal_id, COUNT(*) as total, MAX(created_at) as last_at, MAX(added_by) as added_by')
            ->groupBy('canal_id')
            ->get()
            ->keyBy('canal_id');

        $canals = Canal::query()
            ->withTrashed()
            ->where(fn ($query) => $query->whereIn('id', $stats->keys())->orWhereNotNull('contacts_blocked_at'))
            ->orderBy('name')
            ->get();

        $users = User::query()->whereKey($stats->pluck('added_by')->filter())->get()->keyBy('id');

        return $canals->map(function (Canal $canal) use ($stats, $users) {
            $row = $stats->get($canal->id);

            return [
                'canalId' => $canal->id,
                'name' => $canal->name,
                'total' => (int) ($row->total ?? 0),
                'registered' => $row ? count(array_filter($this->list($canal), fn (array $contact) => $contact['registered'])) : 0,
                'lastImportAt' => $row?->last_at,
                'addedBy' => $users->get($row->added_by ?? 0)?->email,
                'blocked' => $canal->contacts_blocked_at !== null,
            ];
        })->all();
    }

    public function block(Canal $canal, bool $blocked, User $actor): void
    {
        DB::table('canals')->where('id', $canal->id)->update(['contacts_blocked_at' => $blocked ? now() : null]);

        Recorder::warning('contacts', $blocked ? 'blocked' : 'unblocked', 'Zmena povolenia importu kontaktov',
            userId: $actor->id, subject: $canal, context: ['canal_id' => $canal->id]);
    }

    /** Zmaže zoznam aj tiché sledovania, ktoré z neho vznikli (zneužitý import). */
    public function purge(Canal $canal, User $actor): void
    {
        $hashes = DB::table('canal_contacts')->where('canal_id', $canal->id)->pluck('email_hash');

        Subscription::query()->active()
            ->where('subscribable_type', Canal::class)
            ->where('subscribable_id', $canal->id)
            ->where('silent', true)
            ->whereIn('email_hash', $hashes)
            ->delete();

        $this->remove($canal);

        Recorder::warning('contacts', 'purged', 'Administrátor zmazal zoznam kontaktov',
            userId: $actor->id, subject: $canal, context: ['canal_id' => $canal->id, 'count' => $hashes->count()]);
    }

    /** @return array{suppressed: bool, canals: list<array{canalId: int, name: string}>} */
    public function lookup(string $email): array
    {
        $hash = Subscription::hashEmail($email);
        $ids = DB::table('canal_contacts')->where('email_hash', $hash)->pluck('canal_id');

        return [
            'suppressed' => DB::table('canal_contact_suppressions')->where('email_hash', $hash)->exists(),
            'canals' => Canal::query()->withTrashed()->whereKey($ids)->orderBy('name')->get()
                ->map(fn (Canal $canal) => ['canalId' => $canal->id, 'name' => $canal->name])->all(),
        ];
    }

    /** Žiadosť o výmaz: preč zo všetkých zoznamov, tiché sledovania a zákaz ďalšieho importu. */
    public function forget(string $email, User $actor): void
    {
        $hash = Subscription::hashEmail($email);

        $removed = DB::table('canal_contacts')->where('email_hash', $hash)->delete();
        Subscription::query()->where('email_hash', $hash)->where('silent', true)->delete();
        DB::table('canal_contact_suppressions')->insertOrIgnore(['email_hash' => $hash, 'created_at' => now()]);

        Recorder::info('contacts', 'forgotten', 'Výmaz adresy zo zoznamov kontaktov', status: 'ok',
            userId: $actor->id, context: ['lists' => $removed]);
    }

    /** Zmaže kontakty bez overeného účtu staršie než {@see self::KEEP_MONTHS} mesiacov. */
    public function prune(): int
    {
        return DB::table('canal_contacts')
            ->where('created_at', '<', now()->subMonths(self::KEEP_MONTHS))
            ->whereNotIn('email_hash', User::query()
                ->whereNotNull('email_verified_at')
                // Ten istý odtlačok ako Subscription::hashEmail.
                ->selectRaw('SHA2(LOWER(TRIM(email)), 256)'))
            ->delete();
    }

    private function mask(string $email): string
    {
        return mb_substr($email, 0, 2).'***@'.Str::after($email, '@');
    }

    /** Po overení e-mailu účtu: zapne kanály, ktoré túto adresu nahrali. */
    public function attach(User $user): void
    {
        if ($user->email_verified_at === null || (string) $user->email === '') {
            return;
        }

        $ids = DB::table('canal_contacts')
            ->where('email_hash', Subscription::hashEmail($user->email))
            ->pluck('canal_id');

        Canal::query()->whereKey($ids)->get()
            ->each(fn (Canal $canal) => $this->following->followSilently($canal, $user->email));
    }

    /** Zmaže jeden kontakt alebo celý zoznam. Zapnuté sledovania patria ľuďom a ostávajú. */
    public function remove(Canal $canal, ?int $id = null): void
    {
        DB::table('canal_contacts')->where('canal_id', $canal->id)
            ->when($id, fn ($query) => $query->where('id', $id))
            ->delete();
    }
}
