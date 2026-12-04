<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Person;
use App\Models\PersonAlias;
use App\Services\Persons\EventPersons;
use App\Services\Persons\PersonAiExtractor;
use App\Services\Persons\PersonAssigner;
use App\Services\Persons\PersonDuplicates;
use App\Services\Persons\PersonMerger;
use App\Services\Persons\PersonName;
use App\Services\SystemLog\Recorder;
use App\Support\AppSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Správa osôb pôsobiacich na podujatiach. Skupina `admin.` je len pre super-admina. */
class PersonController extends Controller
{
    private const FILTERS = ['all', 'unverified', 'verified', 'ai', 'ignored'];

    public function __construct(private readonly EventPersons $persons) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'filter' => ['nullable', Rule::in(self::FILTERS)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $filter = $data['filter'] ?? 'all';

        $page = Person::query()
            ->search($data['q'] ?? null)
            ->when($filter === 'ignored', fn (Builder $q) => $q->whereNotNull('ignored_at'), fn (Builder $q) => $q->whereNull('ignored_at'))
            ->when($filter === 'unverified', fn (Builder $q) => $q->whereNull('verified_at'))
            ->when($filter === 'verified', fn (Builder $q) => $q->whereNotNull('verified_at'))
            ->when($filter === 'ai', fn (Builder $q) => $q->whereNull('verified_at')
                ->whereHas('events', fn (Builder $e) => $e->where('event_person.source', 'ai')))
            ->withCount('events')
            ->orderByDesc('events_count')
            ->orderBy('last_name')
            ->paginate((int) ($data['per_page'] ?? 50))
            ->through(fn (Person $person) => $this->row($person));

        return response()->json($page);
    }

    public function show(Person $person): JsonResponse
    {
        return $this->detail($person);
    }

    public function store(Request $request, PersonAssigner $assigner): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:150']]);
        $person = $assigner->findOrCreate($data['name']);
        if (! $person->wasRecentlyCreated) {
            throw ValidationException::withMessages(['name' => __('persons.exists')]);
        }
        $person->update(['verified_at' => now()]);

