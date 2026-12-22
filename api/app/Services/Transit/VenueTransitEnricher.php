<?php

namespace App\Services\Transit;

use App\Models\Venue;
use App\Services\OpenAI\AiUsageRecorder;
use App\Services\OpenAI\ChatGPT;
use Illuminate\Support\Facades\Log;

/**
 * Zostaví `transit_info` pre miesto z overených dát OpenStreetMap (Overpass)
 * a ak sa v okolí našla MHD alebo parkovanie, doplní stručný AI popis (`note`,
 * `parking_note`).
 *
 * Ak v okolí nie je žiadna zastávka MHD ani parkovisko, AI sa vôbec nevolá
 * a vráti sa overený prázdny výsledok (`stops: [], parking: []`), aby sa
 * k miestu automatika už nevracala.
 */
class VenueTransitEnricher
{
    public function __construct(
        private readonly OsmTransitLookup $osmLookup,
        private readonly ChatGPT $chatGPT,
        private readonly AiUsageRecorder $usageRecorder,
    ) {}

    public function hasReliableCoordinates(Venue $venue): bool
    {
        return $this->osmLookup->hasReliableCoordinates($venue);
    }

    /**
     * @return array<string, mixed>|null `null` iba ak miesto nemá overenú polohu
     */
    public function enrich(Venue $venue, bool $withAi = true): ?array
    {
        $info = $this->osmLookup->lookupForVenue($venue);

        if ($info === null) {
            return null;
        }

        $hasTransitOrParking = ($info['stops'] ?? []) !== [] || ($info['parking'] ?? []) !== [];

        if (! $withAi || ! $hasTransitOrParking || (string) config('openai.api_key') === '') {
            return $info;
        }

        try {
            $notes = $this->usageRecorder->within($venue, fn () => $this->chatGPT->extractTransitNotes([
                'name' => $venue->name,
                'street' => $venue->street,
                'city' => $venue->municipality?->fullname,
                'stops' => $info['stops'],
                'train_station' => $info['train_station'],
                'bus_station' => $info['bus_station'],
                'parking' => $info['parking'],
            ]));

            if (($info['stops'] ?? []) !== [] && $notes['note'] !== null) {
                $info['note'] = $notes['note'];
            }
            if (($info['parking'] ?? []) !== [] && $notes['parking_note'] !== null) {
                $info['parking_note'] = $notes['parking_note'];
            }
        } catch (\Throwable $e) {
            Log::warning('AI popis dopravy pre miesto zlyhal; ukladám OSM dáta bez popisu.', [
                'venue_id' => $venue->id,
                'error' => $e->getMessage(),
            ]);
        }

        return $info;
    }
}
