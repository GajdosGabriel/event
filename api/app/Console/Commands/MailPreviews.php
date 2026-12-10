<?php

namespace App\Console\Commands;

use App\Enums\CanalRole;
use App\Enums\QuestionVisibility;
use App\Enums\SupportCategory;
use App\Enums\SupportStatus;
use App\Models\Admission;
use App\Models\AttributeCheck;
use App\Models\Canal;
use App\Models\CanalClaim;
use App\Models\CanalInvitation;
use App\Models\CanalRelayThread;
use App\Models\ContentReview;
use App\Models\Event;
use App\Models\Message;
use App\Models\Person;
use App\Models\Question;
use App\Models\QuestionBoard;
use App\Models\Subscription;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Venue;
use App\Notifications as N;
use App\Services\Posters\PosterAnalysisReport;
use Closure;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Mail\Markdown;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Facades\Queue;
use Throwable;

/**
 * Vykreslí všetky e-mailové notifikácie (aj ich varianty) so vzorovými dátami
 * z lokálnej DB do jedného HTML súboru na prezretie textov.
 *
 * Nič neodosiela: notifikácie sa len vyskladajú (toMail/toBell), odosielanie
 * je zafejkované a všetko beží v transakcii, ktorá sa na konci vráti.
 * Len pre APP_ENV=local.
 */
class MailPreviews extends Command
{
    protected $signature = 'mail:previews {--out= : Cieľový súbor (predvolene storage/app/mail-previews/index.html)} {--locale= : Jazyk e-mailov (predvolene app.locale)}';

    protected $description = 'Vykreslí všetky e-mailové notifikácie do HTML súboru na prezretie (lokálne, nič neodošle)';

    /** @var array<int, array<string, mixed>> */
    private array $rendered = [];

    public function handle(): int
    {
        if (! app()->environment('local')) {
            $this->error('Len pre APP_ENV=local.');

            return self::FAILURE;
        }

        if ($locale = $this->option('locale')) {
            app()->setLocale($locale);
        }

        Model::preventLazyLoading(false);
        Mail::fake();
        NotificationFacade::fake();
        Queue::fake();
        Bus::fake();

        DB::beginTransaction();

        try {
            foreach ($this->scenarios() as $group => $items) {
                foreach ($items as $title => $build) {
                    $this->renderOne($group, $title, $build);
                }
            }
        } finally {
            DB::rollBack();
        }

        $out = $this->option('out') ?: storage_path('app/mail-previews/index.html');
        File::ensureDirectoryExists(dirname($out));
        File::put($out, $this->page());

        $missing = collect(File::files(app_path('Notifications')))
            ->map(fn ($file) => $file->getFilenameWithoutExtension())
            ->reject(fn (string $class) => (new \ReflectionClass('App\\Notifications\\'.$class))->isAbstract())
            ->diff(collect($this->rendered)->pluck('class'));

        if ($missing->isNotEmpty()) {
            $this->warn('Bez náhľadu: '.$missing->implode(', '));
        }

        $failed = collect($this->rendered)->whereNotNull('error')->count();
        $this->info(count($this->rendered).' e-mailov, '.$failed.' chýb → '.$out);

        return self::SUCCESS;
    }

    /** @param  Closure(): array{0: Notification, 1: object, 2?: string}  $build */
    private function renderOne(string $group, string $title, Closure $build): void
    {
        $row = ['group' => $group, 'title' => $title, 'error' => null];

        try {
            [$notification, $notifiable] = $build();
            $row['note'] = $build()[2] ?? null;
            $row['class'] = class_basename($notification);
            $row['recipient'] = $notifiable instanceof AnonymousNotifiable
                ? 'adresa bez účtu: '.($notifiable->routes['mail'] ?? '?')
                : 'používateľ: '.($notifiable->email ?? '?');

            try {
                $row['via'] = collect($notification->via($notifiable))
                    ->map(fn ($c) => is_string($c) ? class_basename($c) : get_class($c))->implode(', ');
            } catch (Throwable $e) {
                $row['via'] = '? ('.$e->getMessage().')';
            }

            if (method_exists($notification, 'toBell')) {
                $row['bell'] = $notification->toBell($notifiable);
            }

            /** @var MailMessage $mail */
            $mail = $notification->toMail($notifiable);
            $row['subject'] = $mail->subject;
            $row['replyTo'] = collect($mail->replyTo)->map(fn ($r) => trim(($r[1] ?? '').' <'.$r[0].'>'))->implode(', ');
            $row['attachments'] = collect($mail->rawAttachments)->pluck('name')
                ->merge(collect($mail->attachments)->map(fn ($a) => $a['options']['as'] ?? basename((string) $a['file'])))
                ->implode(', ');
            $row['html'] = (string) $mail->render();
            $row['text'] = (string) app(Markdown::class)->renderText($mail->markdown, $mail->data());
        } catch (Throwable $e) {
            $row['error'] = get_class($e).': '.$e->getMessage().' @ '.str_replace(base_path().DIRECTORY_SEPARATOR, '', $e->getFile()).':'.$e->getLine();
            $this->warn("$group / $title: ".$row['error']);
        }

        $this->rendered[] = $row;
    }

