<?php

use App\Models\Canal;
use App\Models\NoticeSource;
use Illuminate\Database\Migrations\Migration;

/**
 * Tretia várka zdrojov oznamov: weby kanálov s najviac podujatiami, na ktorých
 * prieskum (6. 12. 2026) našiel samostatnú stránku s oznamami, podujatiami či
 * kalendárom. Importné zdroje (Výveska, TK KBS, ECAV) sú vynechané.
 *
 * Len zdroje, bez návrhov — načítajú sa v administrácii. Úvodný odhad
 * frekvencie vychádza z RSS kanála webu (kde je) alebo z typu stránky; prepíše
 * ho odhad zo skutočných zmien. Riadok vzniká len vtedy, keď kanál ešte sedí
 * ID aj názvom.
 */
return new class extends Migration
{
    /** @var list<array{int, string, string, int}> kanál, jeho názov, adresa, interval v dňoch */
    private const SOURCES = [
        [98, 'Bratislavská arcidiecéza', 'https://www.abu.sk/katedralne-oznamy', 7],
        [161, 'Rehoľa menších bratov (františkáni)', 'https://www.frantiskani.sk/kalendar/', 3],
        [36, 'Spišská diecéza', 'https://www.kapitula.sk/sk/podujatia', 7],
        [1346, 'Fórum kresťanských inštitúcií, o.z', 'http://fki.sk/podujatia/', 30],
        [602, 'Pastoračné centrum Anny Kolesárovej – Domček', 'https://www.domcek.org/page/podujatia/kalendar-podujati-2026', 7],
        [1284, 'V.I.A.C. - Inštitút pre podporu a rozvoj mládeže', 'https://www.ozviac.sk/kategorie/podujatia/', 14],
        [850, 'Fórum života o.z', 'https://forumzivota.sk/category/udalosti/', 7],
        [227, 'Rožňavská diecéza', 'https://www.burv.sk/farske-oznamy', 7],
        [156, 'eRko – Hnutie kresťanských spoločenstiev detí', 'https://erko.sk/pre-erkarov/kalendar/', 7],
        [93, 'Ekumenické spoločenstvo cirkví a náboženských spoločností na území mesta Košice', 'https://ekumenake.rimkat.sk/category/pozvanky/', 30],
        [97, 'Košická arcidiecéza', 'https://www.ke-arcidieceza.sk/sk/aktuality', 7],
        [973, 'Rímskokatolícka farnosť Bratislava – Prievoz', 'https://fara-ba-prievoz.sk/category/farske-oznamy/', 7],
        [1625, 'Kolednícka akcia Dobrá novina', 'https://www.dobranovina.sk/kalendar-podujati/', 7],
        [1560, 'Dominikánske mariánske centrum - DMC', 'https://dmc.sk/kalendar-podujati', 3],
        [73, 'Občianske združenie Katarínka', 'https://www.katarinka.sk/projekt-katarinka/verejne-akcie-a-podujatia/', 30],
        [150, 'Centrum pomoci pre rodinu - Trnava', 'https://www.cppr.sk/kalendar/', 30],
        [1208, 'Nádej - spoločenstvo slobodných', 'https://singlekatolici.sk/najnovsie/', 30],
        [200, 'Trenčín - Centrum pre rodinu', 'https://www.cprtrencin.sk/kalendar/datum/rok/', 7],
        [1389, 'Národný týždeň manželstva, o.z', 'https://www.ntm.sk/vsetky-podujatia/', 7],
        [1147, '40 dní za život', 'https://www.40dnizazivot.sk/sprievodne-akcie', 7],
        [639, 'Komisia pre mládež Bratislavskej arcidiecézy', 'https://www.mladezba.sk/kalendar/', 30],
        [157, 'Slovenský skauting', 'https://skauting.sk/skauti/podujatia/', 30],
        [439, 'sestry redemptoristky', 'https://redemptoristky.sk/pozyvame-ta/', 30],
        [1078, 'Poradenské centrum pre rodiny Family Garden', 'https://familygarden.sk/udalosti/', 30],
        [138, 'farnosť Ladce', 'https://ladce.fara.sk/', 7],
        [924, 'Rodina BB', 'https://rodinabb.sk/o-nas/kalendar-aktivit/', 30],
        [1271, 'rímskokatolícka farnosť v Šaštíne', 'https://www.bazilika.sk/farskeoznamy', 7],
        [279, 'Farnosť Levoča', 'https://www.farnostlevoca.sk/oznamy/', 30],
        [114, 'Spoločenstvo kresťanského života CVX', 'https://www.cvx.sk/kalendar/', 14],
        [522, 'Diecézny katechetický úrad Spišskej diecézy', 'https://www.dkuspis.sk/kalendar-udalosti/', 14],
        [585, 'Farnosť Košice – Dóm', 'https://domsvalzbety.sk/farske-oznamy/', 7],
        [635, 'Misijné dielo detí', 'https://misijnediela.sk/akcie/', 30],
        [519, 'Združenie mladých Laura', 'https://laura-mladez.sk/category/sportove-podujatia/', 7],
        [1876, 'Slovenská provincia Spoločnosti Ježišovej', 'https://jezuiti.sk/category/aktuality/', 7],
        [675, 'Rímskokatolícka cyrilometodská bohoslovecká fakulta UK – Kňazský seminár sv. Gorazda', 'https://frcth.uniba.sk/aktuality/', 7],
    ];

    public function up(): void
    {
        foreach (self::SOURCES as [$canalId, $name, $url, $days]) {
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
                'note' => 'Prieskum webov 6. 12. 2026',
                'estimated_interval_days' => $days,
            ]);
        }
    }

    public function down(): void
    {
        // Zoznam spravuje super-admin; zdroje sa odoberajú v administrácii.
    }
};