        return $this->detail($person)->setStatusCode(201);
    }

    public function update(Request $request, Person $person): JsonResponse
    {
        $data = $request->validate([
            'first_name' => ['sometimes', 'required', 'string', 'max:80'],
            'last_name' => ['sometimes', 'required', 'string', 'max:100'],
            'prefix' => ['sometimes', 'nullable', 'string', 'max:80'],
            'suffix' => ['sometimes', 'nullable', 'string', 'max:80'],
            'bio' => ['sometimes', 'nullable', 'string', 'max:600'],
            'canal_id' => ['sometimes', 'nullable', 'integer', Rule::exists('canals', 'id')],
            'aliases' => ['sometimes', 'array', 'max:20'],
            'aliases.*' => ['string', 'max:180'],
            'verified' => ['sometimes', 'boolean'],
            'ignored' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($person, $data) {
            $old = $person->name;
            $person->fill(collect($data)->except(['aliases', 'verified', 'ignored'])->all());
            if (array_key_exists('verified', $data)) {
                $person->verified_at = $data['verified'] ? ($person->verified_at ?? now()) : null;
            }
            if (array_key_exists('ignored', $data)) {
                $person->ignored_at = $data['ignored'] ? ($person->ignored_at ?? now()) : null;
            }
            $person->save();

            if (array_key_exists('aliases', $data)) {
                $names = collect($data['aliases'])->map(fn ($name) => trim($name))->filter()
                    ->reject(fn ($name) => PersonName::normalize($name) === $person->normalized_name)
                    ->unique(fn ($name) => PersonName::normalize($name));
                $person->aliases()->delete();
                $names->each(fn ($name) => PersonAlias::create(['person_id' => $person->id, 'name' => $name]));
            } elseif ($old !== $person->name && PersonName::normalize($old) !== $person->normalized_name) {
                // Pôvodný zápis ostáva, aby ho rozpoznávanie nezaložilo znova.
                PersonAlias::firstOrCreate(['person_id' => $person->id, 'normalized_name' => PersonName::normalize($old)], ['name' => $old]);
            }
        });

        return $this->detail($person->refresh());
    }

    public function destroy(Person $person): JsonResponse
    {
        $person->delete();

        return response()->json(null, 204);
    }

    public function merge(Request $request, Person $person, PersonMerger $merger): JsonResponse
    {
        $data = $request->validate(['target_id' => ['required', 'integer', Rule::exists('persons', 'id')]]);
        if ((int) $data['target_id'] === $person->id) {
            throw ValidationException::withMessages(['target_id' => __('persons.merge_self')]);
        }
        $target = Person::findOrFail($data['target_id']);
        $name = $person->name;
        $merger->merge($person, $target);

        Recorder::info('admin', 'persons_merged', "Zlúčená osoba {$name} do {$target->name}",
            status: 'ok', userId: $request->user()?->id, context: ['target_id' => $target->id], ip: $request->ip());

        return $this->detail($target->refresh());
    }

    public function duplicates(PersonDuplicates $duplicates): JsonResponse
    {
        $pairs = $duplicates->find();
        $persons = Person::query()->whereKey(collect($pairs)->flatMap(fn ($p) => [$p['a'], $p['b']])->unique()->all())
            ->withCount('events')->get()->keyBy('id');

        return response()->json(['data' => array_map(fn ($pair) => [
            'reason' => $pair['reason'],
            'persons' => [$this->row($persons[$pair['a']]), $this->row($persons[$pair['b']])],
        ], $pairs)]);
    }

    public function settings(PersonAiExtractor $ai): JsonResponse
    {
        return response()->json(['data' => $this->settingsPayload($ai)]);
    }

    public function updateSettings(Request $request, PersonAiExtractor $ai): JsonResponse
    {
        $data = $request->validate(['ai_enabled' => ['required', 'boolean']]);
        AppSettings::set(['persons.ai.enabled' => $data['ai_enabled']], $request->user()?->id);

        return response()->json(['data' => $this->settingsPayload($ai)]);
    }

    private function settingsPayload(PersonAiExtractor $ai): array
    {
        return [
            'ai_enabled' => (bool) AppSettings::get('persons.ai.enabled', true),
            'api_key' => (string) config('openai.api_key') !== '',
            'daily_limit' => (int) config('persons.ai.daily_limit'),
            'remaining_today' => $ai->remainingToday(),
            'pending_events' => DB::table('events')->whereNull('deleted_at')->whereNull('persons_checked_at')
                ->whereIn('status', ['published', 'archived', 'scheduled'])->count(),
        ];
    }

    private function row(Person $person): array
    {
        return $this->persons->summary($person) + [
            'verified' => $person->verified_at !== null,
            'ignored' => $person->ignored_at !== null,
            'events_count' => (int) ($person->events_count ?? 0),
        ];
    }

    private function detail(Person $person): JsonResponse
    {
        $person->loadCount('events')->load(['aliases', 'canal']);
        $events = $person->events()->with('canal')->orderByDesc('events.start_at')->limit(100)->get();

        return response()->json(['data' => $this->row($person) + [
            'first_name' => $person->first_name,
            'last_name' => $person->last_name,
            'bio' => $person->bio,
            'canal' => $person->canal ? ['id' => $person->canal->id, 'name' => $person->canal->name] : null,
            'aliases' => $person->aliases->pluck('name')->all(),
            'events' => $events->map(fn (Event $event) => [
                'id' => $event->id,
                'name' => $event->name,
                'start_at' => $event->start_at,
                'canal_name' => $event->getRelation('canal')?->name,
                'role' => $event->pivot->role,
                'role_label' => $event->pivot->role_label,
                'source' => $event->pivot->source,
                'confidence' => (int) $event->pivot->confidence,
            ])->all(),
        ]]);
    }
}
