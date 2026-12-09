<?php

namespace Tests\Feature\Canal;

use App\Enums\CanalRole;
use App\Enums\ModelStatus;
use App\Models\Canal;
use App\Models\Event;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\CanalFollowerMessage;
use App\Services\Canals\CanalMembership;
use App\Services\OpenAI\ChatGPT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CanalContactsTest extends TestCase
{
    use RefreshDatabase;

    private function owner(Canal $canal): User
    {
        $user = User::factory()->create();
        app(CanalMembership::class)->attach($canal, $user, CanalRole::Owner);

        return $user->fresh();
    }

    private function import(Canal $canal, User $as, array $emails): TestResponse
    {
        return $this->actingAs($as)->postJson("/api/dashboard/canals/{$canal->id}/contacts", [
            'contacts' => array_map(fn (string $email) => ['email' => $email], $emails),
            'consent' => true,
        ]);
    }

    private function follows(Canal $canal, string $email): bool
    {
        return Subscription::query()->active()
            ->where('subscribable_type', Canal::class)
            ->where('subscribable_id', $canal->id)
            ->where('email', $email)
            ->exists();
    }

    public function test_import_stores_only_hashes_and_follows_after_verification(): void
    {
        Notification::fake();
        $canal = Canal::factory()->active()->create();
        $owner = $this->owner($canal);
        $existing = User::factory()->create(['email' => 'clen@example.com']);

        $this->import($canal, $owner, ['Clen@Example.com', 'novy@example.com'])
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'cl***@example.com')
            ->assertJsonPath('data.0.registered', true)
            ->assertJsonPath('data.1.registered', false);

        $stored = DB::table('canal_contacts')->get()->toJson();
        $this->assertStringNotContainsString('clen@', $stored);
        $this->assertStringNotContainsString('novy@', $stored);
        $this->assertTrue($this->follows($canal, 'clen@example.com'));

        $new = User::factory()->unverified()->create(['email' => 'novy@example.com']);
        $this->assertFalse($this->follows($canal, 'novy@example.com'));

        $new->forceFill(['email_verified_at' => now()])->save();
        $this->assertTrue($this->follows($canal, 'novy@example.com'));

        Event::factory()->create([
            'canal_id' => $canal->id,
            'user_id' => $owner->id,
            'status' => ModelStatus::Published->value,
            'published_at' => now()->addMinute(),
            'start_at' => now()->addWeek(),
            'end_at' => now()->addWeek()->addHour(),
        ]);
        $this->travel(30)->minutes();
        Notification::fake();
        $this->artisan('app:canal-followers-notify')->assertSuccessful();
        Notification::assertNothingSent();
    }

    public function test_follower_stats_split_silent_from_emailed(): void
    {
        Notification::fake();
        $canal = Canal::factory()->active()->create();
        $owner = $this->owner($canal);
        User::factory()->create(['email' => 'clen@example.com']);
        Subscription::query()->forceCreate([
            'subscribable_type' => Canal::class,
            'subscribable_id' => $canal->id,
            'email' => 'sam@example.com',
            'token' => Subscription::freshToken(),
            'confirmed_at' => now(),
        ]);

        $this->import($canal, $owner, ['clen@example.com'])->assertOk();

        $this->actingAs($owner)->getJson("/api/dashboard/canals/{$canal->id}/followers")
            ->assertOk()
            ->assertJsonPath('data', ['total' => 2, 'emails' => 1, 'silent' => 1]);

        $this->actingAs(User::factory()->create())->getJson("/api/dashboard/canals/{$canal->id}/followers")
            ->assertForbidden();
    }

    public function test_message_goes_only_to_emailed_followers_once_a_week(): void
    {
        Notification::fake();
        $canal = Canal::factory()->active()->create();
        $owner = $this->owner($canal);
        User::factory()->create(['email' => 'clen@example.com']);
        Subscription::query()->forceCreate([
            'subscribable_type' => Canal::class, 'subscribable_id' => $canal->id,
            'email' => 'sam@example.com', 'token' => Subscription::freshToken(), 'confirmed_at' => now(),
        ]);
        $this->import($canal, $owner, ['clen@example.com'])->assertOk();
        $payload = ['subject' => 'Skúška v utorok', 'body' => 'Dobrý deň, skúška bude o 18:00.'];
        $url = "/api/dashboard/canals/{$canal->id}/followers/message";

        $this->actingAs($owner)->postJson($url, $payload)->assertOk()->assertJsonPath('data.sent', 1);
        Notification::assertSentOnDemandTimes(CanalFollowerMessage::class, 1);
        Notification::assertSentOnDemand(CanalFollowerMessage::class,
            fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'sam@example.com');

        $this->actingAs($owner)->postJson($url, $payload)->assertStatus(429);
        $this->actingAs(User::factory()->create())->postJson($url, $payload)->assertForbidden();
    }

    public function test_message_needs_emailed_followers(): void
    {
        Notification::fake();
        $canal = Canal::factory()->active()->create();
        $owner = $this->owner($canal);

        $this->actingAs($owner)->postJson("/api/dashboard/canals/{$canal->id}/followers/message",
            ['subject' => 'Ahoj', 'body' => 'Text'])->assertStatus(422);
    }

    public function test_follower_sees_the_canal_after_login_and_unfollow_is_permanent(): void
    {
        Notification::fake();
        $canal = Canal::factory()->active()->create();
        $owner = $this->owner($canal);
        $member = User::factory()->create();

        $this->import($canal, $owner, [$member->email])->assertOk();

        $path = $this->actingAs($member)->getJson('/api/me/home')->assertOk()->json('path');
        $this->assertStringContainsString('/organizatori/', $path);
        $this->getJson("/api/me/canals/{$canal->id}/follow")->assertJsonPath('following', true);

        $this->deleteJson("/api/me/canals/{$canal->id}/follow")->assertOk();
        $this->getJson('/api/me/home')->assertJsonPath('path', null);

        $this->import($canal, $owner, [$member->email])->assertOk()->assertJsonPath('data.0.registered', false);
        $this->assertFalse($this->follows($canal, mb_strtolower($member->email)));
    }

    public function test_ai_never_sees_addresses_or_phones(): void
    {
        $canal = Canal::factory()->active()->create();
        $this->mock(ChatGPT::class)->shouldReceive('extractContactNames')->once()
            ->withArgs(fn (string $text) => ! str_contains($text, '@') && ! str_contains($text, '0905') && str_contains($text, '<E1>'))
            ->andReturn([['id' => 1, 'name' => 'Ján Novák'], ['id' => 9, 'name' => 'Vymyslený']]);

        $this->actingAs($this->owner($canal))
            ->postJson("/api/dashboard/canals/{$canal->id}/contacts/parse", ['text' => "novák ján 0905 123 456 JAN@example.com\neva@example.com"])
            ->assertOk()
            ->assertExactJson(['data' => [
                ['email' => 'jan@example.com', 'name' => 'Ján Novák'],
                ['email' => 'eva@example.com', 'name' => null],
            ]]);
    }

    public function test_admin_can_erase_an_address_and_stop_a_canal(): void
    {
        Notification::fake();
        Role::findOrCreate('super-admin', 'web');
        $admin = User::factory()->create();
        $admin->assignRole('super-admin');
        $canal = Canal::factory()->active()->create();
        $owner = $this->owner($canal);
        $member = User::factory()->create(['email' => 'clen@example.com']);
        $this->import($canal, $owner, [$member->email])->assertOk();

        $this->actingAs($owner)->getJson('/api/admin/contacts')->assertForbidden();
        $this->actingAs($admin)->getJson('/api/admin/contacts')->assertJsonPath('data.0.registered', 1);
        $this->postJson('/api/admin/contacts/forget', ['email' => $member->email])
            ->assertOk()->assertJsonPath('data.suppressed', true)->assertJsonCount(0, 'data.canals');
        $this->assertFalse($this->follows($canal, 'clen@example.com'));
        $this->import($canal, $owner, [$member->email])->assertOk()->assertJsonCount(0, 'data');

        $this->actingAs($admin)->putJson("/api/admin/contacts/{$canal->id}", ['blocked' => true])->assertOk();
        $this->import($canal, $owner, ['x@example.com'])->assertForbidden();
    }

    public function test_unregistered_contacts_are_pruned_after_a_year(): void
    {
        Notification::fake();
        $canal = Canal::factory()->active()->create();
        $owner = $this->owner($canal);
        User::factory()->create(['email' => 'clen@example.com']);
        $this->import($canal, $owner, ['clen@example.com', 'nikto@example.com', 'obnoveny@example.com'])->assertOk();

        $this->travel(11)->months();
        $this->import($canal, $owner, ['obnoveny@example.com'])->assertOk();
        $this->artisan('app:canal-contacts-prune')->assertSuccessful();
        $this->assertSame(3, DB::table('canal_contacts')->count());

        $this->travel(2)->months();
        $this->artisan('app:canal-contacts-prune')->assertSuccessful();
        $this->assertSame(
            [Subscription::hashEmail('clen@example.com'), Subscription::hashEmail('obnoveny@example.com')],
            DB::table('canal_contacts')->orderBy('id')->pluck('email_hash')->all(),
        );
    }

    public function test_only_the_team_manager_imports_and_consent_is_required(): void
    {
        $canal = Canal::factory()->active()->create();

        $this->import($canal, User::factory()->create(), ['a@example.com'])->assertForbidden();

        $this->actingAs($this->owner($canal))
            ->postJson("/api/dashboard/canals/{$canal->id}/contacts", ['contacts' => [['email' => 'a@example.com']]])
            ->assertJsonValidationErrorFor('consent');
    }
}
