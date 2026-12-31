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
 * Doplnenie najnovšieho neclaimnutého organizačného kanála (#2049 Štátny archív v Bratislave)
 * a miesta #1201 (Online (e-mail)): adresa, PSČ, krajina, kontakty, overené súradnice,
 * trojodsekové popisy a obrázok.
 */
return new class extends Migration
{
    private const SOURCE = 'migration:2027_02_01_canal_venue_image';

    private const DIR = __DIR__.'/assets/2027_02_01_images';

    private const CLOSING = 'Podrobnosti nájdete vždy v detaile podujatia.';

    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        2049 => [
            'name' => 'Štátny archív v Bratislave',
            'fill' => [
                'street' => 'Križkova 7',
                'postcode' => '811 04',
                'country' => 'Slovensko',
                'website' => 'https://www.minv.sk/?statny-archiv-v-bratislave',
                'email' => 'archiv.ba@minv.sk',
                'phone' => '+421 961 042 075',
            ],
            'force_coords' => [48.1543116, 17.1054444, 'address'],
            'body' => [
                'Štátny archív v Bratislave je štátna archívna inštitúcia v pôsobnosti Ministerstva vnútra Slovenskej republiky so sídlom na Križkovej 7 v bratislavskom Starom Meste.',
                'Preberá, odborne spracúva, ochraňuje a sprístupňuje archívne dokumenty z územia Bratislavského a Trnavského kraja a prevádzkuje verejnú bádateľňu aj referenčnú knižnicu. Popri odbornej archívnej činnosti sa venuje popularizácii dejín prostredníctvom výstav, prednášok a vzdelávacích aktivít.',
                'Kanál je určený historikom, bádateľom aj širokej verejnosti so záujmom o regionálne a cirkevné dejiny. Sledovaním budete vedieť o pripravovaných výstavách, prezentáciách a sprievodných podujatiach. '.self::CLOSING,
            ],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        1201 => [
            'names' => ['Online (e-mail)'],
            'force' => [
                'country' => 'Slovensko',
            ],
            'body' => [
                'Online (e-mail) označuje podujatia a čitateľské či duchovné série, ktoré prebiehajú formou pravidelných správ doručovaných priamo do e-mailovej schránky prihlásených účastníkov.',
                'Účastníci sa môžu zapojiť odkiaľkoľvek bez potreby cestovania alebo účasti v pevnom čase a materiály si prečítať podľa vlastného tempa, napríklad v rámci série 30 dní so svätými.',
                'Podujatia v tomto formáte organizujú rôzni usporiadatelia a spôsob registrácie aj harmonogram zasielania nájdete pri každom podujatí osobitne. '.self::CLOSING,
            ],
        ],
    ];

    /**
     * @var array<string, array{0: list<string>, 1: string, 2: string, 3: array<string, string>}>
     */
    private const IMAGES = [
        'c2049' => [
            ['Štátny archív v Bratislave'],
            'c2049-statny-archiv-ba.jpg',
            'image/jpeg',
            [
                'origin' => 'official_website',
                'source_url' => 'https://www.minv.sk/swift_data/source/verejna_sprava/saba_2024/budova.jpg',
                'note' => 'Fotografia budovy Štátneho archívu v Bratislave na Križkovej 7 z oficiálneho webu minv.sk.',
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
