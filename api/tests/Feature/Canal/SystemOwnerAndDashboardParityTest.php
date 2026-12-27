<?php

namespace Tests\Feature\Canal;

use App\Enums\CanalIdentityMode;
use App\Enums\CanalRole;
use App\Enums\ModelStatus;
use App\Enums\RegistrationSource;
use App\Models\Canal;
use App\Models\Event;
use App\Models\User;
use App\Services\Canals\CanalMembership;
use App\Services\Imports\ImportedCanalManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SystemOwnerAndDashboardParityTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function system_owner_is_a_dedicated_non_admin_account_that_cannot_be_impersonated(): void
    {
        $admin = User::factory()->create(['last_login_at' => now(), 'last_activity' => now()]);
        $admin->assignRole('super-admin');

        $systemOwner = app(ImportedCanalManager::class)->systemOwner();

        $this->assertTrue($systemOwner->isSystemAccount());
        $this->assertFalse($systemOwner->hasRole('super-admin'));
        $this->assertSame('Tixio systém', $systemOwner->displayName());
        $this->assertFalse($systemOwner->canSendMessages());
        $this->assertFalse($systemOwner->canReceiveMessages());

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/users/{$systemOwner->id}/impersonate")
            ->assertForbidden();
    }

    #[Test]
    public function migration_moves_unmanaged_imported_canals_off_super_admin_and_keeps_own_canals(): void
    {
        $admin = User::factory()->create(['last_login_at' => now(), 'last_activity' => now()]);
        $admin->assignRole('super-admin');

        $ownCanal = Canal::factory()->create([
            'name' => 'Osobný kanál',
            'registration_source' => RegistrationSource::SELF->value,
            'identity_mode' => CanalIdentityMode::Personal->value,
            'status' => ModelStatus::Published->value,
            'published_at' => now(),
        ]);
        app(CanalMembership::class)->attach($ownCanal, $admin, CanalRole::Owner);
        $admin->forceFill(['canal_id' => $ownCanal->id])->save();

        $importedCanal = Canal::factory()->create([
            'name' => 'Importovaná farnosť',
            'registration_source' => RegistrationSource::IMPORT->value,
            'identity_mode' => CanalIdentityMode::Organization->value,
            'status' => ModelStatus::Published->value,
            'published_at' => now(),
        ]);
        app(CanalMembership::class)->attach($importedCanal, $admin, CanalRole::Owner);

        $importedEvent = Event::factory()->create([
            'canal_id' => $importedCanal->id,
            'user_id' => $admin->id,
        ]);

        $migration = require database_path('migrations/2027_01_29_100000_move_unmanaged_imported_canals_to_system_owner.php');
        $migration->up();

        $systemOwner = app(ImportedCanalManager::class)->systemOwner();

        $adminCanalIds = $admin->fresh()->canals()->pluck('canals.id')->all();
        $this->assertContains($ownCanal->id, $adminCanalIds);
        $this->assertNotContains($importedCanal->id, $adminCanalIds);
        $this->assertTrue($systemOwner->canals()->where('canals.id', $importedCanal->id)->exists());
        $this->assertSame($systemOwner->id, (int) $importedEvent->fresh()->user_id);
    }

    #[Test]
    public function super_admin_in_dashboard_sees_only_own_canals_and_no_admin_only_resource_fields(): void
    {
        $admin = User::factory()->create(['last_login_at' => now(), 'last_activity' => now()]);
        $admin->assignRole('super-admin');

        $ownCanal = Canal::factory()->create([
            'name' => 'Môj vlastný kanál',
            'registration_source' => RegistrationSource::SELF->value,
            'identity_mode' => CanalIdentityMode::Personal->value,
            'status' => ModelStatus::Published->value,
            'published_at' => now(),
        ]);
        app(CanalMembership::class)->attach($ownCanal, $admin, CanalRole::Owner);
        $admin->forceFill(['canal_id' => $ownCanal->id])->save();

        $importedCanal = app(ImportedCanalManager::class)->resolveOrCreate(
            'Cudzia importovaná farnosť',
            'Cudzia importovaná farnosť',
            'https://www.vyveska.sk',
        );

        // V dashboarde vidí len vlastný kanál a bez admin-only polí (`origin`, `event_offer_disabled`).
        $dashboardIndex = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/dashboard/canals')
            ->assertOk();

        $dashboardIds = collect($dashboardIndex->json('data'))->pluck('id')->all();
        $this->assertContains($ownCanal->id, $dashboardIds);
        $this->assertNotContains($importedCanal->id, $dashboardIds);

        $dashboardShow = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/dashboard/canals/{$ownCanal->id}")
            ->assertOk();
        $dashboardPayload = $dashboardShow->json('data') ?? $dashboardShow->json();
        $this->assertArrayNotHasKey('origin', $dashboardPayload);
        $this->assertArrayNotHasKey('event_offer_disabled', $dashboardPayload);

        // V /admin vidí oba kanály aj admin-only polia.
        $adminShow = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/admin/canals/{$importedCanal->id}")
            ->assertOk();
        $adminPayload = $adminShow->json('data') ?? $adminShow->json();
        $this->assertArrayHasKey('origin', $adminPayload);
        $this->assertArrayHasKey('event_offer_disabled', $adminPayload);
    }
}
