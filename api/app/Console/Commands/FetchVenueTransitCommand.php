<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\Venue;
use App\Services\Transit\OsmTransitLookup;
use Illuminate\Console\Command;

class FetchVenueTransitCommand extends Command
{
    protected $signature = 'venues:fetch-transit
        {--event=* : ID podujatia (vyhľadá MHD pre miesto tohto podujatia)}
        {--venue=* : ID miesta (venue)}
        {--missing : Doplniť iba miesta s overenou polohou, ktoré ešte nemajú transit_info}
        {--limit=10 : Maximálny počet miest pri --missing}
        {--force : Prepísať už existujúce transit_info}
        {--dry-run : Len vypísať výsledok bez uloženia do DB}';

    protected $description = 'Vyhľadá a raz uloží info o MHD zastávkach a linkách z OpenStreetMap (Overpass API) priamo na miesto (venue).';

    public function handle(OsmTransitLookup $lookup): int
    {
        $eventIds = array_filter(array_map('intval', (array) $this->option('event')));
        $venueIds = array_filter(array_map('intval', (array) $this->option('venue')));
        $missing = (bool) $this->option('missing');
        $force = (bool) $this->option('force');
        $dryRun = (bool) $this->option('dry-run');

        if ($eventIds !== []) {
            $eventVenues = Event::query()
                ->whereIn('id', $eventIds)
                ->whereNotNull('venue_id')
                ->pluck('venue_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $venueIds = array_values(array_unique(array_merge($venueIds, $eventVenues)));
        }

        if ($missing) {
            $limit = max(1, (int) $this->option('limit'));
            $venues = Venue::query()
                ->whereNull('transit_info')
                ->whereIn('coordinates_source', OsmTransitLookup::RELIABLE_SOURCES)
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->whereNotNull('street')
                ->where('street', '!=', '')
                ->withCount('events')
                ->orderByDesc('events_count')
                ->orderBy('id')
                ->limit($limit)
                ->get();
        } elseif ($venueIds !== []) {
            $venues = Venue::query()->whereIn('id', $venueIds)->get();
        } else {
            $this->error('Zadaj --event=ID, --venue=ID alebo --missing.');

            return self::FAILURE;
        }

        if ($venues->isEmpty()) {
            $this->info('Žiadne miesta na spracovanie.');

            return self::SUCCESS;
        }

        $total = $venues->count();
        $saved = 0;
        $empty = 0;
        $failed = 0;

        foreach ($venues as $index => $venue) {
            if (! $force && $venue->transit_info !== null) {
                $this->line("Venue #{$venue->id} ({$venue->name}): preskočené (už má transit_info). Použi --force na prepísanie.");

                continue;
            }

            if (! $lookup->hasReliableCoordinates($venue)) {
                $this->warn("Venue #{$venue->id} ({$venue->name}): preskočené (coordinates_source={$venue->coordinates_source}).");

                continue;
            }

            if ($index > 0) {
                sleep(2);
            }

            $num = $index + 1;
            $evLabel = isset($venue->events_count) ? " | {$venue->events_count} eventov" : '';
            $this->line("[{$num}/{$total}] Venue #{$venue->id} ({$venue->name}){$evLabel} [{$venue->latitude}, {$venue->longitude}]...");

            try {
                $info = $lookup->lookupForVenue($venue);
            } catch (\Throwable $e) {
                $failed++;
                $this->error("  Chyba: {$e->getMessage()}");

                continue;
            }

            if ($info === null) {
                $empty++;
                $this->warn('  Žiadna zastávka MHD v okolí.');

                continue;
            }

            foreach ($info['stops'] as $stop) {
                $lines = $stop['lines'] !== [] ? 'linky: '.implode(', ', $stop['lines']) : 'bez čísel liniek';
                $this->info("  - {$stop['name']} (~{$stop['walk_min']} min / {$stop['distance_m']} m) [{$lines}]");
            }

            if ($info['train_station']) {
                $this->line("  ŽST: {$info['train_station']['name']} ({$info['train_station']['distance_m']} m)");
            }
            if ($info['bus_station']) {
                $this->line("  AS:  {$info['bus_station']['name']} ({$info['bus_station']['distance_m']} m)");
            }
            foreach ($info['parking'] ?? [] as $spot) {
                $fee = $spot['fee'] ? " [{$spot['fee']}]" : '';
                $this->line("  Parkovanie: {$spot['name']} (~{$spot['walk_min']} min / {$spot['distance_m']} m){$fee}");
            }

            if (! $dryRun) {
                $venue->transit_info = $info;
                $venue->save();
                $saved++;
                $this->info('  Uložené.');
            }
        }

        $this->newLine();
        $this->info("Hotovo: uložené={$saved}, bez MHD={$empty}, chyby={$failed}.");

        return self::SUCCESS;
    }
}
