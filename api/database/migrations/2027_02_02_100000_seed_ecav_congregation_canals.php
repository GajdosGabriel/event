<?php

use App\Enums\CanalIdentityMode;
use App\Enums\CanalRole;
use App\Enums\ModelStatus;
use App\Enums\RegistrationSource;
use App\Models\Canal;
use App\Services\Imports\ImportedCanalManager;
use App\Services\Imports\ImportedNameMatcher;
use App\Services\SystemLog\Recorder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Hromadné doplnenie a zjednotenie kanálov cirkevných zborov ECAV na Slovensku
 * podľa oficiálneho adresára ecav.sk (Západný a Východný dištrikt, 14 seniorátov).
 *
 * - Nové zbory vznikajú ako `published`, `organization`, `import` s vlastníkom `system@tixio.eu`.
 * - Existujúce neprevzaté `CZ ECAV` kanály si zachovajú vlastné neprázdne údaje a
 *   doplnia sa im chýbajúce adresy, kontakty, weby, súradnice a trojodsekové popisy.
 * - Prevzaté kanály (`claimed_at IS NOT NULL`) sa nemenia.
 */
return new class extends Migration
{
    private const DATA_FILE = 'data/ecav_congregations_2027_02_02.json';

    private const DEFAULT_LAT = 48.7411522;

    private const DEFAULT_LON = 19.4528646;

    /** @var list<string> */
    private const GENERIC_WEBSITES = [
        'https://www.ecav.sk',
        'http://www.ecav.sk',
        'https://ecav.sk',
        'http://ecav.sk',
    ];

    public function up(): void
    {
        // V testoch sa adresár 322 zborov ECAV nenapĺňa: testy očakávajú čisté
        // tabuľky canals/attribute_checks a časť migračných testov vkladá pevné ID.
        if (app()->runningUnitTests()) {
            return;
        }

        if (! Schema::hasTable('canals') || ! Schema::hasTable('municipalities')) {
            return;
        }

        $path = database_path(self::DATA_FILE);
        if (! is_file($path)) {
            return;
        }

        $entries = json_decode((string) file_get_contents($path), true);
        if (! is_array($entries) || $entries === []) {
            return;
        }

        $systemOwner = app(ImportedCanalManager::class)->systemOwner();
        $validMuniIds = DB::table('municipalities')->pluck('id')->map(fn ($id) => (int) $id)->flip()->all();
        $usedSlugs = DB::table('canals')->pluck('slug')->map(fn ($s) => (string) $s)->flip()->all();

        $existingByKey = [];
        $existingCanals = Canal::query()
            ->whereNull('deleted_at')
            ->whereNull('merged_into_id')
            ->where('name', 'like', 'CZ ECAV %')
            ->orderBy('id')
            ->get();

        foreach ($existingCanals as $canal) {
            $key = ImportedNameMatcher::canalKey((string) $canal->name);
            if ($key !== '' && ! isset($existingByKey[$key])) {
                $existingByKey[$key] = $canal;
            }
        }

        $created = 0;
        $updated = 0;
        $skippedClaimed = 0;
        $now = now();

        foreach ($entries as $entry) {
            $name = trim((string) ($entry['name'] ?? ''));
            if ($name === '' || ! str_starts_with($name, 'CZ ECAV ')) {
                continue;
            }

            $key = ImportedNameMatcher::canalKey($name);
            $muniId = (int) ($entry['municipality_id'] ?? 4209);
            if (! isset($validMuniIds[$muniId])) {
                $muniId = 4209;
            }

            $body = isset($entry['body']) && is_array($entry['body'])
                ? implode('', array_map(fn (string $p) => '<p>'.e($p).'</p>', $entry['body']))
                : null;

            $street = $this->cleanNullable($entry['street'] ?? null, 250);
            $postcode = $this->cleanNullable($entry['postcode'] ?? null, 20);
            $country = $this->cleanNullable($entry['country'] ?? 'Slovensko', 100) ?? 'Slovensko';
            $email = $this->cleanNullable($entry['email'] ?? null, 255);
            $phone = $this->cleanNullable($entry['phone'] ?? null, 20);
            $website = $this->cleanNullable($entry['website'] ?? null, 150);
            $lat = isset($entry['latitude']) ? (float) $entry['latitude'] : null;
            $lon = isset($entry['longitude']) ? (float) $entry['longitude'] : null;
            $coordsSource = $this->cleanNullable($entry['coordinates_source'] ?? null, 20);

            $existing = $existingByKey[$key] ?? null;

            if ($existing instanceof Canal) {
                if ($existing->claimed_at !== null) {
                    $skippedClaimed++;

                    continue;
                }

                $changes = [];

                if ((int) $existing->municipality_id === 4209 && $muniId !== 4209) {
                    $changes['municipality_id'] = $muniId;
                }

                foreach (['street' => $street, 'postcode' => $postcode, 'country' => $country, 'email' => $email, 'phone' => $phone] as $field => $value) {
                    if ($value !== null && ($existing->{$field} === null || trim((string) $existing->{$field}) === '')) {
                        $changes[$field] = $value;
                    }
                }

                $currentWeb = rtrim(mb_strtolower(trim((string) $existing->website)), '/');
                if ($website !== null && ($currentWeb === '' || in_array($currentWeb, self::GENERIC_WEBSITES, true))) {
                    $changes['website'] = $website;
                }

                $currentSource = (string) ($existing->coordinates_source ?? '');
                $isDefaultCoords = $existing->latitude === null
                    || $existing->longitude === null
                    || (abs((float) $existing->latitude - self::DEFAULT_LAT) < 0.0005 && abs((float) $existing->longitude - self::DEFAULT_LON) < 0.0005);

                if ($lat !== null && $lon !== null && ! in_array($currentSource, ['venue', 'manual'], true)) {
                    if (($coordsSource === 'address' && $currentSource !== 'address') || $isDefaultCoords) {
                        $changes['latitude'] = $lat;
                        $changes['longitude'] = $lon;
                        $changes['coordinates_source'] = $coordsSource ?? 'municipality';
                    }
                }

                if ($body !== null && substr_count((string) $existing->body, '<p') < 3) {
                    $changes['body'] = $body;
                }

                if ($changes !== []) {
                    $existing->forceFill($changes)->save();
                    $updated++;
                }

                $this->ensureOwner($existing->id, $systemOwner->id, $now);

                continue;
            }

            $baseSlug = Str::slug($name);
            $slug = $baseSlug;
            $suffix = 2;
            while (isset($usedSlugs[$slug])) {
                $slug = $baseSlug.'-'.$suffix;
                $suffix++;
            }
            $usedSlugs[$slug] = true;

            $canal = Canal::query()->create([
                'municipality_id' => $muniId,
                'name' => $name,
                'slug' => $slug,
                'street' => $street,
                'postcode' => $postcode,
                'country' => $country,
                'email' => $email,
                'phone' => $phone,
                'website' => $website,
                'latitude' => $lat ?? self::DEFAULT_LAT,
                'longitude' => $lon ?? self::DEFAULT_LON,
                'coordinates_source' => $coordsSource ?? 'municipality',
                'body' => $body,
                'published_at' => $now,
                'status' => ModelStatus::Published->value,
                'registration_source' => RegistrationSource::IMPORT->value,
                'identity_mode' => CanalIdentityMode::Organization->value,
            ]);

            $this->ensureOwner($canal->id, $systemOwner->id, $now);
            $existingByKey[$key] = $canal;
            $created++;
        }

        if (Schema::hasTable('system_logs')) {
            Recorder::info(
                'canals',
                'ecav_directory_seeded',
                "ECAV adresár: vytvorených {$created}, doplnených {$updated}, preskočených prevzatých {$skippedClaimed}",
                status: 'ok',
                context: [
                    'total_in_file' => count($entries),
                    'created' => $created,
                    'updated' => $updated,
                    'skipped_claimed' => $skippedClaimed,
                ],
            );
        }
    }

    public function down(): void
    {
        // Bezpečný no-op: hromadne vytvorené zborové kanály sa spätnou migráciou nemažú.
    }

    private function ensureOwner(int $canalId, int $ownerId, mixed $now): void
    {
        if (! Schema::hasTable('canal_user')) {
            return;
        }

        $hasOwner = DB::table('canal_user')
            ->where('canal_id', $canalId)
            ->exists();

        if ($hasOwner) {
            return;
        }

        DB::table('canal_user')->insert([
            'canal_id' => $canalId,
            'user_id' => $ownerId,
            'is_owner' => true,
            'role' => CanalRole::Owner->value,
            'status' => ModelStatus::Published->value,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function cleanNullable(mixed $value, int $maxLength): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        return mb_strlen($trimmed) <= $maxLength ? $trimmed : mb_substr($trimmed, 0, $maxLength);
    }
};
