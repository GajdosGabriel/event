<?php

namespace App\Http\Controllers\Me;

use App\Enums\ModelStatus;
use App\Http\Controllers\Controller;
use App\Models\Canal;
use App\Models\Event;
use App\Models\Subscription;
use App\Support\PublicUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Odbery „daj mi vedieť", ktoré účet vytvoril.
 *
 * Odber vzniká **bez účtu** — jediné, čo o odberateľovi vieme, je adresa
 * ([Subscription]). Preto sa tu páruje cez e-mail, nie cez `user_id`: kto si
 * odbery vypýtal ešte pred registráciou, ich tu nájde tiež.
 *
 * Odhlásiť sa dá aj naďalej odkazom z pätičky e-mailu (`/odhlasenie/{token}`) —
 * ten funguje bez prihlásenia a je jediná cesta pre toho, kto účet nemá. Táto
 * routa je pohodlie navyše, nie jeho náhrada, a odhlásenie robí tou istou
 * metódou modelu (adresa sa zahodí, riadok zostane).
 */
class SubscriptionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $subscriptions = $this->ownQuery($request)
            ->with('subscribable')
            ->latest('id')
            ->get();

        $newEvents = $this->newEventCounts($subscriptions);

        $subscriptions = $subscriptions
            ->map(fn (Subscription $subscription) => $this->present($subscription, $newEvents))
            ->values();

        return response()->json(['data' => $subscriptions]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $subscription = $this->ownQuery($request)->whereKey($id)->firstOrFail();

        $subscription->unsubscribe();

        return response()->json(['status' => 'ok']);
    }

    /**
     * Živé odbery patriace adrese účtu. Odhlásený riadok má `email` NULL, takže
     * `active()` ho vynechá a `destroy()` sa naň nedostane ani opakovaným
     * volaním — druhý klik skončí na 404, nie na chybe.
     */
    private function ownQuery(Request $request): Builder
    {
        $email = mb_strtolower(trim((string) $request->user()->email));

        if ($email === '') {
            return Subscription::query()->whereRaw('1 = 0');
        }

        return Subscription::query()
            ->active()
            ->where('email', $email);
    }

    /**
     * Koľko príspevkov (podujatí a oznamov) pribudlo v sledovaných kanáloch od
     * poslednej návštevy kanála, kým ju účet nemá, od začiatku sledovania.
     * Skončené sa nerátajú — upozorňovať na to, čo už bolo, nemá zmysel.
     *
     * @param  Collection<int, Subscription>  $subscriptions
     * @return Collection<int, int> id kanála => počet
     */
    private function newEventCounts(Collection $subscriptions): Collection
    {
        $canals = $subscriptions->where('subscribable_type', Canal::class);

        if ($canals->isEmpty()) {
            return collect();
        }

        return Event::query()
            ->where('status', ModelStatus::Published->value)
            ->where(function (Builder $query) {
                $query->where('end_at', '>=', now())
                    ->orWhere(fn (Builder $q) => $q->whereNull('end_at')
                        ->where(fn (Builder $start) => $start->whereNull('start_at')->orWhere('start_at', '>=', today())));
            })
            ->where(function (Builder $query) use ($canals) {
                foreach ($canals as $subscription) {
                    $query->orWhere(fn (Builder $q) => $q
                        ->where('canal_id', $subscription->subscribable_id)
                        ->where('published_at', '>', $subscription->seen_at ?? $subscription->created_at));
                }
            })
            ->selectRaw('canal_id, count(*) as total')
            ->groupBy('canal_id')
            ->pluck('total', 'canal_id');
    }

    /**
     * Odber sám o sebe je len adresa a token — pre výpis treba vedieť, čoho sa
     * týka. Cieľ je morph (podujatie, kanál alebo osoba), takže tvar zjednocujeme
     * tu a nie v resource triede pre každý typ zvlášť.
     *
     * @param  Collection<int, int>  $newEvents
     * @return array<string, mixed>
     */
    private function present(Subscription $subscription, Collection $newEvents): array
    {
        $target = $subscription->subscribable;
        $alias = array_search($subscription->subscribable_type, Subscription::TARGETS, true) ?: null;

        return [
            'id' => $subscription->id,
            'type' => $alias,
            'created_at' => $subscription->created_at,
            'seen_at' => $subscription->seen_at,
            'new_events' => $alias === 'canal' ? (int) $newEvents->get($subscription->subscribable_id, 0) : 0,
            'target' => $target === null ? null : [
                'id' => $target->getKey(),
                'name' => $target->name ?? null,
                'start_at' => $target->start_at ?? null,
                'url' => match ($alias) {
                    'event' => PublicUrl::event($target),
                    'canal' => PublicUrl::canal($target),
                    'person' => PublicUrl::person($target),
                    default => null,
                },
            ],
        ];
    }
}
