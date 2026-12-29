<?php

use App\Enums\FileType;
use App\Enums\ModelStatus;
use App\Models\Canal;
use App\Models\File;
use App\Models\Venue;
use App\Services\SystemLog\Recorder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;

/**
 * Doplnenie najnovších neclaimnutých organizačných kanálov (#2045, #2037)
 * a miesta #951 (Hora Butkov, Ladce): chýbajúce kontakty, presnosť súradníc,
 * trojodsekové popisy a overené obrázky/logá.
 *
 * Osobné kanály bežných používateľov (#2038 – #2042) sa nemenia.
 */
return new class extends Migration
{
    private const SOURCE = 'migration:2027_01_30_canal_venue_image';

    private const DIR = __DIR__.'/assets/2027_01_30_images';

    private const SHARED_DIR = __DIR__.'/assets/canal-venue-photos';

    private const CLOSING = 'Podrobnosti nájdete vždy v detaile podujatia.';

    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        2045 => [
            'name' => 'Zvolanie 365',
            'fill' => [
                'country' => 'Slovensko',
                'email' => 'kontakt@modlitby24-7.net',
            ],
            'body' => [
                'Zvolanie 365 je celoslovenská kresťanská modlitebná iniciatíva, ktorá spája veriacich do nepretržitej reťaze modlitieb za Slovensko, Cirkev a spoločnosť počas celého roka.',
                'Zastrešuje modlitebné projekty, reťaze ako Strážcovia hradieb a online či spoločné modlitebné stretnutia organizované prostredníctvom portálu zvolanie.sk v spolupráci s platformou Modlitby 24-7.',
                'Kanál je určený všetkým, ktorí sa chcú zapojiť do pravidelnej alebo spoločnej modlitby za krajinu. Sledovaním budete vedieť o nových výzvach a termínoch modlitebných podujatí. '.self::CLOSING,
            ],
        ],
        2037 => [
            'name' => 'Rímskokatolícka farnosť sv. Egídia',
            'body' => [
                'Rímskokatolícka farnosť sv. Egídia v Bardejove patrí do Košickej arcidiecézy a jej farský úrad sídli na Radničnom námestí pri gotickej Bazilike sv. Egídia.',
                'Zabezpečuje pastoračný život farnosti, slávenie sviatostí, katechézu a organizuje liturgické slávnosti, farské púte, koncerty duchovnej hudby i komunitné stretnutia pre rôzne generácie veriacich.',
                'Kanál je určený farníkom, návštevníkom Bardejova a záujemcom o duchovné a kultúrne dianie vo farnosti. Sledovaním budete vedieť o pripravovaných podujatiach a slávnostiach. '.self::CLOSING,
            ],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        951 => [
            'name' => 'Hora Butkov (Ladce)',
            'fill' => [
                'postcode' => '018 63',
                'country' => 'Slovensko',
            ],
            'force_coords' => [49.0218400, 18.3202500, 'venue'],
        ],
    ];

    /**
     * @var array<string, array{0: string, 1: string, 2: string, 3: string, 4: array<string, string>}>
     */
    private const IMAGES = [
        'c2045' => [
            'Zvolanie 365',
            self::DIR,
            'c2045-zvolanie-365.png',
            'image/png',
            [
                'origin' => 'official_website',
                'source_url' => 'https://www.zvolanie.sk/wp-content/uploads/2024/12/head_logo_ver03.png',
                'note' => 'Logo Zvolanie 365 s doplneným tmavým pozadím pre čitateľnosť.',
            ],
        ],
        'c2037' => [
            'Rímskokatolícka farnosť sv. Egídia',
            self::SHARED_DIR,
            'bardejov-bazilika-sv-egidia.jpg',
            'image/jpeg',
            [
                'origin' => 'wikimedia_commons',
                'commons_title' => 'File:Bardejov, bazilika sv. Egídia (1).JPG',
                'commons_page' => 'https://commons.wikimedia.org/wiki/File:Bardejov,_bazilika_sv._Eg%C3%ADdia_(1).JPG',
                'author' => 'palickap',
                'license' => 'CC BY-SA 4.0',
                'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0',
            ],
        ],
    ];

    public function up(): void
    {
        foreach (self::CANALS as $id => $data) {
            $canal = Canal::query()->find($id);
            if (! $canal || $canal->name !== $data['name'] || $canal->claimed_at !== null || $canal->merged_into_id !== null) {
                continue;
            }
            $this->apply($canal, $data, 'canals', 'Kanál');
        }

        foreach (self::VENUES as $id => $data) {
            $venue = Venue::query()->find($id);
            if (! $venue || $venue->name !== $data['name'] || $venue->status === ModelStatus::Archived) {
                continue;
            }
            $this->apply($venue, $data, 'venues', 'Miesto');
        }

        $this->attachImages();
    }

    /** @param  array<string, mixed>  $data */
    private function apply(Model $model, array $data, string $channel, string $label): void
    {
        $changes = [];

        foreach ($data['fill'] ?? [] as $field => $value) {
            if (trim((string) $model->{$field}) === '') {
                $changes[$field] = $value;
            }
        }

        if (isset($data['force_coords']) && ! in_array((string) $model->coordinates_source, ['venue', 'address', 'manual'], true)) {
            [$latitude, $longitude, $source] = $data['force_coords'];
            $changes += ['latitude' => $latitude, 'longitude' => $longitude, 'coordinates_source' => $source];
        }

        if (isset($data['body']) && substr_count((string) $model->body, '<p') !== 3) {
            $changes['body'] = implode('', array_map(fn (string $p) => '<p>'.e($p).'</p>', $data['body']));
        }

        $changes = array_filter($changes, fn ($value, $field) => $value != $model->{$field}, ARRAY_FILTER_USE_BOTH);

        if ($changes === []) {
            return;
        }

        $model->forceFill($changes)->save();

        if (Schema::hasTable('system_logs')) {
            Recorder::info(
                $channel,
                'profile_described',
                "{$label} {$model->name}: doplnené ".implode(', ', array_keys($changes)),
                status: 'ok',
                subject: $model,
                context: ['fields' => array_keys($changes)],
            );
        }
    }

    private function attachImages(): void
    {
        if (! Schema::hasTable('files')) {
            return;
        }

        foreach (self::IMAGES as $key => [$name, $dir, $file, $mime, $meta]) {
            $isCanal = str_starts_with($key, 'c');
            $id = (int) substr($key, 1);
            $model = $isCanal ? Canal::query()->find($id) : Venue::query()->find($id);

            if (! $model || $model->name !== $name || $this->hasImage($model)) {
                continue;
            }

            if ($model instanceof Canal && ($model->claimed_at !== null || $model->merged_into_id !== null)) {
                continue;
            }

            if ($model instanceof Venue && $model->status === ModelStatus::Archived) {
                continue;
            }

            $path = $dir.'/'.$file;
            if (! is_file($path)) {
                continue;
            }

            try {
                $model->addFiles(
                    files: new UploadedFile($path, $file, $mime, null, true),
                    type: FileType::IMAGE,
                    makePrimary: true,
                    meta: ['source' => self::SOURCE] + $meta,
                );
            } catch (Throwable $e) {
                if (Schema::hasTable('system_logs')) {
                    Recorder::warning(
                        'files',
                        'photo_skipped',
                        "Obrázok {$file} pre {$key} sa nenahral",
                        subject: $model,
                        context: ['error' => mb_substr($e->getMessage(), 0, 250)],
                    );
                }
            }
        }
    }

    private function hasImage(Model $model): bool
    {
        return File::query()
            ->where('fileable_type', $model->getMorphClass())
            ->where('fileable_id', $model->getKey())
            ->where('type', FileType::IMAGE->value)
            ->exists();
    }

    public function down(): void
    {
        if (! Schema::hasTable('files')) {
            return;
        }

        File::query()
            ->where('meta->source', self::SOURCE)
            ->get()
            ->each(fn (File $file) => $file->delete());
    }
};
