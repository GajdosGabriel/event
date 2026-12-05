<?php

namespace App\Http\Controllers\Public;

use App\Enums\ModelStatus;
use App\Http\Controllers\Controller;
use App\Models\Canal;
use App\Models\Event;
use App\Models\Person;
use App\Services\Persons\EventPersons;
use App\Services\Persons\NameInflector;
use App\Support\EventTimeframe;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Verejný katalóg osôb, ktoré na podujatiach pôsobia. */
class PersonController extends Controller
{
    private const PAST_LIMIT = 30;

    private const CANAL_LIMIT = 60;

    public function __construct(
        private readonly EventPersons $persons,
        private readonly NameInflector $inflector,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:60'],
        ]);

        $page = Person::query()
            ->listed()
            ->search($validated['q'] ?? null)
            ->withCount([
                'publicEvents as events_count',
                'publicEvents as upcoming_count' => fn (Builder $q) => EventTimeframe::upcoming($q, 'events'),
            ])
            ->orderByDesc('upcoming_count')
            ->orderByDesc('events_count')
            ->orderBy('last_name')
            ->paginate((int) ($validated['per_page'] ?? 24))
            ->through(fn (Person $person) => $this->persons->summary($person) + [
                'events_count' => (int) $person->events_count,
                'upcoming_count' => (int) $person->upcoming_count,
            ]);

        return response()->json($page);
    }

    public function show(string $slug): JsonResponse
    {
        $person = Person::query()->visible()->where('slug', $slug)->firstOrFail();

        $events = fn () => $person->publicEvents()->with(['files', 'canal', 'venue.municipality']);

        // Cez vzťah, nie cez getQuery(): potrebujeme aj údaje väzby (rolu).
        $upcomingList = tap($events(), fn ($relation) => EventTimeframe::upcoming($relation->getQuery(), 'events'))
            ->orderBy('events.start_at')->limit(100)->get();
        $pastList = tap($events(), fn ($relation) => EventTimeframe::past($relation->getQuery(), 'events'))
            ->orderByDesc('events.start_at')->limit(self::PAST_LIMIT)->get();

        $canals = DB::table('event_person')
            ->join('events', 'events.id', '=', 'event_person.event_id')
            ->join('canals', 'canals.id', '=', 'events.canal_id')
            ->where('event_person.person_id', $person->id)
            ->whereNull('event_person.removed_at')
            ->where('event_person.confidence', '>=', (int) config('persons.public_confidence'))
            ->whereNull('events.deleted_at')
            ->whereNull('canals.deleted_at')
            ->whereIn('events.status', ModelStatus::publiclyReadableValues())
            ->where('canals.status', ModelStatus::Published->value)
            ->groupBy('canals.id', 'canals.name', 'canals.slug')
            ->orderByRaw('COUNT(*) DESC')
            ->limit(8)
            ->get(['canals.id', 'canals.name', 'canals.slug', DB::raw('COUNT(*) as events_count')]);

        $own = $person->canal_id
            ? Canal::query()->whereKey($person->canal_id)->where('status', ModelStatus::Published->value)->first(['id', 'name', 'slug'])
            : null;

        return response()->json(['data' => $this->persons->summary($person) + [
            // Siedmy pád pre nadpisy („podujatia s …"); null, keď sa nedá určiť.
            'name_instrumental' => $this->inflector->instrumental($person->first_name, $person->last_name),
            'bio' => $person->bio,
            'verified' => $person->verified_at !== null,
            // Neoverená osoba s jediným podujatím sa neindexuje.
            'indexable' => Person::query()->listed()->whereKey($person->id)->exists(),
            'canal' => $own ? ['id' => $own->id, 'name' => $own->name, 'slug' => $own->slug] : null,
            'canals' => $canals,
            'upcoming' => $upcomingList->map(fn (Event $event) => $this->event($event))->all(),
            'past' => $pastList->map(fn (Event $event) => $this->event($event))->all(),
        ]]);
    }

    /**
     * Koho organizátor uvádza pri svojich podujatiach. Na rozdiel od katalógu
     * sem patrí aj neoverená osoba s jedinou zmienkou — je to tá istá
     * informácia, akú ukazuje detail toho podujatia.
     */
    public function forCanal(int $id): JsonResponse
    {
        $canal = Canal::query()->where('status', ModelStatus::Published->value)->findOrFail($id);
        $here = fn (Builder $q) => $q->where('events.canal_id', $canal->id);

        $persons = Person::query()
            ->visible()
            ->whereHas('publicEvents', $here)
            ->withCount([
                'publicEvents as events_count' => $here,
                'publicEvents as upcoming_count' => fn (Builder $q) => EventTimeframe::upcoming($here($q), 'events'),
            ])
            ->orderByDesc('upcoming_count')
            ->orderByDesc('events_count')
            ->orderBy('last_name')
            ->limit(self::CANAL_LIMIT)
            ->get()
            ->map(fn (Person $person) => $this->persons->summary($person) + [
                'events_count' => (int) $person->events_count,
                'upcoming_count' => (int) $person->upcoming_count,
            ]);

        return response()->json(['data' => $persons]);
    }

    private function event(Event $event): array
    {
        return [
            'id' => $event->id,
            'name' => $event->name,
            'slug' => $event->slug,
            'start_at' => $event->start_at,
            'end_at' => $event->end_at,
            'image' => $event->thumb_image,
            'canal_name' => $event->getRelation('canal')?->name,
            'municipality' => $event->getRelation('venue')?->municipality?->shortname,
            'role' => $event->pivot->role,
        ];
    }
}
