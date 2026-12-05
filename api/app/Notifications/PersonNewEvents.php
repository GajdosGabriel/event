<?php

namespace App\Notifications;

use App\Models\Event;
use App\Models\Person;
use App\Models\Subscription;
use App\Support\MailText;
use App\Support\PublicUrl;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Súhrn nových podujatí sledovanej osoby (app:person-followers-notify). */
class PersonNewEvents extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<int, int>  $eventIds
     */
    public function __construct(
        protected Person $person,
        protected array $eventIds,
        protected Subscription $subscription,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $events = Event::query()
            ->whereIn('id', $this->eventIds)
            ->with('venue')
            ->orderByRaw('start_at IS NULL')
            ->orderBy('start_at')
            ->get();

        $count = $events->count();
        $personName = MailText::subjectName($this->person->name);

        $subject = $count === 1
            ? __('mail.person_new_events.subject_one', ['person' => $personName, 'event' => MailText::subjectName((string) $events->first()?->name)])
            : __('mail.person_new_events.subject_many', ['person' => $personName, 'count' => $count]);

        return (new MailMessage)
            ->subject($subject)
            ->markdown('mail.person-new-events', [
                'greeting' => __('mail.common.greeting'),
                'personName' => MailText::name($this->person->name),
                'personUrl' => PublicUrl::person($this->person),
                'events' => $events->take(CanalNewEvents::MAX_LISTED)->map(fn (Event $event) => [
                    'name' => MailText::name($event->name),
                    'url' => PublicUrl::event($event),
                    'when' => MailText::range($event->start_at, $event->end_at),
                    'where' => $event->getRelation('venue')?->name ?: $event->location_name,
                ])->all(),
                'more' => max(0, $count - CanalNewEvents::MAX_LISTED),
                'unsubscribeUrl' => PublicUrl::unsubscribe((string) $this->subscription->token),
            ]);
    }
}
