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
 * Doplnenie najnovších kanálov (#2031, #2032, #2034, #2035, #2043, #2044)
 * a vybraných neúplných miest (#26, #44, #58, #71, #72, #113, #729, #1109,
 * #1159, #1169, #1188, #1189, #1190): chýbajúce adresy, kontakty, presnosť
 * súradníc, trojodsekové popisy a overené obrázky/logá.
 *
 * Osobné kanály bežných používateľov (#2038 – #2042) sa nemenia.
 */
return new class extends Migration
{
    private const SOURCE = 'migration:2027_01_29_canal_venue_image';

    private const DIR = __DIR__.'/assets/2027_01_29_images';

    private const SHARED_DIR = __DIR__.'/assets/canal-venue-photos';

    private const PLACEHOLDER = 48.7411522;

    private const CLOSING = 'Podrobnosti nájdete vždy v detaile podujatia.';

    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        2044 => [
            'name' => 'Evanjelizačná škola sv. Františka',
            'fill' => [
                'street' => 'Švábska 22',
                'postcode' => '080 05',
                'country' => 'Slovensko',
                'email' => 'kurzy@esfrantisek.sk',
                'website' => 'https://esfrantisek.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.9735008, 21.2621795, 'address'],
            'body' => [
                'Evanjelizačná škola sv. Františka z Assisi v Prešove je katolícka formačná a evanjelizačná iniciatíva, ktorá sprevádza ľudí k prehĺbeniu osobného vzťahu s Bohom a k službe v Cirkvi.',
                'Pravidelne organizuje evanjelizačné kurzy ako Nový život, Emauzy či Ján, víkendové duchovné obnovy a formačné stretnutia. Kurzy sa zvyčajne konajú v Komunitno-pastoračnom centre sv. Jána Pavla II. na Švábskej ulici v Prešove.',
                'Kanál je určený záujemcom o duchovnú formáciu a evanjelizačné kurzy. Sledovaním budete vedieť o nových termínoch kurzov a stretnutí. '.self::CLOSING,
            ],
        ],
        2043 => [
            'name' => 'Plesoví nadšenci a spoločenstvo Nádej',
            'fill' => [
                'street' => 'Rooseveltova 12',
                'postcode' => '040 01',
                'country' => 'Slovensko',
                'email' => 'slobodni.nadej+ke@gmail.com',
                'website' => 'https://singlekatolici.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.7176000, 21.2587000, 'address'],
            'body' => [
                'Plesoví nadšenci a spoločenstvo Nádej v Košiciach združujú slobodných kresťanov a pripravujú spoločenské a duchovné podujatia v spolupráci s portálom SingleKatolici.sk.',
                'Okrem spoločenských akcií, ako je Ples pre slobodných „tuSom“, organizujú pravidelné modlitbové stretnutia a komunitné aktivity v Košiciach. Stretnutia spoločenstva Nádej bývajú v priestoroch UPC Košice na Rooseveltovej ulici.',
                'Kanál je určený slobodným kresťanom z Košíc a okolia, ktorí hľadajú spoločenstvo a hodnotné podujatia. Sledovaním budete vedieť o pripravovaných plesoch a stretnutiach. '.self::CLOSING,
            ],
        ],
        2035 => [
            'name' => 'Katedrálny zbor Vox cantoris',
            'body' => [
                'Katedrálny zbor Vox cantoris je profesionálne zborové teleso pôsobiace od roku 2021 pri Katedrále sv. Martina v Bratislave. Združuje absolventov vysokých umeleckých škôl a aktívnych interpretov vážnej hudby pod vedením dirigenta Ľuboša Gabča.',
                'Zameriava sa na hudobné dotvorenie posvätnej liturgie, sakrálne koncerty a uvádzanie diel od gregoriánskeho chorálu a renesančnej polyfónie až po súčasnú slovenskú tvorbu. Účinkuje na slávnostných bohoslužbách v Dóme sv. Martina aj na celoslovenských podujatiach.',
                'Kanál je určený milovníkom duchovnej a zborovej hudby v Bratislave i na celom Slovensku. Sledovaním budete vedieť o koncertoch a slávnostných liturgiách zboru. '.self::CLOSING,
            ],
        ],
        2034 => [
            'name' => 'Akadémia pre dialóg a evanjelizáciu',
            'body' => [
                'Akadémia pre dialóg a evanjelizáciu (Akademie für Dialog und Evangelisation) je katolícka vzdelávacia a formačná inštitúcia sídliaca vo Figlhaus Wien v centre Viedne. Pôsobí pod záštitou Komunity Emanuel vo Viedenskej arcidiecéze.',
                'Organizuje odborné kurzy, semináre, prednáškové cykly a dialógové stretnutia na pomedzí viery, kultúry, médií a európskej politiky. Spolupracuje s akademickými a cirkevnými partnermi v Rakúsku aj v strednej Európe.',
                'Kanál je určený študentom, mladým dospelým a záujemcom o dialóg viery a spoločnosti. Sledovaním budete vedieť o prednáškach, seminároch a verejných iniciatívach akadémie. '.self::CLOSING,
            ],
        ],
        2032 => [
            'name' => 'MMpodujatia',
            'body' => [
                'MMpodujatia je organizátor spoločenských stretnutí, tanečných zábav a zoznamovacích večerov pre nezadaných v Trnave a okolí.',
                'Pripravuje tematické oldies párty, štefanské zábavy a neformálne stretnutia v overených trnavských priestoroch, kde majú účastníci príležitosť spoznať nových ľudí v priateľskej atmosfére.',
                'Kanál je určený nezadaným a záujemcom o spoločenské podujatia v trnavskom regióne. Sledovaním budete vedieť o najbližších termínoch zábav a stretnutí. '.self::CLOSING,
            ],
        ],
        2031 => [
            'name' => 'CBS Slovensko',
            'body' => [
                'CBS Slovensko, o. z. (Community Bible Study – Komunitné štúdium Biblie) je občianske združenie so sídlom v Záriečí, ktoré rozvíja pravidelné štúdium Biblie v malých skupinách naprieč Slovenskom.',
                'Organizuje vzdelávacie konferencie, školenia vedúcich biblických skupín a duchovné stretnutia pre jednotlivcov, mládež aj zbory rôznych kresťanských denominácií.',
                'Kanál je určený všetkým, ktorí chcú systematicky spoznávať Písmo v spoločenstve. Sledovaním budete vedieť o konferenciách a pripravovaných kurzoch. '.self::CLOSING,
            ],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        44 => [
            'name' => 'Komunitno-pastoračné centrum sv. Jána Pavla II. (Prešov)',
            'fill' => [
                'phone' => '+421 51 771 34 56',
            ],
        ],
        58 => [
            'name' => 'Bazilika svätého Egídia (Bardejov)',
            'fill' => [
                'email' => 'bardejov1@abuke.sk',
                'coordinates_source' => 'venue',
            ],
        ],
        26 => ['name' => 'hotel SOREA MÁJ', 'fill' => ['coordinates_source' => 'address']],
        71 => ['name' => 'Bazilika Zoslania Ducha Svätého (Michalovce)', 'fill' => ['coordinates_source' => 'address']],
        72 => ['name' => 'Kostol sv. Mikuláša (Kovarce)', 'fill' => ['coordinates_source' => 'address']],
        113 => ['name' => 'Kostol Krista Spasiteľa (Praha-Barrandov)', 'fill' => ['coordinates_source' => 'address']],
        729 => ['name' => 'Dom Matice slovenskej (Štúrovo)', 'fill' => ['coordinates_source' => 'address']],
        1109 => ['name' => 'Kultúrny dom (Istebné)', 'fill' => ['coordinates_source' => 'address']],
        1159 => ['name' => 'Evanjelický kostol', 'fill' => ['coordinates_source' => 'address']],
        1169 => ['name' => 'Evanjelický a. v. kostol', 'fill' => ['coordinates_source' => 'address']],
        1188 => ['name' => 'Kultúrny dom', 'fill' => ['coordinates_source' => 'address']],
        1189 => ['name' => 'kultúrny dom', 'fill' => ['coordinates_source' => 'address']],
        1190 => ['name' => 'Kultúrny dom', 'fill' => ['coordinates_source' => 'address']],
    ];

    /**
     * Kľúč (c = kanál, v = miesto) => [názov, priečinok, súbor, mime, meta].
     *
     * @var array<string, array<int, mixed>>
     */
    private const IMAGES = [
        'c2044' => [
            'Evanjelizačná škola sv. Františka',
            self::DIR,
            'c2044-esfrantisek.png',
            'image/png',
            ['origin' => 'official_website', 'website' => 'https://esfrantisek.sk'],
        ],
        'c2043' => [
            'Plesoví nadšenci a spoločenstvo Nádej',
            self::DIR,
            'c2043-kosice.jpg',
            'image/jpeg',
            [
                'origin' => 'wikimedia_commons',
                'commons_title' => 'File:Dóm a Kostol svätého Michala.JPG',
                'commons_page' => 'https://commons.wikimedia.org/wiki/File:D%C3%B3m_a_Kostol_sv%C3%A4t%C3%A9ho_Michala.JPG',
                'license' => 'CC BY-SA 3.0',
                'license_url' => 'https://creativecommons.org/licenses/by-sa/3.0',
            ],
        ],
        'c2035' => [
            'Katedrálny zbor Vox cantoris',
            self::DIR,
            'c2035-dom-sv-martina.jpg',
            'image/jpeg',
            [
                'origin' => 'wikimedia_commons',
                'commons_title' => 'File:Catedral de San Martín, Bratislava, Eslovaquia, 2020-02-01, DD 48.jpg',
                'commons_page' => 'https://commons.wikimedia.org/wiki/File:Catedral_de_San_Mart%C3%ADn,_Bratislava,_Eslovaquia,_2020-02-01,_DD_48.jpg',
                'author' => 'Diego Delso',
                'license' => 'CC BY-SA 4.0',
                'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0',
            ],
        ],
        'c2034' => [
            'Akadémia pre dialóg a evanjelizáciu',
            self::DIR,
            'c2034-akademie-wien.png',
            'image/png',
            ['origin' => 'official_website', 'website' => 'https://akademie-wien.at'],
        ],
        'v44' => [
            'Komunitno-pastoračné centrum sv. Jána Pavla II. (Prešov)',
            self::DIR,
            'v44-presov.jpg',
            'image/jpeg',
            [
                'origin' => 'wikimedia_commons',
                'commons_title' => 'File:Kostol (Presov) (aug. 2009).jpg',
                'commons_page' => 'https://commons.wikimedia.org/wiki/File:Kostol_(Presov)_(aug._2009).jpg',
                'author' => 'J.Dncsn',
                'license' => 'CC BY-SA 3.0',
                'license_url' => 'https://creativecommons.org/licenses/by-sa/3.0',
            ],
        ],
        'v58' => [
            'Bazilika svätého Egídia (Bardejov)',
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
            if ($field === 'coordinates_source') {
                if (! in_array((string) $model->coordinates_source, ['venue', 'address', 'manual'], true)) {
                    $changes[$field] = $value;
                }

                continue;
            }

            if (trim((string) $model->{$field}) === '') {
                $changes[$field] = $value;
            }
        }

        if (isset($data['at'])) {
            [$from, $latitude, $longitude, $source] = $data['at'];
            if ($model->coordinates_source !== 'manual' && abs((float) $model->latitude - $from) < 0.00001) {
                $changes += ['latitude' => $latitude, 'longitude' => $longitude, 'coordinates_source' => $source];
            }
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