    /** @return array<string, array<string, Closure>> */
    private function scenarios(): array
    {
        // ---- vzorové dáta z lokálnej DB ----
        $event = Event::query()->whereNotNull('venue_id')->whereNotNull('canal_id')->where('name', '!=', '')
            ->orderByDesc('start_at')->with(['venue', 'canal'])->firstOrFail();
        $canal = Canal::query()->whereNotNull('email')->where('name', '!=', '')->with('municipality')->firstOrFail();
        $venue = Venue::query()->where('name', '!=', '')->firstOrFail();
        $admin = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'super-admin'))->first() ?? User::query()->firstOrFail();
        $member = User::query()->whereKeyNot($admin->id)->first() ?? $admin;
        $ticket = Ticket::query()->whereHas('admissions')->with(['event.venue', 'admissions.ticketType'])->firstOrFail();
        $admission = Admission::query()->with(['ticket.event', 'ticketType', 'event'])->firstOrFail();
        $admission->confirmation_token ??= 'ukazkovy-token';
        $invitation = CanalInvitation::query()->with('canal')->firstOrFail();
        $invitation->setRelation('canal', $canal);

        $anon = fn (string $email = 'navstevnik@example.com') => NotificationFacade::route('mail', $email);
        $contact = $anon($canal->email);

        $claim = new CanalClaim([
            'id' => 1,
            'canal_id' => $canal->id,
            'user_id' => $member->id,
            'token' => 'ukazkovy-token-prevzatia',
            'contest_token' => 'ukazkovy-token-namietky',
            'message' => 'Dobrý deň, kanál spravujem za našu farnosť, prosím o pridelenie správy.',
            'contest_note' => 'Toto nie je náš správca, kanál patrí nám.',
            'decision_note' => 'Z dodaných údajov sa nedalo overiť, že kanál zastupujete.',
            'expires_at' => now()->addDays(7),
            'contest_until' => now()->addDays(14),
        ]);
        $claim->setRelation('canal', $canal)->setRelation('user', $member);

        $subscription = new Subscription(['email' => 'odberatel@example.com', 'token' => 'ukazkovy-token-odberu']);

        $board = new QuestionBoard(['boardable_type' => $event->getMorphClass(), 'boardable_id' => $event->id]);
        $board->setRelation('boardable', $event);
        $question = fn (QuestionVisibility $v) => tap(new Question([
            'author_name' => 'Mária Nová',
            'body' => 'Bude sa na podujatí dať platiť kartou a je k dispozícii parkovanie?',
            'answer_body' => 'Áno, kartou sa dá platiť pri vstupe a parkovanie je hneď za budovou.',
            'visibility' => $v,
            'created_at' => now(),
        ]), fn (Question $q) => $q->setRelation('board', $board));

        $message = fn (Model $target) => tap(new Message([
            'messageable_type' => $target->getMorphClass(),
            'messageable_id' => $target->id,
            'body' => "Dobrý deň,\nchcel by som sa opýtať, či je potrebná registrácia vopred.\nĎakujem.",
        ]), fn (Message $m) => $m->setRelation('messageable', $target));

        $supportTicket = SupportTicket::query()->create([
            'user_id' => $member->id, 'canal_id' => $canal->id, 'category' => SupportCategory::cases()[0],
            'subject' => 'Nedá sa mi nahrať plagát', 'status' => SupportStatus::cases()[0], 'last_activity_at' => now(),
        ]);
        $supportUser = SupportMessage::query()->create(['support_ticket_id' => $supportTicket->id, 'user_id' => $member->id, 'is_staff' => false,
            'body' => 'Pri nahrávaní plagátu sa zobrazí chyba a nič sa neuloží.']);
        $supportStaff = SupportMessage::query()->create(['support_ticket_id' => $supportTicket->id, 'user_id' => $admin->id, 'is_staff' => true,
            'body' => 'Ďakujeme, chybu sme opravili, skúste to prosím znova.']);

        $relayThread = new CanalRelayThread(['target_name' => $event->name, 'canal_id' => $canal->id]);
        $relayThread->setRelation('canal', $canal);

        $review = ContentReview::query()->whereHasMorph('reviewable', '*')->with('reviewable')->latest('id')->first();
        $check = AttributeCheck::query()->whereHasMorph('checkable', '*')->whereNotNull('reason')->with('checkable')->latest('id')->first();

        $relayArgs = fn (string $audience) => [$canal, $audience, "Dobrý deň,\nkoľko stojí vstupné a dá sa prísť aj s deťmi?", 'Ján Návštevník', 'jan@example.com',
            rtrim((string) config('app.frontend_url'), '/').'/pozvanka/ukazka', (string) $canal->email];

        $posterAnalysis = ['fields' => [
            ['key' => 'title', 'label' => 'Názov', 'value' => 'Letný koncert', 'status' => 'ok', 'required' => true],
            ['key' => 'start_at', 'label' => 'Začiatok', 'value' => '20. 7. 2026 o 18:00', 'status' => 'ok', 'required' => true],
            ['key' => 'venue', 'label' => 'Miesto', 'value' => null, 'status' => PosterAnalysisReport::STATUS_MISSING, 'required' => true],
        ]];

        $ids = $ticket->admissions->pluck('id')->all();

        $person = Person::query()->first() ?? tap(new Person, fn (Person $p) => $p->forceFill(['id' => 1, 'name' => 'Ján Prednášajúci', 'slug' => 'jan-prednasajuci']));
        $eventIds = Event::query()->where('canal_id', $event->canal_id)->orderByDesc('start_at')->limit(3)->pluck('id')->all();
        $manyIds = Event::query()->orderByDesc('start_at')->limit(13)->pluck('id')->all();
        $digestRows = [['event_id' => $event->id, 'name' => $event->name, 'date' => '20. 12. 2026', 'count' => 3, 'people' => ['Mária Nová', 'Peter Účastník', 'Anna Malá']]];
        $reactionRows = [['event_id' => $event->id, 'name' => $event->name, 'date' => '20. 12. 2026', 'attend' => 5, 'interest' => 3, 'tickets' => 2, 'views' => 140, 'names' => ['Mária Nová', 'Peter Účastník']]];

        return [
            'Prevzatie kanála (žiadosť)' => [
                'Overenie — na kontakt kanála' => fn () => [new N\CanalClaimNotice($claim, N\CanalClaimNotice::VERIFY), $contact],
                'Žiadosť čaká na posúdenie — super-admin' => fn () => [new N\CanalClaimNotice($claim, N\CanalClaimNotice::REQUESTED), $admin],
                'Žiadosť zamietnutá — žiadateľ' => fn () => [new N\CanalClaimNotice($claim, N\CanalClaimNotice::REJECTED), $member],
                'Prevzatie napadnuté — super-admin' => fn () => [new N\CanalClaimNotice($claim, N\CanalClaimNotice::CONTESTED), $admin],
                'Prevzatie vrátené — žiadateľ' => fn () => [new N\CanalClaimNotice($claim, N\CanalClaimNotice::REVERTED), $member],
            ],
            'Vlastníctvo kanála' => [
                'Prevzatý — nový vlastník' => fn () => [new N\CanalOwnershipChanged($canal, N\CanalOwnershipChanged::CLAIMED, $member, CanalRole::Owner, $claim), $member],
                'Prevzatý — kontakt kanála (s namietkou)' => fn () => [new N\CanalOwnershipChanged($canal, N\CanalOwnershipChanged::CLAIMED, $member, CanalRole::Owner, $claim), $contact],
                'Prevzatý — kontakt kanála (bez záznamu)' => fn () => [new N\CanalOwnershipChanged($canal, N\CanalOwnershipChanged::CLAIMED, $member, CanalRole::Owner), $contact],
                'Pribudol vlastník — dotknutý' => fn () => [new N\CanalOwnershipChanged($canal, N\CanalOwnershipChanged::OWNER_ADDED, $member, CanalRole::Owner), $member],
                'Pribudol vlastník — ostatní vlastníci' => fn () => [new N\CanalOwnershipChanged($canal, N\CanalOwnershipChanged::OWNER_ADDED, $member, CanalRole::Owner), $admin],
                'Vlastník odobratý — dotknutý' => fn () => [new N\CanalOwnershipChanged($canal, N\CanalOwnershipChanged::OWNER_REMOVED, $member, CanalRole::Owner), $member],
                'Vlastník odobratý — ostatní vlastníci' => fn () => [new N\CanalOwnershipChanged($canal, N\CanalOwnershipChanged::OWNER_REMOVED, $member, CanalRole::Owner), $admin],
            ],
            'Kontakt a pozvánky kanála' => [
                'Overenie nového kontaktu' => fn () => [new N\CanalContactNotice($canal, N\CanalContactNotice::VERIFY, 'novy@example.com', rtrim((string) config('app.frontend_url'), '/').'/kontakt/overit/ukazka'), $anon('novy@example.com')],
                'Kontakt zmenený — pôvodná adresa' => fn () => [new N\CanalContactNotice($canal, N\CanalContactNotice::CHANGED, 'novy@example.com'), $contact],
                'Pozvánka do kanála' => fn () => [new N\CanalInvitationSent($invitation), $anon($invitation->email ?? 'pozvany@example.com')],
                'Ponuka prevzatia po zverejnení akcie' => fn () => [new N\CanalEventPublishedOffer($event, $invitation, false), $contact],
                'Ponuka prevzatia — nový kanál' => fn () => [new N\CanalEventPublishedOffer($event, $invitation, true), $contact],
            ],
            'Preposielanie správ kanálu bez správcu' => [
                'Otázka k akcii — organizátorovi' => fn () => [new N\QuestionRelayed($event, ...$relayArgs(N\RelayedToCanal::ORGANIZER)), $contact],
                'Otázka k akcii — kópia adminovi' => fn () => [new N\QuestionRelayed($event, ...$relayArgs(N\RelayedToCanal::ADMIN)), $admin],
                'Správa kanálu — organizátorovi' => fn () => [new N\MessageRelayed($canal, ...$relayArgs(N\RelayedToCanal::ORGANIZER)), $contact],
                'Správa kanálu — kópia adminovi' => fn () => [new N\MessageRelayed($canal, ...$relayArgs(N\RelayedToCanal::ADMIN)), $admin],
                'Odpoveď organizátora pisateľovi' => fn () => [new N\CanalRelayReplied($relayThread, "Dobrý deň,\nvstupné je dobrovoľné, deti sú vítané.", (string) $canal->email, null, true), $anon('jan@example.com')],
            ],
            'Lístky a rezervácie' => [
                'Lístok vystavený' => fn () => [new N\TicketIssued($ticket), $anon($ticket->holder_email ?? 'drzitel@example.com')],
                'Lístok obnovený' => fn () => [new N\TicketIssued($ticket, restored: true), $anon($ticket->holder_email ?? 'drzitel@example.com')],
                'Lístok zrušený organizátorom' => fn () => [new N\TicketCancelledByOrganizer($event, 'Pre nepriaznivé počasie sa podujatie ruší.', (string) $canal->email, $canal->name), $anon()],
                'Potvrdenie účastníka — žiadosť' => fn () => [new N\AttendeeConfirmationRequest($ticket, $ids, 'ukazkovy-token'), $anon('ucastnik@example.com')],
                'Potvrdenie účastníka — žiadosť + aktivácia účtu' => fn () => [new N\AttendeeConfirmationRequest($ticket, $ids, 'ukazkovy-token', true), $anon('ucastnik@example.com')],
                'Účastník potvrdil — držiteľovi' => fn () => [new N\AttendeeConfirmed($ticket, 'Peter Účastník', 'ucastnik@example.com', 2), $anon()],
                'Účastník odmietol — držiteľovi' => fn () => [new N\AttendeeDeclined($ticket, 'Peter Účastník', 'ucastnik@example.com', 1), $anon()],
                'Potvrdenie vypršalo — držiteľovi' => fn () => [new N\AttendeeDeclined($ticket, 'Peter Účastník', 'ucastnik@example.com', 1, true), $anon()],
                'Lístok účastníkovi' => fn () => [new N\AttendeeTicketIssued($ticket, $ids), $anon('ucastnik@example.com')],
                'Lístok účastníkovi + aktivácia účtu' => fn () => [new N\AttendeeTicketIssued($ticket, $ids, true), $anon('ucastnik@example.com')],
                'Workshop — miesto uvoľnené' => fn () => [new N\WorkshopSeatGranted($admission), $anon()],
                'Workshop — čakacia listina' => fn () => [new N\WorkshopWaitlisted($admission, 3), $anon()],
            ],
            'Prihlasovanie na akcie' => [
                'Rezervácia po overení účtu' => fn () => [new N\EventReservationInvite($event), $anon()],
                'Záujem zaznamenaný' => fn () => [new N\EventInterestRecorded($event), $anon()],
                'Registrácia zrušená' => fn () => [new N\RegistrationCancelled($event), $member],
                'Organizátorovi — nová rezervácia' => fn () => [new N\EventSignupOrganizerNotice($event, 'Mária Nová', 'maria@example.com', true, 12), $member],
                'Organizátorovi — záujem' => fn () => [new N\EventSignupOrganizerNotice($event, 'Mária Nová', 'maria@example.com', false, 12), $member],
                'Organizátorovi — s pozvánkou na prevzatie' => fn () => [new N\EventSignupOrganizerNotice($event, 'Mária Nová', 'maria@example.com', true, 12, $invitation), $contact],
                'Organizátorovi — odhlásenie' => fn () => [new N\EventCancellationOrganizerNotice($event, 'Mária Nová', 11), $member],
                ...collect(['owner', 'invitation', 'none', 'muted', 'collection', 'suppressed', 'throttled'])
                    ->mapWithKeys(fn ($ch) => ["Adminovi — organizátor: $ch" => fn () => [new N\EventSignupAdminNotice($event, 'Mária Nová', 'maria@example.com', 'reserved', $ch, (string) $canal->email), $admin]])
                    ->all(),
                ...collect(['interest', 'already_registered', 'closed'])
                    ->mapWithKeys(fn ($st) => ["Adminovi — výsledok: $st" => fn () => [new N\EventSignupAdminNotice($event, 'Mária Nová', 'maria@example.com', $st, 'owner', (string) $canal->email), $admin]])
                    ->all(),
            ],
            'Odbery a pripomienky' => [
                'Odber potvrdený' => fn () => [new N\SubscriptionConfirmed($event, $subscription), $anon('odberatel@example.com')],
                'Akcia zmenená' => fn () => [new N\EventChanged($event, $subscription, [__('mail.event_changed.change_start', ['from' => '20. 12. 2026 o 18:00', 'to' => '20. 12. 2026 o 19:00']), __('mail.event_changed.change_venue', ['from' => 'Kultúrny dom', 'to' => $event->venue?->name])]), $anon('odberatel@example.com')],
                'Akcia zrušená' => fn () => [new N\EventChanged($event, $subscription, [], true), $anon('odberatel@example.com')],
                'Pripomienka akcie' => fn () => [new N\EventReminder($event, 'Mária', rtrim((string) config('app.frontend_url'), '/').'/odhlasit/ukazka'), $anon()],
                'Oznam organizátora účastníkom' => fn () => [new N\EventAnnouncement($event, 'Zmena času začiatku', "Milí účastníci,\nzačíname o hodinu neskôr.", (string) $canal->email, $canal->name), $anon()],
            ],
            'Sledovanie organizátora a osoby' => [
                'Začali ste sledovať organizátora' => fn () => [new N\CanalFollowStarted($canal, $subscription), $anon('odberatel@example.com')],
                'Organizátor — jedna nová akcia' => fn () => [new N\CanalNewEvents($canal, [$event->id], $subscription), $anon('odberatel@example.com')],
                'Organizátor — viac nových akcií' => fn () => [new N\CanalNewEvents($canal, $eventIds, $subscription), $anon('odberatel@example.com')],
                'Organizátor — viac ako 10 akcií' => fn () => [new N\CanalNewEvents($canal, $manyIds, $subscription), $anon('odberatel@example.com')],
                'Správa organizátora sledovateľom' => fn () => [new N\CanalFollowerMessage($canal, $subscription, 'Pozývame vás na adventný koncert', "Milí priatelia,\nv nedeľu máme adventný koncert.\n\nTešíme sa na vás."), $anon('odberatel@example.com')],
                'Začali ste sledovať osobu' => fn () => [new N\PersonFollowStarted($person, $subscription), $anon('odberatel@example.com')],
                'Osoba — jedno nové podujatie' => fn () => [new N\PersonNewEvents($person, [$event->id], $subscription), $anon('odberatel@example.com')],
                'Osoba — viac nových podujatí' => fn () => [new N\PersonNewEvents($person, $eventIds, $subscription), $anon('odberatel@example.com')],
            ],
            'Sumáre organizátorom' => [
                'Sumár reakcií — tímu kanála (s menami)' => fn () => [new N\EventReactionSummary($canal, $reactionRows), $member],
                'Sumár reakcií — nespravovaný kanál, ponuka prevzatia' => fn () => [new N\EventReactionSummary($canal, $reactionRows, $invitation), $contact],
                'Denný súhrn pri oznamoch — tímu kanála' => fn () => [new N\NoticeAttendanceDigest($canal, $digestRows), $member],
                'Denný súhrn pri oznamoch — ponuka prevzatia' => fn () => [new N\NoticeAttendanceDigest($canal, $digestRows, $invitation), $contact],
            ],
            'Otázky a správy' => [
                'Nová verejná otázka — organizátorovi' => fn () => [new N\QuestionReceived($question(QuestionVisibility::Public), $event), $member],
                'Nová súkromná otázka — organizátorovi' => fn () => [new N\QuestionReceived(tap($question(QuestionVisibility::Private), fn ($q) => $q->created_at = now()->subYear()), $event), $member, 'mimo živej fázy'],
                'Spätná väzba počas akcie — organizátorovi' => fn () => [new N\QuestionReceived(tap($question(QuestionVisibility::Private), fn ($q) => $q->created_at = $event->start_at), $event), $member, 'súkromná otázka počas živej fázy'],
                'Odpoveď na otázku — pýtajúcemu' => fn () => [new N\QuestionAnswered($question(QuestionVisibility::Public)), $anon()],
                'Správa k akcii' => fn () => [new N\MessageReceived($message($event), 'Ján Návštevník', 'jan@example.com'), $member],
                'Správa miestu' => fn () => [new N\MessageReceived($message($venue), 'Ján Návštevník', 'jan@example.com'), $member],
                'Správa kanálu' => fn () => [new N\MessageReceived($message($canal), 'Ján Návštevník', 'jan@example.com'), $member],
                'Odpoveď na správu' => fn () => [new N\MessageReplied($message($event), $canal->name, (string) $canal->email), $anon('jan@example.com')],
            ],
            'Podpora' => [
                'Nový tiket — tímu podpory' => fn () => [new N\SupportTicketCreated($supportTicket), $admin],
                'Odpoveď používateľa — tímu podpory' => fn () => [new N\SupportTicketReplied($supportUser), $admin],
                'Odpoveď podpory — používateľovi' => fn () => [new N\SupportTicketReplied($supportStaff), $member],
            ],
            'Plagáty' => [
                'Kanál uvedený ako organizátor — správcovi' => fn () => [new N\PosterOrganizerNotice($event, $canal), $member],
                'Rozpracovaný plagát uložený' => fn () => [new N\PosterDraftSaved('ukazka', 'token', 'Letný koncert', now()->addDays(14)), $anon()],
                'Odpoveď na plagát z e-mailu — chýbajú údaje' => fn () => [new N\PosterEmailReply('ukazka', 'conv', 'token', $posterAnalysis, 'Plagát na koncert', now()->addDays(14)), $anon()],
                'Odpoveď na plagát z e-mailu — kompletné' => fn () => [new N\PosterEmailReply('ukazka', 'conv', 'token', ['fields' => array_slice($posterAnalysis['fields'], 0, 2)], 'Plagát na koncert'), $anon()],
            ],
            'Kontrola obsahu a profilov' => [
                'Kontrola obsahu (AI)' => fn () => [new N\ContentReviewNotice($review, $review->reviewable, [
                    ['message' => 'Popis obsahuje pravopisnú chybu.', 'quote' => 'vstupné je zdarmo'],
                    ['message' => 'Chýba informácia o vstupnom.'],
                ]), $member],
                'Nefunkčný atribút (web/e-mail)' => fn () => [new N\AttributeIssueNotice($check, $check->checkable), $member],
                'Profil kanála doplnený' => fn () => [new N\ProfileCompleted($canal, ['website' => 'https://example.com', 'phone' => '+421 900 000 000', 'body' => 'Popis kanála…', 'municipality_id' => $canal->municipality_id]), $member],
                'Profil miesta doplnený' => fn () => [new N\ProfileCompleted($venue, ['street' => 'Hlavná 1', 'postcode' => '010 01']), $member],
            ],
            'Účet a systém' => [
                'Overenie registrácie' => fn () => [new N\PendingRegistrationVerification('ukazkovy-token', 24), $anon()],
                'Overenie registrácie (s akciou)' => fn () => [new N\PendingRegistrationVerification('ukazkovy-token', 24, $event->name), $anon()],
                'Obnova hesla' => fn () => [new N\PasswordResetLink('ukazkovy-token', (string) $member->email), $member],
                'OpenAI — problém s fakturáciou' => fn () => [new N\OpenAiBillingIssue(429, 'insufficient_quota', 'You exceeded your current quota.', 6), $admin],
            ],
        ];
    }

    private function page(): string
    {
        $e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES);
        $toc = '';
        $cards = '';
        $group = null;

        foreach ($this->rendered as $i => $r) {
            if ($r['group'] !== $group) {
                $group = $r['group'];
                $toc .= '<h3>'.$e($group).'</h3>';
                $cards .= '<h2 class="group">'.$e($group).'</h2>';
            }
            $id = 'm'.$i;
            $toc .= '<a href="#'.$id.'"'.($r['error'] ? ' class="err"' : '').'>'.$e($r['title']).'</a>';

            $meta = '';
            foreach ([
                'Predmet' => $r['subject'] ?? null,
                'Adresát' => $r['recipient'] ?? null,
                'Kanály' => $r['via'] ?? null,
                'Reply-To' => $r['replyTo'] ?? null,
                'Prílohy' => $r['attachments'] ?? null,
                'Zvonček' => isset($r['bell']) ? ($r['bell']['message'] ?? '').'  →  '.($r['bell']['link'] ?? '') : null,
                'Poznámka' => $r['note'] ?? null,
            ] as $k => $v) {
                if (filled($v)) {
                    $meta .= '<dt>'.$k.'</dt><dd>'.$e($v).'</dd>';
                }
            }

            $body = $r['error']
                ? '<pre class="error">'.$e($r['error']).'</pre>'
                : '<iframe loading="lazy" srcdoc="'.$e($r['html']).'"></iframe>'
                    .'<details><summary>Textová verzia</summary><pre>'.$e($r['text']).'</pre></details>';

            $cards .= '<section id="'.$id.'"><h4>'.$e($r['title']).' <code>'.$e($r['class'] ?? '').'</code></h4><dl>'.$meta.'</dl>'.$body.'</section>';
        }

        $generated = now()->format('d. m. Y H:i');
        $locale = app()->getLocale();

        return <<<HTML
