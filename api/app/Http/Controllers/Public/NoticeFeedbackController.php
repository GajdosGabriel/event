<?php

namespace App\Http\Controllers\Public;

use App\Enums\ModelStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\NoticeFeedback;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Verejná spätná väzba po skončení oznamu / webinára.
 */
class NoticeFeedbackController extends Controller
{
    public function store(Request $request, int|string $event): JsonResponse
    {
        $model = Event::query()
            ->notices()
            ->where('status', ModelStatus::Published->value)
            ->findOrFail($event);

        if ($model->start_at === null || $model->start_at->isFuture()) {
            abort(422, 'Spätnú väzbu je možné odoslať až po začiatku programu.');
        }

        $user = $request->user('sanctum');

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'name' => ['nullable', 'string', 'max:100'],
            // Pasca na roboty — človek pole nevidí.
            'website' => ['prohibited'],
        ]);

        $authorName = trim((string) ($data['name'] ?? '')) ?: $user?->displayName();

        $feedback = NoticeFeedback::query()->create([
            'event_id' => $model->id,
            'user_id' => $user?->id,
            'rating' => (int) $data['rating'],
            'comment' => isset($data['comment']) && trim($data['comment']) !== '' ? trim($data['comment']) : null,
            'author_name' => $authorName ?: null,
        ]);

        return response()->json([
            'id' => $feedback->id,
            'rating' => $feedback->rating,
        ], 201);
    }
}
