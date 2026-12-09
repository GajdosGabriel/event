<?php

use App\Models\Canal;
use App\Models\NoticeSource;
use Illuminate\Database\Migrations\Migration;

/**
 * Štvrtá várka zdrojov oznamov: najnovšie kanály s webom (z 9. 12. 2026), na
 * ktorých je stránka s nepravidelnými akciami, koncertmi či pozvánkami. Importné
 * zdroje (ECAV, Výveska, TK KBS) a weby bez podujatí sú vynechané.
 *
 * Len zdroje, bez návrhov — načítajú sa v administrácii. Úvodný odhad
 * frekvencie sa prepíše odhadom zo skutočných zmien. Riadok vzniká len vtedy,
 * keď kanál sedí ID aj názvom.
 */
return new class extends Migration
{
    /** @var list<array{int, string, string, int, string}> kanál, jeho názov, adresa, interval v dňoch, poznámka */
    private const SOURCES = [
        [1987, 'Farnosť Liptovský Mikuláš', 'https://faralm.sk/aktualne-aktivity/', 7, 'Aktuálne aktivity farnosti; bežné omše vynechávame.'],
        [1952, 'Premonštráti', 'https://premonstratike.sk/category/aktuality/', 30, 'Aktuality kostola v Košiciach: koncerty a pozvánky.'],
        [1848, 'Nezisková organizácia Rádu premonštrátov – Opátstva Jasov', 'https://opatstvojasov.sk/category/news/', 14, 'Novinky opátstva: koncerty a pozvánky.'],
        [2000, 'Podľa Božej mapy', 'https://www.podlabozejmapy.sk/koncerty/', 30, 'Koncerty skupiny.'],
        [1930, 'Centrum pre rodinu- Malé Rodinkovo a Congregatio Jesu', 'http://www.malerodinkovo.sk/kalendar-aktivit/', 30, 'Nepravidelné aktivity (kurzy, tábory); pravidelné stretnutia vynechávame.'],
        [1951, 'Diecézny katechetický úrad Košickej arcidiecézy', 'https://dku-ke.abuke.sk/duchovne-cvicenia-2/', 30, 'Duchovné cvičenia pre učiteľov náboženstva.'],
        [1940, 'Nadácia Slovakia Christiana', 'https://slovakiachristiana.sk/category/akcie/', 30, 'Akcie nadácie.'],
        [1780, 'Divadlo EXODUS', 'https://www.divadloexodus.sk/', 14, 'Úvodná stránka uvádza aktuálne predstavenie.'],
        [1881, 'Občianske združenie Vykročiť', 'https://vykrocit.sk', 30, 'Mužská ekumenická konferencia a iné aktivity.'],
        [1890, 'Hrdí na rodinu', 'https://hrdinarodinu.sk', 30, 'Ročný národný pochod; termín a program na úvodnej stránke.'],
    ];

    public function up(): void
    {
        foreach (self::SOURCES as [$canalId, $name, $url, $days, $note]) {
            $canal = Canal::query()->find($canalId);

            if ($canal === null || $canal->name !== $name) {
                continue;
            }

            if (NoticeSource::query()->where('canal_id', $canal->id)->where('url', $url)->exists()) {
                continue;
            }

            NoticeSource::query()->create([
                'canal_id' => $canal->id,
                'url' => $url,
                'note' => $note,
                'estimated_interval_days' => $days,
            ]);
        }
    }

    public function down(): void
    {
        // Zoznam spravuje super-admin; zdroje sa odoberajú v administrácii.
    }
};