<!doctype html>
<html lang="sk"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>E-maily a notifikácie</title>
<style>
body{margin:0;font:14px/1.5 system-ui,sans-serif;color:#1f2937;background:#f3f4f6;display:flex}
nav{position:sticky;top:0;height:100vh;overflow:auto;width:300px;flex:none;background:#fff;border-right:1px solid #e5e7eb;padding:12px 16px;box-sizing:border-box}
nav h3{font-size:12px;text-transform:uppercase;color:#6b7280;margin:16px 0 4px}
nav a{display:block;color:#1f2937;text-decoration:none;padding:2px 0}nav a:hover{color:#2563eb}nav a.err{color:#dc2626}
main{flex:1;padding:16px 24px;min-width:0}
h2.group{margin:32px 0 8px;border-bottom:2px solid #d1d5db}
section{background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:12px 16px;margin:12px 0}
h4{margin:0 0 8px}code{font-size:12px;color:#6b7280;font-weight:normal}
dl{display:grid;grid-template-columns:90px 1fr;gap:2px 12px;margin:0 0 8px}dt{color:#6b7280}dd{margin:0;word-break:break-word}
iframe{width:100%;height:640px;border:1px solid #e5e7eb;border-radius:4px;background:#fff}
pre{white-space:pre-wrap;background:#f9fafb;padding:8px;border-radius:4px}pre.error{color:#b91c1c;background:#fef2f2}
</style></head><body>
<nav><strong>E-maily a notifikácie</strong><br><small>vygenerované $generated, jazyk $locale</small>$toc</nav>
<main>$cards</main>
</body></html>
HTML;
    }
}
