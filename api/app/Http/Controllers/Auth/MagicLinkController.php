<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Notifications\MagicLinkNotice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Prihlásenie jednorazovým odkazom do e-mailu (Magic Link, bez hesla).
 * Token je jednorazový (Cache::pull), uložený ako SHA-256 hash s platnosťou 15 minút.
 */
class MagicLinkController extends Controller
{
    private const TTL_MINUTES = 15;

    public function send(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:190'],
        ]);

        $email = mb_strtolower(trim($validated['email']));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        // Rovnaká odpoveď pre existujúci aj neexistujúci účet (neprezrádzame registráciu).
        if ($user instanceof User && ! $user->is_blocked) {
            $token = Str::random(64);
            Cache::put(
                $this->cacheKey($token),
                ['user_id' => $user->id],
                now()->addMinutes(self::TTL_MINUTES),
            );

            $url = rtrim((string) config('app.frontend_url'), '/').'/prihlasenie-odkazom/'.$token;
            Notification::route('mail', $user->email)->notify(new MagicLinkNotice($url));
        }

        return response()->json(['status' => 'sent']);
    }

    public function consume(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'min:32', 'max:128'],
        ]);

        $payload = Cache::pull($this->cacheKey($validated['token']));

        if (! is_array($payload) || ! isset($payload['user_id'])) {
            return response()->json(['message' => 'Odkaz na prihlásenie vypršal alebo už bol použitý.'], 422);
        }

        $user = User::query()->find($payload['user_id']);

        if (! $user instanceof User || $user->is_blocked) {
            return response()->json(['message' => 'Účet nie je dostupný.'], 403);
        }

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        Auth::login($user, remember: true);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return response()->json([
            'user' => new UserResource($user),
        ]);
    }

    private function cacheKey(string $token): string
    {
        return 'magic_link:'.hash('sha256', $token);
    }
}
