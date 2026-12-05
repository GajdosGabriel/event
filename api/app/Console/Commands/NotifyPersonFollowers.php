<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\Person;
use App\Models\Subscription;
use App\Notifications\PersonNewEvents;
use App\Support\EventTimeframe;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Sledovateľom osoby pošle súhrn nadchádzajúcich podujatí, ktoré pri nej
 * odvtedy pribudli.
 *
 * Na rozdiel od organizátora tu nestačí príznak na podujatí: osobu k nemu
 * rozpoznávanie priradí aj dlho po zverejnení. „Nové" je preto to, čo nastalo
 * neskôr — zverejnenie alebo priradenie osoby — a každá väzba sa oznámi najviac
 * raz (`event_person.followers_notified_at`).
 *
 * Prechádzajú sa len osoby, ktoré niekto sleduje; staršie väzby odfiltruje
 * porovnanie s časom začiatku sledovania.
 */
class NotifyPersonFollowers extends Command
{
    protected $signature = 'app:person-followers-notify';

    protected $description = 'E-mail followers of a person about newly listed events';

    public function handle(): int
    {
        $followed = Subscription::query()
            ->active()
            ->where('subscribable_type', Person::class)
            ->whereNotNull('confirmed_at')
            ->get()
            ->groupBy('subscribable_id');

        $mails = 0;

        foreach (Person::query()->visible()->whereKey($followed->keys())->get() as $person) {
            $mails += $this->notifyPerson($person, $followed[$person->id]);
        }

        $this->info("Person followers notified: {$mails} e-mails");

        return self::SUCCESS;
    }

    /**
     * @param  Collection<int, Subscription>  $subscriptions
     */
    private function notifyPerson(Person $person, Collection $subscriptions): int
    {
        $settled = now()->subMinutes(NotifyCanalFollowers::SETTLE_MINUTES);

        $relation = $person->publicEvents();
        EventTimeframe::upcoming($relation->getQuery(), 'events');

        $events = $relation
            ->where('events.format', Event::FORMAT_EVENT)
            ->wherePivotNull('followers_notified_at')
            ->wherePivot('created_at', '<=', $settled)
            ->whereNotNull('events.published_at')
            ->where('events.published_at', '<=', $settled)
            ->get();

        if ($events->isEmpty()) {
            return 0;
        }

        $sent = 0;

        foreach ($subscriptions as $subscription) {
            $ids = $events
                ->filter(fn (Event $event) => $event->published_at->max(Carbon::parse($event->pivot->created_at))
                    ->gte($subscription->confirmed_at))
                ->modelKeys();

            if ($ids === []) {
                continue;
            }

            $notification = new PersonNewEvents($person, array_values($ids), $subscription);

            if ($subscription->locale) {
                $notification->locale($subscription->locale);
            }

            Notification::route('mail', $subscription->email)->notify($notification);
            $sent++;
        }

        // Cez query builder: je to interná poistka, `updated_at` väzby sa nemení.
        DB::table('event_person')
            ->where('person_id', $person->id)
            ->whereIn('event_id', $events->modelKeys())
            ->update(['followers_notified_at' => now()]);

        return $sent;
    }
}
