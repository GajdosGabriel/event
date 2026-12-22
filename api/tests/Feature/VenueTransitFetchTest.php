<?php

namespace Tests\Feature;

use App\Enums\ModelStatus;
use App\Models\AiUsage;
use App\Models\Venue;
use App\Services\Lookups\PlaceLookups;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VenueTransitFetchTest extends TestCase
{
    use RefreshDatabase;

    private function createVenue(array $attributes = []): Venue
    {
        return Venue::factory()->create(array_merge([
            'name' => 'Dom kultúry Test',
            'street' => 'Hlavná 1',
            'latitude' => 48.1486,
            'longitude' => 17.1077,
            'coordinates_source' => 'address',
            'status' => ModelStatus::Published->value,
        ], $attributes));
    }

    public function test_missing_saves_osm_data_and_ai_notes_when_stops_found(): void
    {
        config(['openai.api_key' => 'test-key', 'openai.reply_model' => 'gpt-4o-mini']);

        $venue = $this->createVenue();

        Http::fake([
            '*/overpass/api/interpreter' => Http::sequence()
                ->push([
                    'elements' => [
                        [
                            'type' => 'node',
                            'id' => 101,
                            'lat' => 48.1490,
                            'lon' => 17.1080,
                            'tags' => ['highway' => 'bus_stop', 'name' => 'Námestie SNP', 'route_ref' => '31;39'],
                        ],
                    ],
                ])
                ->push([
                    'elements' => [
                        [
                            'type' => 'node',
                            'id' => 201,
                            'lat' => 48.1580,
                            'lon' => 17.1060,
                            'tags' => ['railway' => 'station', 'name' => 'Bratislava hlavná stanica'],
                        ],
                    ],
                ])
                ->push([
                    'elements' => [
                        [
                            'type' => 'node',
                            'id' => 301,
                            'lat' => 48.1488,
                            'lon' => 17.1079,
                            'tags' => ['amenity' => 'parking', 'name' => 'Parkovisko Centrum', 'fee' => 'yes'],
                        ],
                    ],
                ]),
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'model' => 'gpt-4o-mini',
                'choices' => [[
                    'finish_reason' => 'stop',
                    'message' => [
                        'content' => json_encode([
                            'note' => 'Vystúpte na zastávke Námestie SNP (1 min pešo), stoja tam linky 31 a 39.',
                            'parking_note' => 'Najbližšie je platené Parkovisko Centrum (1 min pešo).',
                        ], JSON_UNESCAPED_UNICODE),
                    ],
                ]],
                'usage' => ['prompt_tokens' => 120, 'completion_tokens' => 40],
            ]),
        ]);

        $this->artisan('venues:fetch-transit', ['--missing' => true, '--limit' => 5])
            ->assertSuccessful();

        $venue->refresh();

        $this->assertIsArray($venue->transit_info);
        $this->assertSame('osm_overpass', $venue->transit_info['source']);
        $this->assertCount(1, $venue->transit_info['stops']);
        $this->assertSame('Námestie SNP', $venue->transit_info['stops'][0]['name']);
        $this->assertSame(['31', '39'], $venue->transit_info['stops'][0]['lines']);
        $this->assertSame('Bratislava hlavná stanica', $venue->transit_info['train_station']['name']);
        $this->assertCount(1, $venue->transit_info['parking']);
        $this->assertSame('Vystúpte na zastávke Námestie SNP (1 min pešo), stoja tam linky 31 a 39.', $venue->transit_info['note']);
        $this->assertSame('Najbližšie je platené Parkovisko Centrum (1 min pešo).', $venue->transit_info['parking_note']);

        $this->assertDatabaseHas('ai_usages', [
            'feature' => 'venue_transit',
            'subject_type' => 'Venue',
            'subject_id' => $venue->id,
            'success' => true,
        ]);
    }

    public function test_empty_osm_result_is_saved_without_calling_ai_and_skipped_on_next_run(): void
    {
        config(['openai.api_key' => 'test-key', 'openai.reply_model' => 'gpt-4o-mini']);

        $venue = $this->createVenue(['name' => 'Samota v lese']);

        Http::fake([
            '*/overpass/api/interpreter' => Http::response(['elements' => []]),
            'https://api.openai.com/v1/chat/completions' => Http::response([], 500),
        ]);

        $this->artisan('venues:fetch-transit', ['--missing' => true, '--limit' => 5])
            ->assertSuccessful();

        $venue->refresh();

        $this->assertIsArray($venue->transit_info);
        $this->assertSame('osm_overpass', $venue->transit_info['source']);
        $this->assertSame([], $venue->transit_info['stops']);
        $this->assertSame([], $venue->transit_info['parking']);
        $this->assertNull($venue->transit_info['train_station']);
        $this->assertNull($venue->transit_info['bus_station']);
        $this->assertArrayNotHasKey('note', $venue->transit_info);
        $this->assertSame(0, AiUsage::query()->count());

        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'api.openai.com'));

        // Druhý beh už toto miesto neotvára — transit_info nie je NULL.
        $this->artisan('venues:fetch-transit', ['--missing' => true, '--limit' => 5])
            ->expectsOutputToContain('Žiadne miesta na spracovanie.')
            ->assertSuccessful();
    }

    public function test_unreliable_coordinates_are_ignored_by_missing(): void
    {
        $venue = $this->createVenue(['coordinates_source' => 'municipality']);

        Http::fake();

        $this->artisan('venues:fetch-transit', ['--missing' => true, '--limit' => 5])
            ->expectsOutputToContain('Žiadne miesta na spracovanie.')
            ->assertSuccessful();

        $this->assertNull($venue->fresh()->transit_info);
        Http::assertNothingSent();
    }

    public function test_ai_failure_still_saves_osm_data(): void
    {
        config(['openai.api_key' => 'test-key', 'openai.reply_model' => 'gpt-4o-mini']);

        $venue = $this->createVenue();

        Http::fake([
            '*/overpass/api/interpreter' => Http::sequence()
                ->push([
                    'elements' => [
                        [
                            'type' => 'node',
                            'id' => 101,
                            'lat' => 48.1490,
                            'lon' => 17.1080,
                            'tags' => ['highway' => 'bus_stop', 'name' => 'Zochova', 'route_ref' => '31'],
                        ],
                    ],
                ])
                ->push(['elements' => []])
                ->push(['elements' => []]),
            'https://api.openai.com/v1/chat/completions' => Http::response(['error' => ['message' => 'bad request']], 400),
        ]);

        $this->artisan('venues:fetch-transit', ['--missing' => true, '--limit' => 5])
            ->assertSuccessful();

        $venue->refresh();

        $this->assertIsArray($venue->transit_info);
        $this->assertCount(1, $venue->transit_info['stops']);
        $this->assertSame('Zochova', $venue->transit_info['stops'][0]['name']);
        $this->assertArrayNotHasKey('note', $venue->transit_info);
    }

    public function test_moving_venue_resets_osm_transit_info_but_keeps_manual_notes(): void
    {
        $osmVenue = $this->createVenue([
            'transit_info' => [
                'source' => 'osm_overpass',
                'fetched_at' => now()->toIso8601String(),
                'stops' => [],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [],
            ],
        ]);

        $osmVenue = $osmVenue->fresh();
        $osmVenue->latitude = 48.1600;
        $osmVenue->save();
        app(PlaceLookups::class)->afterSave($osmVenue);

        $this->assertNull($osmVenue->fresh()->transit_info);

        $manualVenue = $this->createVenue([
            'name' => 'Ručné miesto',
            'transit_info' => [
                'source' => 'manual',
                'fetched_at' => now()->toIso8601String(),
                'stops' => [],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [],
                'note' => 'Ručne napísaná poznámka k doprave.',
                'parking_note' => null,
            ],
        ]);

        $manualVenue = $manualVenue->fresh();
        $manualVenue->latitude = 48.1700;
        $manualVenue->save();
        app(PlaceLookups::class)->afterSave($manualVenue);

        $this->assertSame('Ručne napísaná poznámka k doprave.', $manualVenue->fresh()->transit_info['note']);
    }
}
