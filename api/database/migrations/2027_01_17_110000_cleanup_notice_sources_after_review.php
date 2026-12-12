<?php

use App\Models\NoticeSource;
use App\Models\NoticeSourceAssessment;
use Illuminate\Database\Migrations\Migration;

/**
 * Upratanie zdrojov oznamov po 6-dňovej kontrole (12. 12. 2026):
 * - zmaže automatické duplikáty na kanáloch, ktoré už majú ručne nastavený zdroj
 * - zmaže automatické zdroje, ktoré ušli na centrálny portál ecav.sk/aktuality/pozvanky
 * - upraví intervaly (Farnosť Levoča má týždenné PDF oznamy; grkatba.sk/akcie/ menil bočný blok článkov)
 * - vyčistí falošný oznam o PDF z pätičky Košickej arcidiecézy
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Automatické zdroje na kanáloch, ktoré už majú ručne spravovaný zdroj.
        $manualCanalIds = NoticeSource::query()
            ->where('auto', false)
            ->pluck('canal_id')
            ->unique()
            ->all();

        if ($manualCanalIds !== []) {
            NoticeSource::query()
                ->where('auto', true)
                ->whereIn('canal_id', $manualCanalIds)
                ->whereNull('draft')
                ->whereNull('published_at')
                ->delete();
        }

        // 2. Automatické zdroje ukazujúce na už importovaný centrálny portál ECAV.
        $portalSources = NoticeSource::query()
            ->where('auto', true)
            ->where('url', 'like', '%ecav.sk/aktuality/pozvanky%')
            ->get();

        foreach ($portalSources as $source) {
            NoticeSourceAssessment::query()
                ->where('canal_id', $source->canal_id)
                ->update([
                    'verdict' => NoticeSourceAssessment::NOT_WORTHWHILE,
                    'source_url' => null,
                    'reason' => 'Stránka pozvánok ECAV je centrálny portál importovaný samostatne.',
                    'next_review_at' => now()->addDays(90),
                ]);

            if ($source->draft === null && $source->published_at === null) {
                $source->delete();
            }
        }

        // 3. Úprava intervalov na základe výsledkov kontroly.
        NoticeSource::query()
            ->where('url', 'https://www.farnostlevoca.sk/oznamy/')
            ->update(['estimated_interval_days' => 7]);

        NoticeSource::query()
            ->where('url', 'https://www.grkatba.sk/akcie/')
            ->update(['estimated_interval_days' => 7]);

        // 4. PDF z pätičky Košickej arcidiecézy nie je nový oznam.
        NoticeSource::query()
            ->where('url', 'https://www.ke-arcidieceza.sk/sk/aktuality')
            ->where('new_document_url', 'like', '%/footer/%')
            ->update(['new_document_url' => null, 'new_document_at' => null]);
    }

    public function down(): void
    {
        // Údajová migrácia po kontrole sa späť nevracia.
    }
};
