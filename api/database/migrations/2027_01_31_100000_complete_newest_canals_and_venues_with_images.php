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
 * Doplnenie najnovších neclaimnutých organizačných kanálov (#2046, #2047)
 * a miesta #1200 (Koňareň, Jazdecká 1/B, Prešov): názov, adresa, PSČ,
 * kontakty, kapacita, overené súradnice, trojodsekové popisy a obrázky.
 */
return new class extends Migration
{
    private const SOURCE = 'migration:2027_01_31_canal_venue_image';

    private const DIR = __DIR__.'/assets/2027_01_31_images';

    private const CLOSING = 'Podrobnosti nájdete vždy v detaile podujatia.';

    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        2046 => [
            'name' => 'Biblary',
            'fill' => [
                'country' => 'Slovensko',
                'website' => 'https://biblary.org/sk',
                'email' => 'peter@biblary.org',
                'phone' => '+421 910 138 054',
            ],
            'body' => [
                'Biblary je online knižnica kresťanskej a duchovnej literatúry naprieč tisícročiami, ktorú pripravuje a prevádzkuje spoločnosť speem s. r. o. zo Sliača pod vedením autora projektu Petra Kocúra.',
                'Sprístupňuje v slovenskom jazyku diela cirkevných otcov, mystikov, reformátorov, kazateľov a misionárov od prvých storočí Cirkvi až po 20. storočie a prináša aj čitateľské série, ako napríklad 30 dní so svätými.',
                'Kanál je určený všetkým záujemcom o kresťanskú literatúru, teológiu a osobný duchovný rast. Sledovaním budete vedieť o nových čitateľských výzvach a online podujatiach. '.self::CLOSING,
            ],
        ],
        2047 => [
            'name' => 'Tím Národného týždňa manželstva – Prešov',
            'fill' => [
                'country' => 'Slovensko',
                'website' => 'https://www.ntmpo.sk',
                'email' => 'ntmpresov@gmail.com',
                'phone' => '+421 915 874 716',
            ],
            'body' => [
                'Tím Národného týždňa manželstva – Prešov je miestny organizačný tím celoslovenskej iniciatívy Národný týždeň manželstva, ktorý pôsobí v meste Prešov a okolí.',
                'Každoročne koordinuje pestrý program podujatí na podporu manželstva a partnerských vzťahov, vrátane prednášok, diskusných večerov, spoločenských a tanečných stretnutí či sprievodných aktivít pre páry.',
                'Kanál je určený manželským párom, snúbencom a všetkým, ktorí chcú investovať čas do svojich vzťahov a rodinného života. Sledovaním budete vedieť o aktuálnom programe v Prešove. '.self::CLOSING,
            ],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        1200 => [
            'names' => ['Jazdecká 1/B, Prešov', 'Koňareň'],
            'force' => [
                'name' => 'Koňareň',
                'street' => 'Jazdecká 1/B',
            ],
            'fill' => [
                'postcode' => '080 01',
                'country' => 'Slovensko',
                'website' => 'https://konaren.sk',
                'email' => 'eventy@4sport.sk',
                'phone' => '+421 918 633 284',
                'capacity' => 140,
            ],
            'force_coords' => [49.0112759, 21.2307684, 'venue'],
            'body' => [
                'Spoločenská sála Koňareň sa nachádza na ulici Jazdecká 1/B v Prešove v rámci areálu 4 SPORT a ponúka klimatizovaný priestor ladený do vidieckeho štýlu.',
                'Priestor má kapacitu približne 140 osôb pri stolovom sedení s tanečným parketom a až do 170 osôb pri konferenčnom alebo školskom usporiadaní. K dispozícii je vonkajšia terasa, záhrada, bezbariérový prístup a parkovanie v areáli.',
                'Využíva sa na spoločenské večery, plesy, kultúrne a rodinné podujatia, konferencie i školenia. '.self::CLOSING,
            ],
        ],
    ];

    /**
     * @var array<string, array{0: list<string>, 1: string, 2: string, 3: array<string, string>}>
     */
    private const IMAGES = [
        'c2046' => [
            ['Biblary'],
            'c2046-biblary.jpg',
            'image/jpeg',
            [
                'origin' => 'official_website',
                'source_url' => 'https://biblary.org/images/nahlady/biblary-sk.jpg',
                'note' => 'Oficiálny náhľadový obrázok (og:image) z webu biblary.org/sk.',
            ],
        ],
        'c2047' => [
            ['Tím Národného týždňa manželstva – Prešov'],
            'c2047-ntmpo.png',
            'image/png',
            [
                'origin' => 'official_website',
                'source_url' => 'https://www.ntmpo.sk/wp-content/uploads/2016/12/cropped-ntmpo_logo.png',
                'note' => 'Oficiálne logo Národného týždňa manželstva Prešov z webu ntmpo.sk.',
            ],
        ],
        'v1200' => [
            ['Jazdecká 1/B, Prešov', 'Koňareň'],
            'v1200-konaren.jpg',
            'image/jpeg',
            [
                'origin' => 'official_website',
                'source_url' => 'https://konaren.sk/app/uploads/2021/03/konaren24-1-1024x768.jpg',
                'note' => 'Fotografia interiéru spoločenskej sály Koňareň z oficiálneho webu konaren.sk.',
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
            if (! $venue || ! in_array($venue->name, $data['names'], true) || $venue->status === ModelStatus::Archived) {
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

        foreach ($data['force'] ?? [] as $field => $value) {
            $changes[$field] = $value;
        }

        foreach ($data['fill'] ?? [] as $field => $value) {
            if ($model->{$field} === null || trim((string) $model->{$field}) === '') {
                $changes[$field] = $value;
            }
        }

        if (isset($data['force_coords']) && ! in_array((string) $model->coordinates_source, ['venue', 'manual'], true)) {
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

        foreach (self::IMAGES as $key => [$allowedNames, $file, $mime, $meta]) {
            $isCanal = str_starts_with($key, 'c');
            $id = (int) substr($key, 1);
            $model = $isCanal ? Canal::query()->find($id) : Venue::query()->find($id);

            if (! $model || ! in_array($model->name, $allowedNames, true) || $this->hasImage($model)) {
                continue;
            }

            if ($model instanceof Canal && ($model->claimed_at !== null || $model->merged_into_id !== null)) {
                continue;
            }

            if ($model instanceof Venue && $model->status === ModelStatus::Archived) {
                continue;
            }

            $path = self::DIR.'/'.$file;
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
