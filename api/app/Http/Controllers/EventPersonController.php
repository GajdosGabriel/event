<?php

namespace App\Http\Controllers;

use App\Enums\PersonRole;
use App\Models\Event;
use App\Models\Person;
use App\Services\Persons\EventPersons;
use App\Services\Persons\PersonAssigner;
use App\Services\Persons\PersonDetector;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Osoby jedného podujatia — ten istý panel pre organizátora aj administrátora.
 * Organizátor len pre podujatia kanála, ktoré smie upravovať.
 */
class EventPersonController extends Controller
{
    public function __construct(
        private readonly EventPersons $persons,
        private readonly PersonAssigner $assigner,
    ) {}

    public function index(Request $request, Event $event): JsonResponse
    {
        $this->guard($request, $event);

        return $this->list($event);
    }

    /** Pridanie alebo potvrdenie (aj zmena roly) osoby podujatia. */
    public function store(Request $request, Event $event): JsonResponse
    {
        $this->guard($request, $event);
        $data = $request->validate([
            'person_id' => ['nullable', 'integer', Rule::exists('persons', 'id')],
            'name' => ['required_without:person_id', 'nullable', 'string', 'max:150'],
            'role' => ['required', Rule::enum(PersonRole::class)],
            'role_label' => ['nullable', 'string', 'max:70'],
        ]);

        $person = isset($data['person_id'])
            ? Person::findOrFail($data['person_id'])
            : $this->assigner->findOrCreate($data['name']);

        $this->assigner->assign($event, $person, PersonRole::from($data['role']), $data['role_label'] ?? null);

        return $this->list($event);
    }

    public function destroy(Request $request, Event $event, Person $person): JsonResponse
    {
        $this->guard($request, $event);
        $this->assigner->remove($event, $person);

        return $this->list($event);
    }

    /** Znova prejde texty podujatia pravidlami (bez plateného volania). */
    public function detect(Request $request, Event $event, PersonDetector $detector): JsonResponse
    {
        $this->guard($request, $event);
        $detector->detect($event, true);

        return $this->list($event);
    }

    /** Našepkávač pri pridávaní. */
    public function search(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']]);

        $persons = Person::query()->whereNull('ignored_at')->search($data['q'])
            ->orderByRaw('verified_at IS NULL')->orderBy('last_name')->limit(10)->get()
            ->map(fn (Person $person) => $this->persons->summary($person));

        return response()->json(['data' => $persons]);
    }

    private function guard(Request $request, Event $event): void
    {
        if ($request->routeIs('admin.*')) {
            return;
        }
        // Zámerne nie policy `update`: tá zakazuje archivované podujatia, ale
        // doplniť, kto na skončenej akcii pôsobil, dáva zmysel.
        abort_unless($request->user()->canInCanal((int) $event->canal_id, 'event.update'), 403);
    }

    private function list(Event $event): JsonResponse
    {
        return response()->json(['data' => $this->persons->forManagement($event)]);
    }
}
