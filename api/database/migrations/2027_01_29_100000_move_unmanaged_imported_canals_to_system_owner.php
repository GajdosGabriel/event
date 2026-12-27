<?php

use App\Enums\CanalRole;
use App\Enums\ModelStatus;
use App\Enums\RegistrationSource;
use App\Models\Canal;
use App\Models\User;
use App\Services\Imports\ImportedCanalManager;
use App\Services\SystemLog\Recorder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Presun technického vlastníctva neprevzatých importovaných a systémových
 * kanálov z účtov super-adminov na vyhradený systémový účet (`system@tixio.eu`).
 *
 * Osobné a vlastné kanály administrátorov (`self` / `admin` alebo prevzaté)
 * ostávajú nedotknuté. V `/admin` majú super-admini naďalej plný prístup k
 * celej platforme; v `/dashboard` vidia už len vlastné kanály.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('canals') || ! Schema::hasTable('canal_user') || ! Schema::hasTable('users')) {
            return;
        }

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE users MODIFY registered_via ENUM('local','google','facebook','ticket','message','system') NOT NULL DEFAULT 'local'");
        }

        $systemOwner = app(ImportedCanalManager::class)->systemOwner();

        $superAdminIds = [];
        if (Schema::hasTable('roles') && Schema::hasTable('model_has_roles')) {
            $superAdminIds = User::withTrashed()
                ->whereHas('roles', fn ($q) => $q->where('name', 'super-admin'))
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->reject(fn (int $id) => $id === (int) $systemOwner->id)
                ->values()
                ->all();
        }

        $unmanagedCanalIds = Canal::withTrashed()
            ->whereIn('registration_source', [
                RegistrationSource::IMPORT->value,
                RegistrationSource::SYSTEM->value,
            ])
            ->whereNull('claimed_at')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($unmanagedCanalIds === []) {
            return;
        }

        $now = now();
        $attachedCount = 0;
        $detachedCount = 0;
        $eventsMoved = 0;

        DB::transaction(function () use (
            $systemOwner,
            $superAdminIds,
            $unmanagedCanalIds,
            $now,
            &$attachedCount,
            &$detachedCount,
            &$eventsMoved
        ): void {
            // 1. Pridaj systémového vlastníka ku všetkým neprevzatým importom.
            foreach (array_chunk($unmanagedCanalIds, 500) as $chunk) {
                $existing = DB::table('canal_user')
                    ->where('user_id', $systemOwner->id)
                    ->whereIn('canal_id', $chunk)
                    ->pluck('canal_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                $existingSet = array_flip($existing);
                $toInsert = [];

                foreach ($chunk as $canalId) {
                    if (! isset($existingSet[$canalId])) {
                        $toInsert[] = [
                            'canal_id' => $canalId,
                            'user_id' => $systemOwner->id,
                            'is_owner' => true,
                            'role' => CanalRole::Owner->value,
                            'status' => ModelStatus::Published->value,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                if ($toInsert !== []) {
                    DB::table('canal_user')->insert($toInsert);
                    $attachedCount += count($toInsert);
                }

                if ($existing !== []) {
                    DB::table('canal_user')
                        ->where('user_id', $systemOwner->id)
                        ->whereIn('canal_id', $existing)
                        ->update([
                            'is_owner' => true,
                            'role' => CanalRole::Owner->value,
                            'status' => ModelStatus::Published->value,
                            'updated_at' => $now,
                        ]);
                }
            }

            // 2. Odober super-adminov z `canal_user` a `canal_notification_settings` na neprevzatých importoch.
            if ($superAdminIds !== []) {
                foreach (array_chunk($unmanagedCanalIds, 500) as $chunk) {
                    $detachedCount += DB::table('canal_user')
                        ->whereIn('user_id', $superAdminIds)
                        ->whereIn('canal_id', $chunk)
                        ->delete();

                    if (Schema::hasTable('canal_notification_settings')) {
                        DB::table('canal_notification_settings')
                            ->whereIn('user_id', $superAdminIds)
                            ->whereIn('canal_id', $chunk)
                            ->delete();
                    }

                    if (Schema::hasTable('events')) {
                        $eventsMoved += DB::table('events')
                            ->whereIn('canal_id', $chunk)
                            ->whereIn('user_id', $superAdminIds)
                            ->update(['user_id' => $systemOwner->id]);
                    }
                }

                // 3. Ak mal niektorý super-admin aktívny `users.canal_id` na presunutom importe, prepni na jeho osobný/vlastný kanál.
                $unmanagedSet = array_flip($unmanagedCanalIds);
                foreach (User::withTrashed()->whereIn('id', $superAdminIds)->get() as $admin) {
                    if ($admin->canal_id !== null && isset($unmanagedSet[(int) $admin->canal_id])) {
                        $fallback = $admin->personalCanal() ?? $admin->canals()->first();
                        $admin->forceFill(['canal_id' => $fallback?->id])->save();
                    }
                }
            }
        });

        if (Schema::hasTable('system_logs')) {
            Recorder::info(
                'canals',
                'system_owner_migrated',
                "Neprevzaté importy presunuté na systémový účet ({$systemOwner->email})",
                status: 'ok',
                subject: $systemOwner,
                context: [
                    'unmanaged_canals' => count($unmanagedCanalIds),
                    'attached' => $attachedCount,
                    'detached_super_admins' => $detachedCount,
                    'events_moved' => $eventsMoved,
                ],
            );
        }
    }

    public function down(): void {}
};
