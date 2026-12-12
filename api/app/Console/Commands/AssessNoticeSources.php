<?php

namespace App\Console\Commands;

use App\Enums\CanalIdentityMode;
use App\Enums\ModelStatus;
use App\Models\Canal;
use App\Services\Notices\NoticeSourceAssessor;
use App\Services\Profiles\ProfileEnricher;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * „Pečiatka“ webu nových kanálov: po dopísaní profilu (web, e-mail…) sa posúdi,
 * či má zmysel sledovať na webe akcie. Posúdenie sa opakuje po čase a po zmene
 * adresy webu. Staré kanály bez webového zdroja sa berú len s `--backlog`.
 */
class AssessNoticeSources extends Command
{
    protected $signature = 'app:notice-sources-assess {--batch=2 : Najviac kanálov na beh} {--backlog : Aj kanály založené pred zavedením posúdenia}';

    protected $description = 'Assess whether websites of new canals are worth watching for notices and create sources';

    public function handle(NoticeSourceAssessor $assessor, ProfileEnricher $enricher): int
    {
        if (! $assessor->enabled()) {
            return self::SUCCESS;
        }

        $lock = Cache::lock('notice-sources-assess', 300);

        if (! $lock->get()) {
            return self::SUCCESS;
        }

        try {
            $done = 0;

            foreach ($this->candidates((int) $this->option('batch') * 4) as $canal) {
                // Pri novom kanáli sa web a kontakty ešte môžu dopisovať — staršie kanály už majú web ustálený.
                if ($canal->created_at?->gt(now()->subDay()) && $enricher->pending($canal)) {
                    continue;
                }

                $assessor->assess($canal);

                if (++$done >= (int) $this->option('batch')) {
                    break;
                }
            }

            $this->info("Assessed canals: {$done}");
        } finally {
            $lock->release();
        }

        return self::SUCCESS;
    }

    /** @return Collection<int, Canal> */
    private function candidates(int $limit)
    {
        $since = config('notice_sources.assess_since');

        return Canal::query()
            ->whereNotNull('canals.website')->where('canals.website', '!=', '')
            ->whereIn('canals.status', [ModelStatus::Published->value, ModelStatus::Draft->value])
            ->where('canals.identity_mode', CanalIdentityMode::Organization->value)
            ->leftJoin('notice_source_assessments as a', 'a.canal_id', '=', 'canals.id')
            ->where(function ($q) {
                // Bez posúdenia, po zmene adresy webu alebo keď sa posúdenie vyslúžilo.
                $q->whereNull('a.id')
                    ->orWhereRaw('a.website_hash <> SHA1(LOWER(TRIM(canals.website)))')
                    ->orWhere('a.next_review_at', '<=', now());
            })
            ->when(! $this->option('backlog'), function ($q) use ($since) {
                $q->where(fn ($q) => $q->whereNotNull('a.id')
                    ->orWhere('canals.created_at', '>=', $since)
                    ->orWhereExists(fn ($s) => $s->select(DB::raw(1))->from('notice_sources')->whereColumn('notice_sources.canal_id', 'canals.id')->where('notice_sources.auto', true)));
            })
            // Najnovšie kanály prvé, potom tie, čo čakajú najdlhšie.
            ->orderByRaw('a.id IS NULL DESC')->orderByDesc('canals.id')
            ->select('canals.*')
            ->limit($limit)
            ->get();
    }
}
