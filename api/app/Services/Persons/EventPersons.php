<?php

namespace App\Services\Persons;

use App\Enums\PersonRole;
use App\Models\Event;
use App\Models\Person;
use Illuminate\Support\Str;

/** Osoby jedného podujatia v tvare pre odpovede API. */
class EventPersons
{
    /** Dlhší popis je veta z článku, nie pomenovanie roly. */
    private const PUBLIC_LABEL = 70;

    public function __construct(private readonly PersonMentions $mentions = new PersonMentions) {}

    /** @return list<array<string, mixed>> */
    public function forPublic(Event $event): array
    {
        $all = $event->persons()->with('aliases')->get();
        $mentions = $this->mentions->find($event->body, $all);

        return $all
            ->filter(fn (Person $person) => $person->ignored_at === null
                && PersonRole::from($person->pivot->role)->isPublic()
                && (int) $person->pivot->confidence >= (int) config('persons.public_confidence'))
            ->sortBy(fn (Person $person) => [PersonRole::from($person->pivot->role)->priority(), $person->last_name])
            ->map(fn (Person $person) => $this->summary($person) + [
                'role' => $person->pivot->role,
                'role_label' => mb_strlen((string) $person->pivot->role_label) <= self::PUBLIC_LABEL ? $person->pivot->role_label : null,
                'mentions' => $mentions[$person->id] ?? [],
            ])
            ->values()->all();
    }

    /**
     * Všetky priradené, aj neisté a organizátori — pre správu podujatia.
     *
     * @return list<array<string, mixed>>
     */
    public function forManagement(Event $event): array
    {
        $threshold = (int) config('persons.public_confidence');

        return $event->persons()
            ->get()
            ->sortBy(fn (Person $person) => [PersonRole::from($person->pivot->role)->priority(), $person->last_name])
            ->map(fn (Person $person) => $this->summary($person) + [
                'role' => $person->pivot->role,
                'role_label' => $person->pivot->role_label,
                'source' => $person->pivot->source,
                'confidence' => (int) $person->pivot->confidence,
                'public' => $person->ignored_at === null
                    && PersonRole::from($person->pivot->role)->isPublic()
                    && (int) $person->pivot->confidence >= $threshold,
                'ignored' => $person->ignored_at !== null,
            ])
            ->values()->all();
    }

    /** @return array{id: int, slug: string, name: string, prefix: ?string, suffix: ?string, display_name: string} */
    public function summary(Person $person): array
    {
        return [
            'id' => $person->id,
            'slug' => $person->slug,
            'name' => $person->name,
            'prefix' => $person->prefix,
            'suffix' => $person->suffix,
            'display_name' => trim(($person->prefix ? Str::finish($person->prefix, ' ') : '').$person->name.($person->suffix ? ' '.$person->suffix : '')),
        ];
    }
}
