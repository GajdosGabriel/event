<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubscriptionStoreRequest;
use App\Models\Person;
use App\Services\Persons\PersonFollowing;
use App\Support\SubmissionTicket;
use Illuminate\Http\JsonResponse;

/**
 * Tlačidlo „Daj mi vedieť" pri osobe — e-mail, keď pri nej pribudne nové podujatie.
 * Ochrana proti botom je tá istá ako pri sledovaní organizátora.
 */
class PersonSubscriptionController extends Controller
{
    public function __construct(protected PersonFollowing $following) {}

    public function ticket(int|string $person): JsonResponse
    {
        $this->publicPersonOrFail($person);

        return response()->json([
            'ticket' => SubmissionTicket::issue(SubscriptionStoreRequest::ticketScope(null, null, $person)),
        ]);
    }

    public function store(SubscriptionStoreRequest $request, int|string $person): JsonResponse
    {
        $model = $this->publicPersonOrFail($person);

        $this->following->follow($model, $request->subscriptionEmail(), $request->subscriptionLocale());

        // Rovnaká odpoveď pre nový aj existujúci odber — inak by endpoint
        // prezradil, kto čo sleduje.
        return response()->json(['status' => 'subscribed'], 201);
    }

    /** Skrytá osoba alebo osoba bez verejného podujatia nemá stránku, a teda ani sledovanie. */
    private function publicPersonOrFail(int|string $person): Person
    {
        abort_unless(ctype_digit((string) $person), 404);

        return Person::query()->visible()->findOrFail((int) $person);
    }
}
