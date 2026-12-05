<?php

namespace App\Http\Controllers\Public;

use App\Enums\ModelStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventInterest;
use App\Support\EventTimeframe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * „Prídem" pri ozname — meno stačí, bez účtu, vstupenky aj e-mailov. Organizátor
 * vidí ľudí v zozname prihlásených akcie (event_interests).
 */
class EventAttendanceController extends Controller
{
    public function store(Request $request, int|string $event): JsonResponse
    {
        $model = Event::query()
            ->notices()
            ->where('status', ModelStatus::Published->value)
            ->findOrFail($event);

        if (! data_get($model->meta, 'notice.signup') || EventTimeframe::hasEnded($model)) {
            abort(422, __('tickets.errors.registration_disabled'));
        }

        $user = $request->user('sanctum');

        $data = $request->validate([
            'name' => [$user ? 'nullable' : 'required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:190'],
            // Pole, ktoré človek nevidí — vyplní ho len robot.
            'website' => ['prohibited'],
        ]);

        $email = $user?->email ?? (isset($data['email']) ? mb_strtolower($data['email']) : null);
        $name = trim((string) ($data['name'] ?? '')) ?: $user?->displayName();

        // Dvakrát odoslaný formulár nezdvojí riadok. Cudzí zápis sa neprepisuje:
        // adresu mohol zadať ktokoľvek.
        EventInterest::query()->firstOrCreate(
            $email !== null
                ? ['event_id' => $model->id, 'email' => $email]
                : ['event_id' => $model->id, 'email' => null, 'name' => $name],
            ['name' => $name, 'user_id' => $user?->id],
        );

        return response()->json(['status' => 'attending'], 201);
    }
}
