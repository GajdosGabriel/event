<?php

namespace Tests\Feature;

use App\Enums\FileType;
use App\Enums\ModelStatus;
use App\Enums\PersonRole;
use App\Models\Canal;
use App\Models\Event;
use App\Models\Person;
use App\Services\Notices\BulletinAnalyzer;
use App\Services\Notices\NoticePublisher;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestSupport\CanalSetupTest;

class CanalBulletinTest extends CanalSetupTest
{
    private function row(array $attributes): array
    {
        return array_merge([
            'name' => 'Biblická hodina', 'day' => 8, 'month' => 12, 'year' => null, 'weekday' => null,
            'time' => '17:30', 'end_day' => null, 'end_month' => null, 'note' => null, 'place' => null,
            'category' => 'women', 'rsvp' => 'attend',
        ], $attributes);
    }

    private function items(Canal $canal, array ...$rows): array
    {
        return app(BulletinAnalyzer::class)->items($canal, $rows, CarbonImmutable::parse('2026-12-05', 'Europe/Bratislava'));
    }

    public function test_dates_are_completed_and_checked_in_code(): void
    {
        $canal = Canal::factory()->active()->create();

        [$past, $fine, $mismatch, $fixed] = $this->items(
            $canal,
            // Nedeľa 3. 1. s rokom 2026 je preklep — nedeľa je až v roku 2027.
            $this->row(['name' => 'Preklep', 'day' => 3, 'month' => 1, 'year' => 2026, 'weekday' => 7]),
            $this->row(['name' => 'Minulé', 'day' => 4, 'month' => 12]),
            $this->row(['name' => 'Sporné', 'day' => 9, 'month' => 12, 'weekday' => 1]),
            $this->row(['name' => 'V poriadku', 'note' => 'Kontakt jana@example.com, 0907 715 911.']),
        );

        $this->assertSame(['2026-12-04', ['past']], [$past['date'], $past['warnings']]);
        $this->assertSame([], $fine['warnings']);
        $this->assertStringNotContainsString('@', $fine['note']);
        $this->assertStringNotContainsString('715', $fine['note']);
        $this->assertSame(['weekday_mismatch'], $mismatch['warnings']);
        $this->assertSame(['2027-01-03', ['year_fixed']], [$fixed['date'], $fixed['warnings']]);
    }

    public function test_next_bulletin_updates_instead_of_duplicating(): void
    {
        Notification::fake();
        $canal = $this->canalPrimary;
        $user = $this->user;
        $publisher = app(NoticePublisher::class);

        $publisher->publish($canal, $user, $this->items($canal, $this->row([])));
        $again = $this->items($canal, $this->row(['name' => 'Biblická hodina pre ženy', 'time' => '17:30']));

        $this->assertSame(['exists'], $again[0]['warnings']);
        $this->assertSame(['exists'], $this->items($canal, $this->row(['name' => 'Štúdium knihy Rút']))[0]['warnings']);
        $this->assertSame(['created' => 0, 'updated' => 1], $publisher->publish($canal, $user, $again));
        $this->assertSame(1, Event::query()->notices()->count());
        $this->assertSame(['time_changed'], $this->items($canal, $this->row(['name' => 'Biblická hodina pre ženy', 'time' => '18:00']))[0]['warnings']);
        Notification::assertNothingSent();
    }

