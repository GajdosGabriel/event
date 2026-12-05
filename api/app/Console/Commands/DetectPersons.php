<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Services\Persons\PersonAiExtractor;
use App\Services\Persons\PersonDetector;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Rozpozná osoby v nových a upravených podujatiach. Z plánovača beží po
 * malých dávkach, takže aj prvé naplnenie nad všetkými podujatiami prebehne
 * samo; pravidlá sú bez platených volaní.
 */
class DetectPersons extends Command
{
    protected $signature = 'app:persons-detect
        {--event= : Len jedno podujatie (ID)}
        {--limit= : Najviac podujatí v behu (0 = všetky)}
        {--time-budget= : Strop behu v sekundách (0 = bez stropu)}
        {--force : Prepočítať aj podujatia s nezmeneným textom}
        {--no-ai : Len pravidlá}';

    protected $description = 'Detect people appearing at events (invitations, titles, posters)';

    public function handle(PersonDetector $detector, PersonAiExtractor $ai): int
    {
        $start = microtime(true);
        $budget = (float) ($this->option('time-budget') ?? config('persons.time_budget'));
        $limit = (int) ($this->option('limit') ?? config('persons.batch'));
        $force = (bool) $this->option('force');
        $one = $this->option('event');

        $query = Event::query()
            ->regular()
            ->whereIn('status', ['published', 'archived', 'scheduled'])
            ->when($one, fn (Builder $q) => $q->whereKey((int) $one))
            ->when(! $one && ! $force, fn (Builder $q) => $q->where(fn (Builder $due) => $due->whereNull('persons_checked_at')
                ->orWhereColumn('updated_at', '>', 'persons_checked_at')));

        $checked = 0;
        $linked = 0;
        $failed = 0;
        // Najnovšie prvé: ich osoby návštevník uvidí najskôr.
        $ids = (clone $query)->orderByDesc('id')->when($limit > 0, fn ($q) => $q->limit($limit))->pluck('id');

        foreach ($ids->chunk(200) as $chunk) {
            foreach (Event::query()->whereKey($chunk->all())->orderByDesc('id')->get() as $event) {
                if ($budget > 0 && microtime(true) - $start > $budget) {
                    break 2;
                }
                try {
                    $linked += $detector->detect($event, $force || (bool) $one)['linked'];
                } catch (Throwable $e) {
                    report($e);
                    $failed++;
                    // Chybné podujatie nesmie blokovať frontu; vráti sa po úprave.
                    DB::table('events')->where('id', $event->id)->update(['persons_checked_at' => now()]);
                }
                $checked++;
            }
        }

        $asked = 0;
        if (! $this->option('no-ai') && $ai->enabled()) {
            $quota = $one ? 1 : min((int) config('persons.ai.per_run'), $ai->remainingToday());
            $candidates = $quota > 0
                ? $ai->candidates()->when($one, fn ($q) => $q->whereKey((int) $one))->limit($quota)->get()
                : collect();
            foreach ($candidates as $event) {
                if ($budget > 0 && microtime(true) - $start > $budget) {
                    break;
                }
                $linked += (int) $ai->extract($event);
                $asked++;
            }
        }

        // Neoverené osoby, ktorým po prepočte neostalo žiadne podujatie.
        $pruned = DB::table('persons')->whereNull('verified_at')->whereNull('ignored_at')->whereNull('canal_id')
            ->whereNotExists(fn ($q) => $q->from('event_person')->whereColumn('event_person.person_id', 'persons.id'))
            ->delete();

        $this->info("PersonsDetect: podujatí {$checked}, väzieb {$linked}, AI {$asked}, zlyhaní {$failed}, zmazaných osôb bez podujatia {$pruned}.");

        return ($failed > 0 && $failed === $checked) ? self::FAILURE : self::SUCCESS;
    }
}
