<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Municipality;
use App\Models\Subscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Odber týždenného prehľadu podujatí pre mesto (`/akcie/mesto/:slug`).
 * Používa existujúcu polymorfnú tabuľku `subscriptions` (`subscribable_type = Municipality`).
 */
class MunicipalitySubscriptionController extends Controller
{
    public function store(Request $request, string $slug): JsonResponse
    {
        if (trim((string) $request->input('website', '')) !== '') {
            return response()->json(['status' => 'subscribed'], 201);
        }

        $municipality = Municipality::query()->where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'locale' => ['nullable', 'string', 'max:5'],
        ]);

        $email = mb_strtolower(trim($validated['email']));

        $subscription = Subscription::query()->firstOrNew([
            'subscribable_type' => Municipality::class,
            'subscribable_id' => $municipality->id,
            'email' => $email,
        ]);

        if (! $subscription->exists) {
            $subscription->forceFill([
                'token' => Subscription::freshToken(),
                'locale' => $validated['locale'] ?? config('app.default_locale', 'sk'),
                'confirmed_at' => now(),
            ])->save();
        }

        return response()->json(['status' => 'subscribed'], 201);
    }
}
