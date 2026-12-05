<?php

namespace App\Services\Persons;

use App\Models\Person;
use App\Models\Subscription;
use App\Notifications\PersonFollowStarted;
use Illuminate\Support\Facades\Notification;

/**
 * Sledovanie osoby — e-mail, keď pri nej pribudne nové podujatie.
 *
 * Pravidlá ako pri výslovnom sledovaní organizátora (CanalFollowing): platí
 * hneď, bez potvrdzovania, s jedným uvítacím e-mailom s odkazom na odhlásenie.
 * Automaticky sa osoba nezačne sledovať nikdy — len tlačidlom.
 */
class PersonFollowing
{
    public function follow(Person $person, string $email, ?string $locale = null): Subscription
    {
        $email = mb_strtolower(trim($email));

        $subscription = Subscription::query()
            ->active()
            ->where('subscribable_type', Person::class)
            ->where('subscribable_id', $person->id)
            ->where('email', $email)
            ->first() ?? Subscription::query()->forceCreate([
                'subscribable_type' => Person::class,
                'subscribable_id' => $person->id,
                'email' => $email,
                'token' => Subscription::freshToken(),
                'locale' => $locale,
                'confirmed_at' => now(),
            ]);

        if ($subscription->wasRecentlyCreated) {
            $notification = new PersonFollowStarted($person, $subscription);

            if ($locale) {
                $notification->locale($locale);
            }

            Notification::route('mail', $email)->notify($notification);
        }

        return $subscription;
    }
}
