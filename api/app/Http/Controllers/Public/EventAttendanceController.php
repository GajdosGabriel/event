<?php

namespace App\Http\Controllers\Public;

use App\Enums\ModelStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventInterest;
use App\Services\Notices\NoticeRsvp;
use App\Support\EventTimeframe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * „Prídem" a „Mám záujem" pri ozname — meno stačí, bez účtu a vstupenky.
 * Organizátor vidí ľudí v zozname prihlásených akcie (event_interests) a nové
 * mu prídu v dennom súhrne (app:notice-attendance-digest).
 */
class EventAttendanceController extends Controller
{
    public function store(Request $request, int|string $event): JsonResponse
    {
        $model = $this->notice($event);

        $requireAttendance = (bool) data_get($model->meta, 'notice.require_attendance', false);

        if ((NoticeRsvp::of($model) === NoticeRsvp::NONE && ! $requireAttendance) || EventTimeframe::hasEnded($model)) {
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
        $interest = EventInterest::query()->firstOrCreate(
            $email !== null
                ? ['event_id' => $model->id, 'email' => $email]
                : ['event_id' => $model->id, 'email' => null, 'name' => $name],
            ['name' => $name, 'user_id' => $user?->id, 'cancel_token' => Str::random(40)],
        );

        // Odhlásiť smie len ten, kto zápis práve vytvoril, alebo jeho účet —
        // zhoda mena či cudzej adresy na to nestačí.
        $own = $interest->wasRecentlyCreated || ($user !== null && (int) $interest->user_id === (int) $user->id);

        return response()->json([
            'status' => 'attending',
            'id' => $own ? $interest->id : null,
            'token' => $own ? $interest->cancel_token : null,
            'stream_url' => data_get($model->meta, 'notice.stream_url') ?: ($model->website ?: null),
        ], 201);
    }

    public function destroy(Request $request, int|string $event, int|string $interest): Response
    {
        $model = $this->notice($event);
        $row = EventInterest::query()->where('event_id', $model->id)->findOrFail($interest);

        $token = (string) $request->input('token');
        $user = $request->user('sanctum');

        abort_unless(
            ($token !== '' && $row->cancel_token !== null && hash_equals($row->cancel_token, $token))
                || ($user !== null && (int) $row->user_id === (int) $user->id),
            403,
        );

        $row->delete();

        return response()->noContent();
    }

    private function notice(int|string $id): Event
    {
        return Event::query()
            ->notices()
            ->where('status', ModelStatus::Published->value)
            ->findOrFail($id);
    }
}
