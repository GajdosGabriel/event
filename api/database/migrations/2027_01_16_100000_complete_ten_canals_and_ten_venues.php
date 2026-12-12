<?php

use App\Enums\ModelStatus;
use App\Models\Canal;
use App\Models\Venue;
use App\Services\SystemLog\Recorder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;

/**
 * Doplnenie chýbajúcich kontaktov a adries pre 10 kanálov a 10 miest (12. 12. 2026).
 *
 * Údaj sa dopĺňa len do prázdneho poľa.
 */
return new class extends Migration
{
    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        1988 => [
            'name' => 'sestry Najsv. Spasiteľa',
            'fill' => [
                'street' => 'Jakubovo námestie 5',
                'postcode' => '811 09',
                'website' => 'https://www.spasitelky.sk',
                'phone' => '+421 2 212 914 70',
            ],
        ],
        1958 => [
            'name' => 'SCENE OZ Bratislava',
            'fill' => [
                'email' => 'info@ozscene.sk',
                'postcode' => '811 02',
            ],
        ],
        1950 => [
            'name' => 'Emanuel',
            'fill' => [
                'website' => 'https://www.klokocovgrkat.sk',
                'email' => 'klokocov@grkatke.sk',
                'phone' => '+421 56 649 25 08',
                'street' => 'Klokočov 139',
                'postcode' => '072 31',
            ],
        ],
        1921 => [
            'name' => 'Konferencia sekulárnych inštitútov Slovenska',
            'fill' => [
                'website' => 'https://zasvatenyzivot.sk',
                'email' => 'sekularneinstituty@gmail.com',
            ],
        ],
        1920 => [
            'name' => 'Chrámový spevácky zbor Cantica Sacra Tyrnaviae',
            'fill' => [
                'website' => 'https://canticasacratt.sk',
                'street' => 'Štefánikova 45',
                'postcode' => '917 00',
            ],
        ],
        1919 => [
            'name' => 'Nadácia rodiny Ulmových SOAR',
            'fill' => [
                'website' => 'https://fundacjasoar.pl',
                'email' => 'kontakt@fundacjasoar.pl',
                'street' => 'Markowa 1429',
                'postcode' => '37-120',
            ],
        ],
        1893 => [
            'name' => 'Diecézny synodálny tím Spišskej diecézy',
            'fill' => [
                'website' => 'https://www.kapitula.sk',
                'email' => 'info@synodalita.sk',
                'phone' => '+421 53 454 11 36',
                'street' => 'Spišská Kapitula 661/9',
                'postcode' => '053 04',
            ],
        ],
        1887 => [
            'name' => 'farnosť Vrútky',
            'fill' => [
                'website' => 'https://fara-vrutky.sk',
                'email' => 'vrutky@dcza.sk',
                'phone' => '+421 43 428 14 29',
                'street' => 'Námestie S. Zachara 2',
                'postcode' => '038 61',
            ],
        ],
        1886 => [
            'name' => 'Katolícke spoločenstvá Zlatomoraveckého dekanátu',
            'fill' => [
                'website' => 'https://zlatemoravcefara.sk',
                'email' => 'zlate.moravce@nrb.sk',
                'phone' => '+421 910 842 773',
            ],
        ],
        1885 => [
            'name' => 'Saleziáni don Bosca a Farnosť Vajnory',
            'fill' => [
                'website' => 'https://vajnory.fara.sk',
                'email' => 'fuvajnory@gmail.com',
                'phone' => '+421 2 4371 2435',
                'street' => 'Baničova 14',
                'postcode' => '831 07',
            ],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        1178 => [
            'name' => 'Zariadenie REKREA Škutovky pri Liptovskej Osade',
            'fill' => [
                'website' => 'https://www.skutovky.sk',
                'email' => 'skutovky@skutovky.sk',
            ],
        ],
        1174 => [
            'name' => 'Katedrála sv. Štefana',
            'fill' => [
                'email' => 'dompfarre-st.stephan@edw.or.at',
            ],
        ],
        1144 => [
            'name' => 'Košice – mestská časť Lorinčík',
            'fill' => [
                'email' => 'urad@lorincik.eu',
                'phone' => '+421 55 78 98 990',
                'street' => 'Lorinčícka ulica 15/38',
                'postcode' => '040 11',
            ],
        ],
        1124 => [
            'name' => 'Bazilika svätého Mikuláša (Bari)',
            'fill' => [
                'email' => 'info@basilicasannicola.it',
            ],
        ],
        1120 => [
            'name' => 'Svätoplukovo námestie (Nitra)',
            'fill' => [
                'email' => 'info@nitra.sk',
                'phone' => '+421 37 650 21 11',
            ],
        ],
        1118 => [
            'name' => 'Aula Univerzity Komenského (Bratislava)',
            'fill' => [
                'email' => 'infocentrum@uniba.sk',
                'phone' => '+421 2 9010 9986',
            ],
        ],
        1098 => [
            'name' => 'Dom blahoslavenej Emílie (Trebišov)',
            'fill' => [
                'website' => 'https://www.charita-ke.sk',
                'email' => 'adch-ke@charita-ke.sk',
                'phone' => '+421 55 625 53 17',
            ],
        ],
        1095 => [
            'name' => 'Evanjelický kostol (Krajné)',
            'fill' => [
                'email' => 'czkrajne@zoznam.sk',
                'phone' => '+421 32 778 61 91',
            ],
        ],
        1094 => [
            'name' => 'Evanjelický chrám Boží (Banská Bystrica)',
            'fill' => [
                'website' => 'https://www.ecavbb.sk',
                'email' => 'ecavbb@ecavbb.sk',
                'phone' => '+421 48 415 51 16',
            ],
        ],
        1089 => [
            'name' => 'Sála obecného úradu (Mníšek nad Hnilcom)',
            'fill' => [
                'website' => 'https://www.mnisek.sk',
                'email' => 'obec@mnisek.sk',
                'phone' => '+421 53 479 91 12',
            ],
        ],
    ];

    public function up(): void
    {
        foreach (self::CANALS as $id => $data) {
            $this->complete(Canal::query()->find($id), $data, 'canals', 'Kanál');
        }

        foreach (self::VENUES as $id => $data) {
            $this->complete(Venue::query()->find($id), $data, 'venues', 'Miesto');
        }
    }

    /** @param  array<string, mixed>  $data */
    private function complete(?Model $model, array $data, string $channel, string $label): void
    {
        if (! $model || $model->name !== $data['name'] || ! $this->mayChange($model)) {
            return;
        }

        $changes = [];

        foreach ($data['fill'] ?? [] as $field => $value) {
            if (trim((string) $model->{$field}) === '') {
                $changes[$field] = $value;
            }
        }

        if ($changes === []) {
            return;
        }

        $model->forceFill($changes)->save();
        Recorder::info(
            $channel,
            'profile_described',
            "{$label} {$model->name}: doplnené ".implode(', ', array_keys($changes)),
            status: 'ok',
            subject: $model,
            context: ['fields' => array_keys($changes)],
        );
    }

    private function mayChange(Model $model): bool
    {
        return $model instanceof Canal
            ? $model->claimed_at === null && $model->merged_into_id === null
            : $model->status !== ModelStatus::Archived;
    }

    public function down(): void
    {
        // Doplnené údaje sa nevracajú.
    }
};
