<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\TicketStoreRequest;
use App\Http\Resources\TicketResource;
use App\Models\Event;
use App\Notifications\TicketIssued;
use App\Repositories\Contracts\TicketRepository;
use App\Services\Canals\CanalFollowing;
use App\Services\Tickets\AttendeeRegistrar;
use App\Services\Tickets\EventSignup;
use App\Services\Tickets\Questionnaire;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Notification;

class TicketController extends Controller
{
    protected $ticketRepository;

    public function __construct(TicketRepository $ticketRepository)
    {
        $this->ticketRepository = $ticketRepository;
    }

    public function store(TicketStoreRequest $request, $eventId): JsonResponse
    {
        $event = Event::query()->findOrFail($eventId);

        if (! $event->isReservable()) {
            abort(422, __('tickets.errors.registration_disabled'));
        }

        $properties = $request->validated();

        $user = auth('sanctum')->user();
        $properties['user_id'] = $user?->id;

        // One-click rezervácia: prihlásenému doplníme meno a e-mail z účtu.
        if ($user) {
            $properties['holder_email'] = $properties['holder_email']
                ?? $user->email;
            $properties['holder_name'] = $properties['holder_name']
                ?? $user->displayName();
        }

        $ticket = $this->ticketRepository->issueForEvent($event, $properties);
        $ticket->load(['event.venue', 'event.municipality', 'admissions.ticketType', ...Questionnaire::TICKET_RELATIONS]);

        // Najprv označíme cudzie vstupenky ako „čaká na potvrdenie" a pošleme
        // účastníkom žiadosti — až potom e-mail objednávateľovi, aby jeho lístok
        // neobsahoval QR kódy miest, ktoré účastníci ešte nepotvrdili.
        app(AttendeeRegistrar::class)->registerAndNotify($ticket);

        Notification::route('mail', $ticket->holder_email)->notify(new TicketIssued($ticket->fresh(['event', 'admissions.ticketType'])));

        // Prihlásený objednal na iný e-mail — vstupenku nájde aspoň vo zvončeku.
        if ($user && mb_strtolower(trim((string) $ticket->holder_email)) !== mb_strtolower((string) $user->email)) {
            $user->notify(new TicketIssued($ticket, bellOnly: true));
        }

        // Organizátor a super-admini sa o prihlásení dozvedia pri každej
        // objednávke — aj z formulára, nielen z tlačidla „Rezervovať".
        app(EventSignup::class)->notifyAboutOrder($ticket);

        // Kto si u organizátora rezervoval či kúpil lístok, dozvie sa aj o jeho
        // ďalších akciách — bez pýtania, odhlásiť sa dá z každého e-mailu.
        app(CanalFollowing::class)->followAfterInteraction($event, $ticket->holder_email, app()->getLocale());

        return response()->json(new TicketResource($ticket), 201);
    }

    /** Samoobslužné zrušenie vlastnej registrácie prihláseného používateľa. */
    public function cancelOwn($eventId): JsonResponse
    {
        $user = auth('sanctum')->user();

        if (! $user) {
            abort(401);
        }

        $event = Event::query()->findOrFail($eventId);

        $this->ticketRepository->cancelOwnRegistration($event, $user);

        // Zrušenie je už uložené — chyba pri upozornení nesmie vrátiť 500.
        try {
            app(EventSignup::class)->notifyAboutCancellation($event, $user);
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json(['status' => 'ok']);
    }

    public function show($uuid): JsonResponse
    {
        $ticket = $this->ticketRepository->findByUuid($uuid);

        if (! $ticket) {
            abort(404);
        }

        $ticket->load(['event.venue', 'event.municipality', 'admissions.ticketType', ...Questionnaire::TICKET_RELATIONS]);

        return response()->json(new TicketResource($ticket));
    }
}
