<?php

namespace App\Services\Persons;

use App\Models\Person;
use App\Models\PersonAlias;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;

/**
 * Zlúči duplicitnú osobu do inej: podujatia a iné podoby mena prejdú na
 * cieľovú, meno zlúčenej ostane ako iná podoba, takže ju rozpoznávanie
 * nezaloží znova.
 */
class PersonMerger
{
    public function merge(Person $from, Person $into): void
    {
        if ($from->is($into)) {
            return;
        }

        DB::transaction(function () use ($from, $into) {
            $taken = DB::table('event_person')->where('person_id', $into->id)->pluck('event_id');
            DB::table('event_person')->where('person_id', $from->id)->whereNotIn('event_id', $taken)
                ->update(['person_id' => $into->id]);

            $names = DB::table('person_aliases')->where('person_id', $from->id)->pluck('name')->push($from->name);
            foreach ($names->unique() as $name) {
                if (PersonName::normalize($name) !== $into->normalized_name) {
                    PersonAlias::firstOrCreate(['person_id' => $into->id, 'normalized_name' => PersonName::normalize($name)], ['name' => $name]);
                }
            }

            $this->moveFollowers($from, $into);

            $into->fill([
                'prefix' => $into->prefix ?: $from->prefix,
                'suffix' => $into->suffix ?: $from->suffix,
                'bio' => $into->bio ?: $from->bio,
                'canal_id' => $into->canal_id ?: $from->canal_id,
                'verified_at' => $into->verified_at ?: $from->verified_at,
            ])->save();

            $from->delete();
        });
    }

    /** Sledovatelia prejdú na cieľovú osobu; kto ju už sleduje, druhý odber nedostane. */
    private function moveFollowers(Person $from, Person $into): void
    {
        $present = Subscription::query()->active()
            ->where('subscribable_type', Person::class)->where('subscribable_id', $into->id)
            ->pluck('email')->all();

        Subscription::query()->active()
            ->where('subscribable_type', Person::class)->where('subscribable_id', $from->id)
            ->whereNotIn('email', $present)
            ->update(['subscribable_id' => $into->id]);
    }
}