    public function test_owner_uploads_reviews_and_publishes(): void
    {
        Notification::fake();
        config(['openai.api_key' => 'test', 'content_review.enabled' => false]);
        Http::fake(['api.openai.com/*' => Http::response([
            'choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode([
                'title' => 'Informačný list 12/2026',
                'items' => [$this->row(['day' => 28, 'month' => 12, 'year' => now()->year + 1])],
            ])]]],
        ])]);
        $canal = $this->canalPrimary;
        Sanctum::actingAs($this->user);

        $file = UploadedFile::fake()->createWithContent('list.txt', str_repeat('Biblická hodina 28.12. o 17:30. Kontakt: jana@example.com. ', 5));
        $items = $this->post("/api/dashboard/canals/{$canal->id}/bulletin/analyze", ['file' => $file], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('title', 'Informačný list 12/2026')
            ->json('items');

        Http::assertSent(fn ($request) => ! str_contains($request->body(), 'jana@example.com'));
        $this->assertDatabaseCount('events', 0);

        $this->postJson("/api/dashboard/canals/{$canal->id}/bulletin/publish", ['items' => $items])
            ->assertOk()
            ->assertJsonPath('created', 1);
        $this->getJson("/api/canals/{$canal->id}/notices")->assertJsonCount(1);
    }

    public function test_web_page_and_pasted_text_are_read_without_mass_intentions(): void
    {
        $this->fakePublicDns();
        config(['openai.api_key' => 'test']);
        $html = '<html><nav>Menu</nav><script>var a = 1;</script><h1>Farské oznamy</h1><table><tr><td>Streda 16:00</td>'
            .'<td>+ Stanislav Vzorný</td></tr></table><p>Pozývame na adventný koncert 28. decembra o 18:00 v kostole.</p>'
            .'<p>Srdečne ste všetci vítaní, vstup je voľný.</p></html>';
        Http::fake([
            'api.openai.com/*' => Http::response(['choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode([
                'title' => 'Oznamy', 'items' => [$this->row(['day' => 28])],
            ])]]]]),
            'farnost.example.com/oznamy' => Http::response($html, 200, ['Content-Type' => 'text/html; charset=utf-8']),
            'farnost.example.com/*' => Http::response('', 404),
        ]);
        $url = "/api/dashboard/canals/{$this->canalPrimary->id}/bulletin/analyze";
        Sanctum::actingAs($this->user);

        $this->postJson($url, ['url' => 'http://farnost.example.com/oznamy'])->assertOk()->assertJsonCount(1, 'items');
        Http::assertSent(fn ($request) => str_contains($request->url(), 'openai')
            && str_contains($request->data()['messages'][1]['content'], 'adventný koncert')
            && ! str_contains($request->data()['messages'][1]['content'], 'Vzorný')
            && ! str_contains($request->data()['messages'][1]['content'], 'var a'));

        $this->postJson($url, ['text' => 'Biblická hodina 28. 12. o 17:30 v modlitebni.'])->assertOk();
        $this->postJson($url, ['url' => 'http://farnost.example.com/chyba'])->assertStatus(422)->assertJsonPath('message', __('bulletin.url_failed'));
        $this->postJson($url, ['url' => 'http://127.0.0.1/tajne'])->assertStatus(422)->assertJsonPath('message', __('bulletin.url_refused'));
        $this->postJson($url, [])->assertJsonValidationErrors('file');
    }

    public function test_foreign_canal_is_refused_and_foreign_events_cannot_be_overwritten(): void
    {
        $canal = $this->canalPrimary;
        $foreign = Canal::factory()->active()->create();
        $user = $this->user;
        $event = Event::factory()->create(['canal_id' => $canal->id, 'user_id' => $user->id, 'name' => 'Koncert']);
        Sanctum::actingAs($user);
        $item = ['name' => 'Prepis', 'date' => '2027-01-10', 'time' => '10:00', 'existing_id' => $event->id];

        $this->postJson("/api/dashboard/canals/{$foreign->id}/bulletin/publish", ['items' => [$item]])->assertForbidden();
        $this->postJson("/api/admin/canals/{$canal->id}/bulletin/publish", ['items' => [$item]])->assertForbidden();
        $this->postJson("/api/dashboard/canals/{$canal->id}/bulletin/publish", ['items' => [$item]])->assertNotFound();
        $this->assertSame('Koncert', $event->fresh()->name);
    }

    public function test_live_notice_exposes_stream_url_and_question_board(): void
    {
        Notification::fake();
        config(['content_review.enabled' => false]);
        $canal = $this->canalPrimary;
        Sanctum::actingAs($this->user);

        $started = now('Europe/Bratislava')->subMinutes(10);
        $future = now('Europe/Bratislava')->addDays(3);

        $this->postJson("/api/dashboard/canals/{$canal->id}/bulletin/publish", [
            'items' => [
                [
                    'name' => 'Online webinár',
                    'date' => $started->format('Y-m-d'),
                    'time' => $started->format('H:i'),
                    'stream_url' => 'https://meet.example.com/webinar',
                    'enable_questions' => true,
                ],
                [
                    'name' => 'Budúce stretnutie',
                    'date' => $future->format('Y-m-d'),
                    'time' => '18:00',
                ],
            ],
        ])->assertOk()->assertJsonPath('created', 2);

        $response = $this->getJson("/api/canals/{$canal->id}/notices")
            ->assertOk()
            ->assertJsonCount(2);

        $notices = collect($response->json());
        $live = $notices->firstWhere('name', 'Online webinár');
        $upcoming = $notices->firstWhere('name', 'Budúce stretnutie');

        $this->assertTrue($live['is_live']);
        $this->assertSame('https://meet.example.com/webinar', $live['stream_url']);
        $this->assertTrue($live['question_board']['is_open']);
        $this->assertNotEmpty($live['question_board']['token']);

        $this->assertFalse($upcoming['is_live']);
        $this->assertNull($upcoming['stream_url']);
        $this->assertNull($upcoming['question_board']);
    }

    public function test_notice_returns_phase_recording_persons_and_attachments(): void
    {
        $canal = $this->canalPrimary;
        $user = $this->user;

        $endedWithValue = Event::factory()->create([
            'format' => Event::FORMAT_NOTICE,
            'canal_id' => $canal->id,
            'user_id' => $user->id,
            'name' => 'Včerajší webinár',
            'start_at' => now()->subDay()->subHours(2),
            'end_at' => now()->subDay(),
            'status' => ModelStatus::Published,
            'published_at' => now()->subDays(2),
            'meta' => ['notice' => ['recording_url' => 'https://youtu.be/demo']],
        ]);

        Event::factory()->create([
            'format' => Event::FORMAT_NOTICE,
            'canal_id' => $canal->id,
            'user_id' => $user->id,
            'name' => 'Včerajší prázdny oznam',
            'start_at' => now()->subDay()->subHours(2),
            'end_at' => now()->subDay(),
            'status' => ModelStatus::Published,
            'published_at' => now()->subDays(2),
        ]);

        $person = Person::create([
            'first_name' => 'Ján',
            'last_name' => 'Novák',
            'prefix' => 'Mgr.',
        ]);
        $endedWithValue->persons()->attach($person->id, [
            'role' => PersonRole::Speaker->value,
            'role_label' => 'Prednášajúci',
            'source' => 'manual',
            'confidence' => 100,
        ]);

        $endedWithValue->files()->create([
            'name' => 'Prezentácia',
            'original_name' => 'prezentacia.pdf',
            'extension' => 'pdf',
            'size' => 12345,
            'mime_type' => 'application/pdf',
            'disk' => 'public',
            'path' => 'events/prezentacia.pdf',
            'type' => FileType::FILE,
            'is_primary' => false,
            'sort_order' => 0,
        ]);

        $endedWithValue->ensureQuestionBoard()->update([
            'is_open' => false,
            'questions_count' => 3,
        ]);

        $response = $this->getJson("/api/canals/{$canal->id}/notices")
            ->assertOk()
            ->assertJsonCount(1);

        $item = $response->json(0);

        $this->assertSame('after', $item['phase']);
        $this->assertFalse($item['is_live']);
        $this->assertSame('https://youtu.be/demo', $item['recording_url']);
        $this->assertSame(3, $item['question_board']['questions_count']);
        $this->assertSame('after', $item['question_board']['phase']);
        $this->assertSame('Mgr. Ján Novák', $item['persons'][0]['display_name']);
        $this->assertSame('Prezentácia', $item['attachments'][0]['name']);
        $this->assertTrue($item['has_detail']);
    }

    public function test_require_attendance_hides_stream_url_until_checkin(): void
    {
        Notification::fake();
        config(['content_review.enabled' => false]);
        $canal = $this->canalPrimary;
        Sanctum::actingAs($this->user);

        $started = now('Europe/Bratislava')->subMinutes(5);

        $this->postJson("/api/dashboard/canals/{$canal->id}/bulletin/publish", [
            'items' => [
                [
                    'name' => 'Chránený webinár',
                    'date' => $started->format('Y-m-d'),
                    'time' => $started->format('H:i'),
                    'rsvp' => 'none',
                    'stream_url' => 'https://zoom.example.com/secret',
                    'require_attendance' => true,
                ],
            ],
        ])->assertOk()->assertJsonPath('created', 1);

        $notice = $this->getJson("/api/canals/{$canal->id}/notices")
            ->assertOk()
            ->json(0);

        $this->assertNull($notice['stream_url']);
        $this->assertTrue($notice['has_stream']);
        $this->assertTrue($notice['require_attendance']);

        $this->postJson("/api/events/{$notice['id']}/attendance", ['name' => 'Eva'])
            ->assertCreated()
            ->assertJsonPath('stream_url', 'https://zoom.example.com/secret');
    }

    public function test_dashboard_updates_notice_webinar_and_recording_fields(): void
    {
        $canal = $this->canalPrimary;
        $event = Event::factory()->create([
            'format' => Event::FORMAT_NOTICE,
            'canal_id' => $canal->id,
            'venue_id' => null,
            'user_id' => $this->user->id,
            'name' => 'Online hodina',
            'status' => ModelStatus::Published,
        ]);
        Sanctum::actingAs($this->user);

        $this->putJson("/api/dashboard/events/{$event->id}", [
            'name' => 'Online hodina',
            'venue_id' => null,
            'notice_stream_url' => 'https://meet.example.com/live',
            'notice_recording_url' => 'https://youtu.be/recording',
            'notice_require_attendance' => true,
        ])->assertOk()
            ->assertJsonPath('notice_stream_url', 'https://meet.example.com/live')
            ->assertJsonPath('notice_recording_url', 'https://youtu.be/recording')
            ->assertJsonPath('notice_require_attendance', true);

        $fresh = $event->fresh();
        $this->assertSame('https://meet.example.com/live', data_get($fresh->meta, 'notice.stream_url'));
        $this->assertSame('https://youtu.be/recording', data_get($fresh->meta, 'notice.recording_url'));
        $this->assertTrue((bool) data_get($fresh->meta, 'notice.require_attendance'));
    }

    public function test_notice_feedback_and_push_subscriptions(): void
    {
        $canal = $this->canalPrimary;
        $past = Event::factory()->create([
            'format' => Event::FORMAT_NOTICE,
            'canal_id' => $canal->id,
            'user_id' => $this->user->id,
            'name' => 'Skončený webinár',
            'start_at' => now()->subDay()->subHours(2),
            'end_at' => now()->subDay(),
            'status' => ModelStatus::Published,
            'published_at' => now()->subDays(2),
        ]);

        $this->postJson("/api/events/{$past->id}/feedback", [
            'rating' => 5,
            'comment' => 'Výborná prednáška!',
            'name' => 'Mária',
        ])->assertCreated()
            ->assertJsonPath('rating', 5);

        $this->assertDatabaseHas('notice_feedback', [
            'event_id' => $past->id,
            'rating' => 5,
            'author_name' => 'Mária',
        ]);

        $notice = $this->getJson("/api/canals/{$canal->id}/notices")
            ->assertOk()
            ->json(0);
        $this->assertSame(1, $notice['feedback_count']);

        $this->postJson('/api/push-subscriptions', [
            'endpoint' => 'https://push.example.com/sub/123',
            'keys' => ['p256dh' => 'key-p256', 'auth' => 'key-auth'],
            'canal_ids' => [$canal->id],
        ])->assertOk()
            ->assertJsonPath('status', 'subscribed');

        $this->assertDatabaseHas('push_subscriptions', [
            'endpoint' => 'https://push.example.com/sub/123',
        ]);

        $starting = Event::factory()->create([
            'format' => Event::FORMAT_NOTICE,
            'canal_id' => $canal->id,
            'user_id' => $this->user->id,
            'name' => 'Začínajúci webinár',
            'start_at' => now()->addMinutes(10),
            'end_at' => now()->addMinutes(70),
            'status' => ModelStatus::Published,
            'published_at' => now()->subHour(),
            'meta' => ['notice' => ['stream_url' => 'https://meet.example.com/soon']],
        ]);

        $this->artisan('app:notices-notify-starting')->assertSuccessful();
        $this->assertNotNull(data_get($starting->fresh()->meta, 'notice.starting_notified_at'));

        $this->deleteJson('/api/push-subscriptions', [
            'endpoint' => 'https://push.example.com/sub/123',
        ])->assertNoContent();
    }
}
