<?php

namespace App\Models;

use App\Enums\ModelStatus;
use App\Enums\PersonRole;
use App\Services\Persons\PersonName;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Človek, ktorý na podujatiach pôsobí. Nie je to používateľ; vlastný kanál
 * mať môže, ale nemusí. Telefóny a e-maily sa zámerne neukladajú.
 */
class Person extends Model
{
    // Bez toho by Eloquent hľadal tabuľku `people`.
    protected $table = 'persons';

    protected $fillable = ['prefix', 'first_name', 'last_name', 'suffix', 'bio', 'canal_id', 'verified_at', 'ignored_at'];

    protected $casts = [
        'verified_at' => 'datetime',
        'ignored_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $person) {
            $person->name = trim($person->first_name.' '.$person->last_name);
            $person->normalized_name = PersonName::normalize($person->name);
            if (! $person->slug) {
                $person->slug = self::uniqueSlug($person->name);
            }
        });

        // Zaniknutú osobu niet čo sledovať — adresy sledovateľov sa zahodia.
        static::deleting(function (self $person) {
            Subscription::query()->active()
                ->where('subscribable_type', self::class)
                ->where('subscribable_id', $person->id)
                ->get()
                ->each->unsubscribe();
        });
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name), 180, '') ?: 'osoba';
        $slug = $base;
        for ($i = 2; self::query()->where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    /** @return BelongsToMany<Event, $this> */
    public function events(): BelongsToMany
    {
        return $this->belongsToMany(Event::class, 'event_person')
            ->withPivot(['role', 'role_label', 'source', 'confidence', 'removed_at'])
            ->wherePivotNull('removed_at')
            ->withTimestamps();
    }

    /** Podujatia, pri ktorých sa osoba smie verejne ukázať. */
    public function publicEvents(): BelongsToMany
    {
        return $this->events()
            ->wherePivotIn('role', PersonRole::publicValues())
            ->wherePivot('confidence', '>=', (int) config('persons.public_confidence'))
            ->whereIn('events.status', ModelStatus::publiclyReadableValues());
    }

    public function canal(): BelongsTo
    {
        return $this->belongsTo(Canal::class);
    }

    /** @return HasMany<PersonAlias, $this> */
    public function aliases(): HasMany
    {
        return $this->hasMany(PersonAlias::class);
    }

    /** Osoba s verejnou stránkou: nie je skrytá a má aspoň jedno verejné podujatie. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->whereNull('persons.ignored_at')->whereHas('publicEvents');
    }

    /** Osoba v katalógu a sitemape: overená, alebo s viacerými podujatiami. */
    public function scopeListed(Builder $query): Builder
    {
        return $query->visible()->where(fn (Builder $q) => $q->whereNotNull('persons.verified_at')
            ->orWhereHas('publicEvents', null, '>=', (int) config('persons.listed_min_events')));
    }

    /** Hľadanie bez diakritiky, aj v poradí „Priezvisko Meno" a podľa iných podôb mena. */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $words = array_filter(explode(' ', PersonName::normalize((string) $term)));

        foreach ($words as $word) {
            $like = '%'.$word.'%';
            $query->where(fn (Builder $q) => $q->where('persons.normalized_name', 'like', $like)
                ->orWhereHas('aliases', fn (Builder $alias) => $alias->where('normalized_name', 'like', $like)));
        }

        return $query;
    }
}
