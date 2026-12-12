<?php

namespace App\Http\Controllers\Me;

use App\Enums\CanalIdentityMode;
use App\Enums\ModelStatus;
use App\Http\Controllers\Controller;
use App\Models\Canal;
use App\Models\Event;
use App\Models\Subscription;
use App\Services\Canals\CanalFollowing;
use App\Support\PublicUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Sledovanie kanálov prihláseným účtom — páruje sa cez e-mail ako ostatné odbery. */
class CanalFollowController extends Controller
{
    public function show(Request $request, Canal $canal): JsonResponse
    {
        return response()->json(['following' => $this->query($request)->where('subscribable_id', $canal->id)->exists()]);
    }

    /** Okamžitý odber kanála prihláseným účtom bez vypĺňania e-mailu. */
    public function store(Request $request, Canal $canal, CanalFollowing $following): JsonResponse
    {
        $status = $canal->status instanceof ModelStatus ? $canal->status->value : $canal->status;
        abort_unless(in_array($status, ModelStatus::publiclyReadableValues(), true), 404);

        $user = $request->user();
        $following->follow($canal, (string) $user->email, $user->locale ?? app()->getLocale());

        return response()->json(['following' => true]);
    }

    public function destroy(Request $request, Canal $canal): JsonResponse
    {
        $this->query($request)->where('subscribable_id', $canal->id)->get()->each->unsubscribe();

        return response()->json(['following' => false]);
    }

    /** Sledovateľ si otvoril kanál — doterajšie príspevky už nie sú nové. */
    public function seen(Request $request, Canal $canal): JsonResponse
    {
        $this->query($request)->where('subscribable_id', $canal->id)->update(['seen_at' => now()]);

        return response()->json(['status' => 'ok']);
    }

    /**
     * Kam po prihlásení, keď človek nikam konkrétne nemieril. `null` = nástenka.
     * Platí len pre toho, koho kanál nahral medzi kontakty (tiché sledovanie)
     * a sám nič neorganizuje — osobný kanál bez podujatí dostane každý účet.
     */
    public function home(Request $request): JsonResponse
    {
        $ids = $this->query($request)->where('silent', true)->pluck('subscribable_id')->unique();

        if ($ids->isEmpty() || $this->organizes($request)) {
            return response()->json(['path' => null]);
        }

        $canals = Canal::query()->whereKey($ids)->get();

        $path = match ($canals->count()) {
            0 => null,
            1 => parse_url(PublicUrl::canal($canals->first()), PHP_URL_PATH),
            default => '/dashboard/moje-listky',
        };

        return response()->json(['path' => $path]);
    }

    private function organizes(Request $request): bool
    {
        $canals = $request->user()->canals()->get();

        return $canals->contains(fn (Canal $canal) => $canal->identity_mode !== CanalIdentityMode::Personal)
            || Event::query()->whereIn('canal_id', $canals->modelKeys())->exists();
    }

    private function query(Request $request): Builder
    {
        return Subscription::query()
            ->active()
            ->where('subscribable_type', Canal::class)
            ->where('email', mb_strtolower(trim((string) $request->user()->email)));
    }
}
