<?php

use App\Models\NoticeSource;
use Illuminate\Database\Migrations\Migration;

/**
 * Úvodný odhad, ako často sa ktorý web zdroja oznamov mení — z prehliadnutia
 * ich obsahu a kanálov (RSS) 6. 12. 2026. Kým história kontrol nezíska dosť
 * zmien, podľa neho sa web kontroluje (polovica intervalu); potom ho prepíše
 * odhad zo skutočných zmien. Zdroje sa hľadajú podľa kanála a adresy ako pri
 * ostatných migráciách zdrojov, chýbajúce sa preskočia.
 */
return new class extends Migration
{
    /** @var list<array{int, string, int}> kanál, adresa, interval v dňoch */
    private const INTERVALS = [
        [162, 'https://jezuiti.sk/duchovne-cvicenia/exercicny-dom-presov/', 14],
        [195, 'https://blahoslavenstva.sk/sk', 14],
        [133, 'https://misionari.sk/courses', 14],
        [266, 'https://topolcianky.fara.sk/farske-oznamy-na1-adventnu-nedelu-b-29-11-2026/', 7],
        [70, 'https://maranathapo.sk/udalosti?view=calendar', 7],
        [458, 'https://www.farnostsala.sk/kalendar', 7],
        [347, 'https://www.biskupstvo-nitra.sk/?page_id=587', 7],
        [111, 'https://www.rodinkovo.sk/', 14],
        [902, 'https://www.edumiscentrum.sk/podujatia/', 14],
        [373, 'https://kolegium.org/events/', 14],
        [420, 'https://www.cernova.sk/', 3],
        [20, 'https://vdecav.sk/', 14],
        [29, 'https://www.grkatba.sk/akcie/', 2],
        [30, 'https://www.dcza.sk/', 14],
        [46, 'https://www.farnostnadlice.sk/index.php/oznamy/', 7],
        [48, 'https://www.grkatpo.sk/', 3],
        [67, 'https://www.grkatke.sk/akcie/', 3],
        [124, 'https://www.martindom.sk/', 7],
        [149, 'https://www.ikony.hour.sk/aktivity/c/prednasky', 30],
        [443, 'https://www.zeleznyputnik.sk/', 14],
        [811, 'https://farnostkvp.sk/oznamy/', 7],
        [1387, 'https://kbd.sk/category/aktivity/planovane/', 7],
        [1899, 'https://kyrillomethodeon.grkatba.sk/', 30],
        [1906, 'https://www.verbisti.sk/', 14],
        [1935, 'https://www.farnostbolesov.sk/nedelne-oznamy/oznamy-1adventny-tyzden-3011-6122026', 7],
        [63, 'https://misijnediela.sk/', 14],
        [232, 'https://www.zdenka.sk/sk/page/oznamy-putnickeho-kostola-v-podunajskych-biskupiciach', 14],
        [276, 'https://www.cyrilometodiada.sk/podujatia/', 30],
        [315, 'https://kklz.org/mesa%C4%8Dn%C3%A9-stretnutia', 14],
        [331, 'https://ocds.sk/', 30],
        [1710, 'https://www.fara-vesele.sk/farske-oznamy/', 7],
        [1172, 'https://cbba.sk', 7],
        [278, 'https://www.domquovadis.sk/', 7],
        [726, 'https://www.fara-kezmarok.sk/farske-oznamy', 7],
        [954, 'https://dominikani.sk/category/akcia/', 7],
        [1985, 'https://marianskasala.eu/kalendar', 7],
    ];

    public function up(): void
    {
        foreach (self::INTERVALS as [$canalId, $url, $days]) {
            NoticeSource::query()
                ->where('canal_id', $canalId)
                ->where('url', $url)
                ->whereNull('estimated_interval_days')
                ->update(['estimated_interval_days' => $days]);
        }
    }

    public function down(): void
    {
        // Úvodný odhad sa späť nevracia — stĺpec zruší predchádzajúca migrácia.
    }
};
