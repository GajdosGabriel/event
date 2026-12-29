<?php

use App\Http\Controllers\Admin\AdminToolsController;
use App\Http\Controllers\Admin\AiLimitsController as AdminAiLimitsController;
use App\Http\Controllers\Admin\AiUsageController as AdminAiUsageController;
use App\Http\Controllers\Admin\AnnouncementController as AdminAnnouncementController;
use App\Http\Controllers\Admin\CanalClaimController as AdminCanalClaimController;
use App\Http\Controllers\Admin\CanalContactController as AdminCanalContactController;
use App\Http\Controllers\Admin\CanalController as AdminCanalController;
use App\Http\Controllers\Admin\CanalLookupController as AdminCanalLookupController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\FileController as AdminFileController;
use App\Http\Controllers\Admin\ImpersonationController as AdminImpersonationController;
use App\Http\Controllers\Admin\MunicipalityController as AdminMunicipalityController;
use App\Http\Controllers\Admin\NoticeSourceController as AdminNoticeSourceController;
use App\Http\Controllers\Admin\OrganizationController as AdminOrganizationController;
use App\Http\Controllers\Admin\PersonController as AdminPersonController;
use App\Http\Controllers\Admin\QuestionController as AdminQuestionController;
use App\Http\Controllers\Admin\RecordInsightsController as AdminRecordInsightsController;
use App\Http\Controllers\Admin\ResourceMergeController;
use App\Http\Controllers\Admin\RoleController as AdminRoleController;
use App\Http\Controllers\Admin\SystemLogController as AdminSystemLogController;
use App\Http\Controllers\Admin\TagSuggestionController as AdminTagSuggestionController;
use App\Http\Controllers\Admin\TicketController as AdminTicketController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\VenueController as AdminVenueController;
use App\Http\Controllers\AiAssistController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\MagicLinkController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Dashboard\DashboardAttendeeController;
use App\Http\Controllers\Dashboard\DashboardBulletinController;
use App\Http\Controllers\Dashboard\DashboardCanalContactController;
use App\Http\Controllers\Dashboard\DashboardCanalController;
use App\Http\Controllers\Dashboard\DashboardCanalTeamController;
use App\Http\Controllers\Dashboard\DashboardCheckinLinkController;
use App\Http\Controllers\Dashboard\DashboardEventController;
use App\Http\Controllers\Dashboard\DashboardEventQuestionController;
use App\Http\Controllers\Dashboard\DashboardFileController;
use App\Http\Controllers\Dashboard\DashboardHomeController;
use App\Http\Controllers\Dashboard\DashboardMessageController;
use App\Http\Controllers\Dashboard\DashboardMunicipalityController;
use App\Http\Controllers\Dashboard\DashboardNextActionsController;
use App\Http\Controllers\Dashboard\DashboardOrganizationController;
use App\Http\Controllers\Dashboard\DashboardQuestionController;
use App\Http\Controllers\Dashboard\DashboardRoleController;
use App\Http\Controllers\Dashboard\DashboardSupportController;
use App\Http\Controllers\Dashboard\DashboardTicketController;
use App\Http\Controllers\Dashboard\DashboardTicketTypeController;
use App\Http\Controllers\Dashboard\DashboardUserController;
use App\Http\Controllers\Dashboard\DashboardVenueController;
use App\Http\Controllers\EventPersonController;
use App\Http\Controllers\GeocodeController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Me\CanalFollowController as MeCanalFollowController;
use App\Http\Controllers\Me\NotificationController;
use App\Http\Controllers\Me\RecentViewController as MeRecentViewController;
use App\Http\Controllers\Me\SubscriptionController as MeSubscriptionController;
use App\Http\Controllers\Me\TicketController as MeTicketController;
use App\Http\Controllers\Public\AdmissionQrController as PublicAdmissionQrController;
use App\Http\Controllers\Public\AnnouncementController as PublicAnnouncementController;
use App\Http\Controllers\Public\AttendeeRsvpController as PublicAttendeeRsvpController;
use App\Http\Controllers\Public\BrokenLinkReportController;
use App\Http\Controllers\Public\CanalClaimController as PublicCanalClaimController;
use App\Http\Controllers\Public\CanalController as PublicCanalController;
use App\Http\Controllers\Public\CanalInvitationController as PublicCanalInvitationController;
use App\Http\Controllers\Public\CanalSubscriptionController as PublicCanalSubscriptionController;
use App\Http\Controllers\Public\CheckinLinkController as PublicCheckinLinkController;
use App\Http\Controllers\Public\EmailUnsubscribeController as PublicEmailUnsubscribeController;
use App\Http\Controllers\Public\EventAttendanceController as PublicEventAttendanceController;
use App\Http\Controllers\Public\EventCalendarController as PublicEventCalendarController;
use App\Http\Controllers\Public\EventController as PublicEventController;
use App\Http\Controllers\Public\EventInviteController as PublicEventInviteController;
use App\Http\Controllers\Public\EventQrController as PublicEventQrController;
use App\Http\Controllers\Public\EventQuestionController as PublicEventQuestionController;
use App\Http\Controllers\Public\EventSignupController as PublicEventSignupController;
use App\Http\Controllers\Public\MessageController as PublicMessageController;
use App\Http\Controllers\Public\MunicipalityController as PublicMunicipalityController;
use App\Http\Controllers\Public\MunicipalitySubscriptionController;
use App\Http\Controllers\Public\NoticeFeedbackController as PublicNoticeFeedbackController;
use App\Http\Controllers\Public\PaymentQrController;
use App\Http\Controllers\Public\PersonController as PublicPersonController;
use App\Http\Controllers\Public\PersonSubscriptionController as PublicPersonSubscriptionController;
use App\Http\Controllers\Public\PosterController as PublicPosterController;
use App\Http\Controllers\Public\PrerenderController;
use App\Http\Controllers\Public\PushSubscriptionController as PublicPushSubscriptionController;
use App\Http\Controllers\Public\QuestionBoardController as PublicQuestionBoardController;
use App\Http\Controllers\Public\QuestionController as PublicQuestionController;
use App\Http\Controllers\Public\QuestionnaireController as PublicQuestionnaireController;
use App\Http\Controllers\Public\QuestionSlideController as PublicQuestionSlideController;
use App\Http\Controllers\Public\SitemapController;
use App\Http\Controllers\Public\SubscriptionController as PublicSubscriptionController;
use App\Http\Controllers\Public\TagController as PublicTagController;
use App\Http\Controllers\Public\TicketAnswerController as PublicTicketAnswerController;
use App\Http\Controllers\Public\TicketController as PublicTicketController;
use App\Http\Controllers\Public\TicketQrController as PublicTicketQrController;
use App\Http\Controllers\Public\TicketTypeController as PublicTicketTypeController;
use App\Http\Controllers\Public\TipController;
use App\Http\Controllers\Public\VenueController as PublicVenueController;
use App\Http\Controllers\Public\ViewController as PublicViewController;
use App\Http\Controllers\Public\WorkshopRegistrationController as PublicWorkshopRegistrationController;
use App\Http\Controllers\ResourceSimilarityController;
use App\Http\Controllers\Webhooks\AccountWebhookController;
use App\Http\Resources\UserResource;
use App\Services\Lookups\ManualLookups;
use App\Support\CronToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return new UserResource($request->user());
});

Route::middleware('auth:sanctum')->prefix('notifications')->group(function () {
    Route::get('/', [NotificationController::class, 'index']);
    Route::get('/count', [NotificationController::class, 'count']);
    Route::post('/read', [NotificationController::class, 'markRead']);
    Route::post('/unread', [NotificationController::class, 'markUnread']);
    Route::delete('/', [NotificationController::class, 'destroy']);
});

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/login-form', [AuthController::class, 'loginForm'])->name('auth.loginForm');

// Prihlásenie: prísny limit proti skúšaniu hesiel.
Route::middleware('throttle:auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->name('auth.login');
    Route::post('/login/google', [AuthController::class, 'googleAuth'])->name('auth.login.google');
    Route::post('/login/facebook', [AuthController::class, 'facebookAuth'])->name('auth.login.facebook');
});

// Registrácia: zakladá účty a posiela e-maily, preto vlastný limit.
Route::middleware('throttle:register')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->name('auth.register')->middleware('bot-guard');
    Route::post('/register/google', [AuthController::class, 'googleAuth'])->name('auth.register.google');
    Route::post('/register/facebook', [AuthController::class, 'facebookAuth'])->name('auth.register.facebook');
    Route::post('/register/resend', [AuthController::class, 'resendRegistrationVerification'])->name('auth.register.resend')->middleware('bot-guard');
    Route::post('/register/verify', [AuthController::class, 'verifyRegistration'])->name('auth.register.verify');
});

Route::get('/register/verify/{token}', [AuthController::class, 'verifyRegistrationLink'])->name('auth.register.verify.link');

// Obnova zabudnutého hesla. `forgot` posiela e-mail na cudziu adresu, preto má
// vlastný limiter; `reset` ho zdieľa, lebo skúšanie tokenov je to isté hádanie
// ako skúšanie hesiel. Odpoveď na `forgot` je vždy rovnaká — viď controller.
Route::middleware('throttle:password-reset')->group(function () {
    Route::post('/password/forgot', [PasswordResetController::class, 'forgot'])->name('auth.password.forgot')->middleware('bot-guard');
    Route::post('/password/reset', [PasswordResetController::class, 'reset'])->name('auth.password.reset');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('auth.logout')->middleware('auth:sanctum');
Route::delete('/impersonation', [AdminImpersonationController::class, 'destroy'])->name('auth.impersonation.stop')->middleware('auth:sanctum');

// Dosah pre vyhľadávače a zdieľanie. Obe routy vracajú HTML/XML, nie JSON —
// Apache na ne prepisuje `/sitemap.xml` a požiadavky crawlerov (pozri
// `deploy/htaccess.md`). Limiter chráni generovanie pred volaním v slučke;
// samotná odpoveď je cachovaná (sitemap 1 h, prerender 5 min).
Route::get('sitemap.xml', SitemapController::class)
    ->name('public.sitemap')
    ->middleware('throttle:60,1');
Route::get('sitemap-main.xml', [SitemapController::class, 'main'])
    ->name('public.sitemap.main')
    ->middleware('throttle:60,1');
Route::get('sitemap-archive.xml', [SitemapController::class, 'archive'])
    ->name('public.sitemap.archive')
    ->middleware('throttle:60,1');
Route::get('prerender', PrerenderController::class)
    ->name('public.prerender');

Route::get('events/municipalities-overview', [PublicEventController::class, 'municipalitiesOverview'])
    ->name('public.events.municipalities.overview');

// Celý výsledok verejného filtra ako body na mapu (bez stránkovania).
Route::get('events/map', [PublicEventController::class, 'map'])
    ->name('public.events.map')
    ->middleware('throttle:60,1');

// Číselník obsahových štítkov pre verejný filter (?tags=koncert,folklor).
Route::get('tags', [PublicTagController::class, 'index'])->name('public.tags.index');

// Oznamy a bannery vo verejnom layoute (?placement=top|bottom).
Route::get('announcements', [PublicAnnouncementController::class, 'index'])
    ->name('public.announcements.index');

Route::get('events/{id}/files', [PublicEventController::class, 'files'])->name('public.events.files');

// Podujatie ako `.ics` — odkaz „Pridať do kalendára" v e-maile o lístku.
// Prípona je súčasťou cesty, aby ju kalendáre a mobilné systémy poznali už
// podľa URL.
Route::get('events/{id}/calendar.ics', [PublicEventCalendarController::class, 'show'])
    ->name('public.events.calendar');

// QR kód pozvánky na akciu — panel Propagácia v správe akcie. Verejný, lebo
// nesie len verejnú adresu a náhľad tak môže byť obyčajný `<img>`.
Route::get('events/{id}/qr.png', [PublicEventQrController::class, 'png'])
    ->name('public.events.qr.png')
    ->middleware('throttle:render');
Route::get('events/{id}/qr.svg', [PublicEventQrController::class, 'svg'])
    ->name('public.events.qr.svg')
    ->middleware('throttle:render');
// Pozvánka s QR kódom — štvorec, story, plátno alebo plagát A4.
Route::get('events/{id}/invite.png', [PublicEventInviteController::class, 'png'])
    ->name('public.events.invite')
    ->middleware('throttle:render');
// Náhľad odkazu pre akciu bez fotky. Číta ho crawler sociálnych sietí, preto
// bez limitera `render` — vykreslenie drží cache až do zmeny akcie.
Route::get('events/{id}/og.png', [PublicEventInviteController::class, 'og'])
    ->name('public.events.og');

Route::get('events/{event}/ticket-types', [PublicTicketTypeController::class, 'index'])->name('public.events.ticket-types.index');
Route::get('events/{event}/questionnaire', [PublicQuestionnaireController::class, 'index'])->name('public.events.questionnaire.index');
Route::post('events/{event}/tickets', [PublicTicketController::class, 'store'])
    ->name('public.events.tickets.store')
    ->middleware('throttle:public-write');

// „Nahrajte plagát, o všetko ostatné sa postaráme" — analýza beží bez účtu,
// registráciu pýtame až v `claim`, keď človek vidí, čo z plagátu vzniklo.
// `analyze` má limiter `ai`, lebo každé volanie ide do OpenAI a stojí peniaze.
// Číselník obcí pre výber mesta v sprievodcovi — človek pri ňom ešte nemá účet,
// takže dashboardová `municipalities/all` sa použiť nedá.
Route::get('municipalities', [PublicMunicipalityController::class, 'index'])
    ->name('public.municipalities.index');
Route::get('municipalities/{slug}', [PublicMunicipalityController::class, 'show'])
    ->name('public.municipalities.show');
// Adresa na pozvánky e-mailom („alebo pošlite e-mail na…"), null pri vypnutom príjme.
Route::get('poster/inbox', [PublicPosterController::class, 'inbox'])
    ->name('public.poster.inbox');
// Existujúce miesta a organizátori v obci — na výber v sprievodcovi plagátu.
Route::get('poster/places', [PublicPosterController::class, 'places'])
    ->name('public.poster.places')
    ->middleware('throttle:60,1');
Route::post('poster/analyze', [PublicPosterController::class, 'analyze'])
    ->name('public.poster.analyze')
    ->middleware('throttle:ai');
Route::get('poster/drafts/{draft}', [PublicPosterController::class, 'show'])
    ->name('public.poster.drafts.show');
Route::post('poster/drafts/{draft}/remember', [PublicPosterController::class, 'remember'])
    ->name('public.poster.drafts.remember')
    ->middleware('throttle:public-write');
Route::post('poster/drafts/{draft}/claim', [PublicPosterController::class, 'claim'])
    ->name('public.poster.drafts.claim')
    ->middleware(['auth:sanctum', 'throttle:public-write']);

// Otázky a odpovede na verejnom detaile podujatia. Tá istá nástenka ako
// `/q/{token}` nižšie, ale hľadá sa cez podujatie — token je autorizácia, dá sa
// rotovať a nemá sa šíriť mimo QR, takže ho verejný detail nikdy nedostane.
Route::get('events/{event}/questions', [PublicEventQuestionController::class, 'index'])
    ->name('public.events.questions.index');
Route::post('events/{event}/questions', [PublicEventQuestionController::class, 'store'])
    ->name('public.events.questions.store')
    ->middleware('throttle:questions');

// „Pripomeň mi" — odber podujatia bez účtu. Vzniklo preto, že na bezplatnom
// podujatí bez lístkov sa na verejnom detaile nedá spraviť vôbec nič.
// `ticket` vydá podpísanú známku, že sa formulár naozaj otvoril (SubmissionTicket);
// bez nej POST neprejde, takže bot, ktorý našiel adresu, ju nemá odkiaľ vziať.
Route::get('events/{event}/subscription', [PublicSubscriptionController::class, 'ticket'])
    ->name('public.events.subscription.ticket')
    ->middleware('throttle:public-write');
Route::post('events/{event}/subscription', [PublicSubscriptionController::class, 'store'])
    ->name('public.events.subscription.store')
    ->middleware('throttle:public-write');

// „Sledovať organizátora" — e-mail pri novej akcii kanála, platí hneď
// (CanalFollowing). Známka rovnako ako pri podujatí.
Route::get('canals/{canal}/subscription', [PublicCanalSubscriptionController::class, 'ticket'])
    ->name('public.canals.subscription.ticket')
    ->middleware('throttle:public-write');
Route::post('canals/{canal}/subscription', [PublicCanalSubscriptionController::class, 'store'])
    ->name('public.canals.subscription.store')
    ->middleware('throttle:public-write');

// „Daj mi vedieť" pri osobe — e-mail pri novom podujatí s ňou (PersonFollowing).
Route::get('persons/{person}/subscription', [PublicPersonSubscriptionController::class, 'ticket'])
    ->name('public.persons.subscription.ticket')
    ->middleware('throttle:public-write');
Route::post('persons/{person}/subscription', [PublicPersonSubscriptionController::class, 'store'])
    ->name('public.persons.subscription.store')
    ->middleware('throttle:public-write');

// Odhlásenie z pätičky e-mailu — token v odkaze JE autorizácia (ako RSVP nižšie).
Route::get('subscriptions/{token}', [PublicSubscriptionController::class, 'show'])
    ->name('public.subscriptions.show');
Route::delete('subscriptions/{token}', [PublicSubscriptionController::class, 'destroy'])
    ->name('public.subscriptions.destroy')
    ->middleware('throttle:public-write');

// Generické „Poslať správu" pre ľubovoľný cieľ (podujatie / miesto / kanál…).
Route::post('messages', [PublicMessageController::class, 'store'])
    ->name('public.messages.store')
    ->middleware('throttle:messages');

// Beacon pri kliknutí na odkaz mimo portál — nechá hodnotu prednostne overiť.
// Neposiela sa žiadna adresa, len typ a id záznamu (viď controller).
Route::post('link-reports', [BrokenLinkReportController::class, 'store'])
    ->name('public.link-reports.store')
    ->middleware('throttle:public-write');

// Prihlásenie / odhlásenie prihláseného používateľa na workshop podujatia.
Route::middleware('auth:sanctum')->group(function () {
    Route::post('events/{event}/workshops/{type}', [PublicWorkshopRegistrationController::class, 'store'])
        ->name('public.events.workshops.store');
    Route::delete('events/{event}/workshops/{type}', [PublicWorkshopRegistrationController::class, 'destroy'])
        ->name('public.events.workshops.destroy');

    // Samoobslužné zrušenie vlastnej registrácie na podujatie.
    Route::delete('events/{event}/registration', [PublicTicketController::class, 'cancelOwn'])
        ->name('public.events.registration.destroy');

    // „Prihlásiť sa" z hlascirkvi.sk — rezervácia zdarma alebo záujem,
    // s e-mailom organizátorovi (EventSignup). Posiela e-maily, preto limit.
    Route::post('events/{event}/signup', [PublicEventSignupController::class, 'store'])
        ->name('public.events.signup.store')
        ->middleware('throttle:public-write');
});
// Potvrdenie účasti účastníkom z e-mailu (chránené tokenom, bez prihlásenia).
Route::get('rsvp/{token}', [PublicAttendeeRsvpController::class, 'show'])->name('public.rsvp.show');
Route::post('rsvp/{token}/confirm', [PublicAttendeeRsvpController::class, 'confirm'])
    ->name('public.rsvp.confirm')
    ->middleware('throttle:public-write');
Route::post('rsvp/{token}/decline', [PublicAttendeeRsvpController::class, 'decline'])
    ->name('public.rsvp.decline')
    ->middleware('throttle:public-write');

// Otázky z publika. Adresa `/q/{token}` sa premieta na plátno a ľudia si ju
// prepisujú rukou, preto je taká krátka; token v nej je autorizáciou (rovnaká
// konvencia ako RSVP vyššie). Vkladá anonym bez účtu — ochrana je vrstvená,
// popis je v App\Services\Questions\QuestionSubmitter.
Route::get('q/{token}', [PublicQuestionBoardController::class, 'show'])
    ->name('public.questions.show');
// Polling namiesto websocketu: hosting nemá shell ani démona (fronta beží cez
// webcron), takže trvalé spojenie nemá kto obsluhovať. Limit je vyšší než
// `public-write`, lebo v sále sa každých pár sekúnd pýta celá miestnosť.
Route::get('q/{token}/stream', [PublicQuestionBoardController::class, 'stream'])
    ->name('public.questions.stream')
    ->middleware('throttle:120,1');
Route::post('q/{token}/questions', [PublicQuestionController::class, 'store'])
    ->name('public.questions.store')
    ->middleware('throttle:questions');
Route::post('q/{token}/questions/{question}/vote', [PublicQuestionController::class, 'vote'])
    ->name('public.questions.vote')
    ->middleware('throttle:public-write');
Route::delete('q/{token}/questions/{question}/vote', [PublicQuestionController::class, 'unvote'])
    ->name('public.questions.unvote')
    ->middleware('throttle:public-write');
// Snímka na plátno. Prípona je súčasťou cesty, aby prehliadač aj PowerPoint
// poznali typ už podľa adresy — rovnako ako pri `calendar.ics`.
Route::get('q/{token}/slide.png', [PublicQuestionSlideController::class, 'png'])
    ->name('public.questions.slide.png')
    ->middleware('throttle:render');
// Samotný QR kód do rohu premietacej steny. Vlastný endpoint, lebo zmenšená
// snímka by v tej veľkosti bola nenaskenovateľná miniatúra.
Route::get('q/{token}/qr.png', [PublicQuestionSlideController::class, 'qr'])
    ->name('public.questions.qr')
    ->middleware('throttle:render');
Route::get('q/{token}/slide.pptx', [PublicQuestionSlideController::class, 'pptx'])
    ->name('public.questions.slide.pptx')
    ->middleware('throttle:render');

// Skener pre dobrovoľníkov pri vchode (CheckinLink). Token v adrese je
// autorizácia, rovnako ako pri `/q/{token}` vyššie. Limit sken pokryje aj
// rýchly rad pri dverách a prehratie offline fronty, hádanie tokenov nie.
Route::get('checkin/{token}', [PublicCheckinLinkController::class, 'show'])
    ->name('public.checkin.show')
    ->middleware('throttle:60,1');
Route::get('checkin/{token}/stats', [PublicCheckinLinkController::class, 'stats'])
    ->name('public.checkin.stats')
    ->middleware('throttle:60,1');
Route::post('checkin/{token}/scan', [PublicCheckinLinkController::class, 'scan'])
    ->name('public.checkin.scan')
    ->middleware('throttle:120,1');

// Pozvánka do tímu kanála z e-mailu. Detail je verejný (autorizuje token
// v odkaze), prijatie vyžaduje prihlásený účet s rovnakou adresou.
Route::get('invitations/{token}', [PublicCanalInvitationController::class, 'show'])
    ->name('public.invitations.show');
Route::post('invitations/{token}/accept', [PublicCanalInvitationController::class, 'accept'])
    ->name('public.invitations.accept')
    ->middleware(['auth:sanctum', 'throttle:public-write']);

// Odhlásenie nevyžiadaných e-mailov (oslovenie po akcii) jedným klikom.
Route::match(['get', 'post'], 'email/unsubscribe', PublicEmailUnsubscribeController::class)
    ->name('public.email.unsubscribe')
    ->middleware(['signed', 'throttle:public-write']);

// Prevzatie kanála (CanalClaims). Žiadosť podáva prihlásený používateľ;
// potvrdenie a námietku autorizuje token z e-mailu, prihlásenie netreba.
Route::post('canals/{canal}/claims', [PublicCanalClaimController::class, 'store'])
    ->name('public.canal-claims.store')
    ->middleware(['auth:sanctum', 'throttle:public-write']);
Route::get('canal-claims/contest/{token}', [PublicCanalClaimController::class, 'contestShow'])
    ->name('public.canal-claims.contest.show');
Route::post('canal-claims/contest/{token}', [PublicCanalClaimController::class, 'contest'])
    ->name('public.canal-claims.contest')
    ->middleware('throttle:public-write');
Route::get('canal-claims/{token}', [PublicCanalClaimController::class, 'show'])
    ->name('public.canal-claims.show');
Route::post('canal-claims/{token}/confirm', [PublicCanalClaimController::class, 'confirm'])
    ->name('public.canal-claims.confirm')
    ->middleware('throttle:public-write');

Route::get('tickets/{uuid}', [PublicTicketController::class, 'show'])->name('public.tickets.show');
Route::get('tickets/{uuid}/qr', [PublicTicketQrController::class, 'show'])->name('public.tickets.qr');
Route::get('admissions/{uuid}/qr', [PublicAdmissionQrController::class, 'show'])->name('public.admissions.qr');
// Dodatočná úprava odpovedí dotazníka cez odkaz z e-mailu (stačí uuid, ako pri zobrazení lístka).
Route::put('tickets/{uuid}/answers', [PublicTicketAnswerController::class, 'updateTicket'])
    ->name('public.tickets.answers')
    ->middleware('throttle:public-write');
Route::put('admissions/{uuid}/answers', [PublicTicketAnswerController::class, 'updateAdmission'])
    ->name('public.admissions.answers')
    ->middleware('throttle:public-write');
// Započítanie zobrazenia detailu — front ho posiela až po pár sekundách
// viditeľnej stránky, GET detailu sám nič nepočíta (pozri Public\ViewController).
Route::post('{resource}/{id}/view', PublicViewController::class)
    ->whereIn('resource', ['events', 'venues', 'canals'])
    ->whereNumber('id')
    ->name('public.views.store')
    ->middleware('throttle:views');
// Osoby, ktoré na podujatiach pôsobia (nie používatelia).
Route::get('persons', [PublicPersonController::class, 'index'])->name('public.persons.index');
Route::get('persons/{slug}', [PublicPersonController::class, 'show'])->name('public.persons.show');
Route::post('auth/magic-link', [MagicLinkController::class, 'send'])
    ->middleware('throttle:public-write')
    ->name('auth.magic-link.send');
Route::post('auth/magic-link/consume', [MagicLinkController::class, 'consume'])
    ->middleware('throttle:public-write')
    ->name('auth.magic-link.consume');

Route::post('municipalities/{slug}/subscription', [MunicipalitySubscriptionController::class, 'store'])
    ->middleware('throttle:public-write')
    ->name('public.municipalities.subscription.store');

Route::post('public/tips', [TipController::class, 'store'])
    ->middleware('throttle:public-write')
    ->name('public.tips.store');

Route::get('canals/directory', [PublicCanalController::class, 'directory'])->name('public.canals.directory');
Route::get('venues/directory', [PublicVenueController::class, 'directory'])->name('public.venues.directory');
Route::get('canals/{id}/persons', [PublicPersonController::class, 'forCanal'])
    ->whereNumber('id')->name('public.canals.persons');
Route::get('venues/{id}', [PublicVenueController::class, 'show'])->name('public.venues.show');
Route::get('venues/{id}/events', [PublicVenueController::class, 'events'])->name('public.venues.events');
Route::get('venues/{id}/files', [PublicVenueController::class, 'files'])->name('public.venues.files');

Route::get('canals/{id}/events', [PublicCanalController::class, 'events'])->name('public.canals.events');
Route::get('canals/{id}/notices', [PublicCanalController::class, 'notices'])->name('public.canals.notices');
Route::get('canals/{id}/calendar.ics', [PublicCanalController::class, 'calendar'])->whereNumber('id')->name('public.canals.calendar');
Route::get('canals/{id}/qr.svg', [PublicCanalController::class, 'qrSvg'])->whereNumber('id')->name('public.canals.qr.svg');
Route::get('payment/qr.svg', [PaymentQrController::class, 'svg'])->name('public.payment.qr.svg');
Route::post('events/{event}/attendance', [PublicEventAttendanceController::class, 'store'])
    ->name('public.events.attendance.store')
    ->middleware('throttle:public-write');
Route::delete('events/{event}/attendance/{interest}', [PublicEventAttendanceController::class, 'destroy'])
    ->whereNumber('interest')
    ->name('public.events.attendance.destroy')
    ->middleware('throttle:public-write');
Route::post('events/{event}/feedback', [PublicNoticeFeedbackController::class, 'store'])
    ->name('public.events.feedback.store')
    ->middleware('throttle:public-write');
Route::post('push-subscriptions', [PublicPushSubscriptionController::class, 'store'])
    ->name('public.push.store')
    ->middleware('throttle:public-write');
Route::delete('push-subscriptions', [PublicPushSubscriptionController::class, 'destroy'])
    ->name('public.push.destroy')
    ->middleware('throttle:public-write');
Route::get('canals/{id}/files', [PublicCanalController::class, 'files'])->name('public.canals.files');
Route::get('canals/{canal}/contact/verify', [PublicCanalController::class, 'verifyContact'])
    ->name('public.canals.contact.verify')
    ->middleware(['signed', 'throttle:public-write']);

// Len čítanie — verejné controllery store/update/destroy nemajú a plný
// apiResource by na ne smeroval POST/PUT/DELETE, ktoré končili 500-kou.
Route::apiResources([
    'events' => PublicEventController::class,
    'canals' => PublicCanalController::class,
], ['only' => ['index', 'show']]);

// Vlastný účet návštevníka: lístky a odbery. Zámerne mimo prefixu `dashboard`,
// ktorý patrí organizovaniu — sem sa dostane každý prihlásený bez ohľadu na to,
// či má kanál alebo rolu.
Route::middleware('auth:sanctum')->prefix('me')->name('me.')->group(function () {
    Route::get('tickets', [MeTicketController::class, 'index'])->name('tickets.index');
    Route::get('subscriptions', [MeSubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::delete('subscriptions/{subscription}', [MeSubscriptionController::class, 'destroy'])
        ->name('subscriptions.destroy');
    Route::get('home', [MeCanalFollowController::class, 'home'])->name('home');
    Route::get('recent-views', [MeRecentViewController::class, 'index'])->name('recent-views.index');
    Route::delete('recent-views/{type}/{id}', [MeRecentViewController::class, 'destroy'])
        ->whereIn('type', ['event', 'canal'])
        ->whereNumber('id')
        ->name('recent-views.destroy');
    Route::get('canals/{canal}/follow', [MeCanalFollowController::class, 'show'])->name('canals.follow.show');
    Route::post('canals/{canal}/follow', [MeCanalFollowController::class, 'store'])->name('canals.follow.store');
    Route::delete('canals/{canal}/follow', [MeCanalFollowController::class, 'destroy'])->name('canals.follow.destroy');
    Route::post('canals/{canal}/seen', [MeCanalFollowController::class, 'seen'])->name('canals.seen');
});

Route::prefix('dashboard')->name('dashboard.')->middleware('auth:sanctum')->group(function () {
    // Osoby podujatia; konkrétny kanál overuje controller.
    Route::get('persons-search', [EventPersonController::class, 'search'])
        ->name('persons.search')->middleware(['permission:event.update', 'throttle:60,1']);
    Route::middleware('permission:event.update')->prefix('events/{event}/persons')->name('events.persons.')->group(function () {
        Route::get('/', [EventPersonController::class, 'index'])->name('index');
        Route::post('/', [EventPersonController::class, 'store'])->name('store');
        Route::post('detect', [EventPersonController::class, 'detect'])->name('detect');
        Route::delete('{person}', [EventPersonController::class, 'destroy'])->name('destroy');
    });

    Route::get('{resource}/similar', ResourceSimilarityController::class)
        ->whereIn('resource', ['canals', 'venues', 'organizations'])->name('resources.similar')->middleware('throttle:60,1');

    Route::get('/', [DashboardHomeController::class, 'index'])->name('home');
    Route::get('next-actions', DashboardNextActionsController::class)->name('next-actions');
    Route::get('municipalities/all', [DashboardMunicipalityController::class, 'all']);

    // Poloha z rozpísanej adresy — spoločné pre editor miesta aj kanála. Bez
    // `permission:` middlewaru: ide o dopyt na verejný geokóder, nie o dáta
    // záznamu, takže právo k miestu ani ku kanálu tu nedáva zmysel.
    Route::post('geocode', GeocodeController::class)
        ->name('geocode')
        ->middleware('throttle:60,1');
    Route::get('canals/municipalities-overview', [DashboardCanalController::class, 'municipalitiesOverview'])
        ->name('canals.municipalities.overview')
        ->middleware('permission:canal.view');
    Route::get('canals/identity-modes', [DashboardCanalController::class, 'identityModes'])
        ->name('canals.identity-modes')
        ->middleware('permission:canal.view');

    Route::apiResource('canals', DashboardCanalController::class)
        ->only(['index', 'show'])
        ->middleware('permission:canal.view');
    Route::apiResource('canals', DashboardCanalController::class)
        ->only(['store', 'update'])
        ->middleware('permission:canal.update');
    Route::apiResource('canals', DashboardCanalController::class)
        ->only(['destroy'])
        ->middleware('permission:canal.delete');
    // Informačný list zboru → oznamy kanála. Rozbor volá OpenAI.
    Route::post('canals/{canal}/bulletin/analyze', [DashboardBulletinController::class, 'analyze'])
        ->name('canals.bulletin.analyze')
        ->middleware(['permission:event.create', 'throttle:ai']);
    Route::post('canals/{canal}/bulletin/publish', [DashboardBulletinController::class, 'publish'])
        ->name('canals.bulletin.publish')
        ->middleware('permission:event.create');
    Route::post('canals/{canal}/publish', [DashboardCanalController::class, 'publish'])
        ->name('canals.publish')
        ->middleware('permission:canal.update');
    Route::post('canals/{canal}/restore', [DashboardCanalController::class, 'restore'])
        ->name('canals.restore')
        ->middleware('permission:canal.delete');
    Route::get('canals/{canal}/events', [DashboardCanalController::class, 'events'])
        ->name('canals.events')
        ->middleware('permission:canal.view');

    // Odkaz na potvrdenie adresy kanála znova (čakajúca adresa tímu, CanalEmails::request).
    Route::post('canals/{canal}/emails/verification', [DashboardCanalController::class, 'resendEmailVerification'])
        ->name('canals.emails.verification')
        ->middleware(['permission:canal.update', 'throttle:messages']);

    // Kontakty kanála (tiché sledovanie po registrácii) — právo ako pri tíme.
    Route::get('canals/{canal}/contacts', [DashboardCanalContactController::class, 'index'])
        ->name('canals.contacts.index');
    Route::get('canals/{canal}/followers', [DashboardCanalContactController::class, 'followers'])
        ->name('canals.followers.index');
    Route::post('canals/{canal}/followers/message', [DashboardCanalContactController::class, 'message'])
        ->name('canals.followers.message')
        ->middleware('throttle:messages');
    Route::post('canals/{canal}/contacts', [DashboardCanalContactController::class, 'store'])
        ->name('canals.contacts.store')
        ->middleware('throttle:messages');
    Route::post('canals/{canal}/contacts/parse', [DashboardCanalContactController::class, 'parse'])
        ->name('canals.contacts.parse')
        ->middleware('throttle:ai');
    Route::delete('canals/{canal}/contacts/{contact?}', [DashboardCanalContactController::class, 'destroy'])
        ->whereNumber('contact')
        ->name('canals.contacts.destroy');

    // Tím kanála. Bez `permission:` middlewaru — právo je per kanál a rieši ho
    // CanalPolicy (viewTeam / manageTeam), nie globálna rola používateľa.
    Route::get('canals/{canal}/team', [DashboardCanalTeamController::class, 'index'])
        ->name('canals.team.index');
    Route::post('canals/{canal}/team/invitations', [DashboardCanalTeamController::class, 'invite'])
        ->name('canals.team.invite')
        ->middleware('throttle:messages');
    Route::post('canals/{canal}/team/invitations/{invitation}/resend', [DashboardCanalTeamController::class, 'resendInvitation'])
        ->name('canals.team.invitations.resend')
        ->middleware('throttle:messages');
    Route::delete('canals/{canal}/team/invitations/{invitation}', [DashboardCanalTeamController::class, 'destroyInvitation'])
        ->name('canals.team.invitations.destroy');
    Route::put('canals/{canal}/team/{user}/notifications', [DashboardCanalTeamController::class, 'updateNotifications'])
        ->name('canals.team.notifications');
    Route::put('canals/{canal}/team/{user}', [DashboardCanalTeamController::class, 'updateRole'])
        ->name('canals.team.update');
    Route::delete('canals/{canal}/team/{user}', [DashboardCanalTeamController::class, 'destroy'])
        ->name('canals.team.destroy');

    Route::apiResource('files', DashboardFileController::class)
        ->only(['index', 'show'])
        ->middleware('permission:file.view');
    Route::apiResource('files', DashboardFileController::class)
        ->only(['store'])
        ->middleware('permission:file.create');
    Route::apiResource('files', DashboardFileController::class)
        ->only(['update'])
        ->middleware('permission:file.update');
    Route::apiResource('files', DashboardFileController::class)
        ->only(['destroy'])
        ->middleware('permission:file.delete');
    Route::post('files/{id}/restore', [DashboardFileController::class, 'restore'])
        ->name('files.restore')
        ->middleware('permission:file.delete');
    Route::post('files/reorder', [DashboardFileController::class, 'reorder'])
        ->name('files.reorder')
        ->middleware('permission:file.update');

    Route::get('events/municipalities-overview', [DashboardEventController::class, 'municipalitiesOverview'])
        ->name('events.municipalities.overview')
        ->middleware('permission:event.view');
    Route::post('events/detect-from-text', [DashboardEventController::class, 'detectFromText'])
        ->name('events.detect-from-text')
        ->middleware(['permission:event.create', 'throttle:ai']);
    // Panel „Vyplniť pomocou AI" — jeden endpoint pre podujatie, miesto aj
    // kanál (viď AiAssistController). Autorizuje sa cez policy podľa `kind`,
    // preto tu nie je `permission:` — to by muselo poznať typ vopred.
    Route::post('ai/assist', [AiAssistController::class, 'assist'])
        ->name('ai.assist')
        ->middleware('throttle:ai');
    Route::get('ai/review/{kind}/{id}', [AiAssistController::class, 'review'])
        ->name('ai.review')
        ->whereNumber('id');
    Route::get('publish-readiness', [AiAssistController::class, 'readiness'])
        ->name('publish-readiness');

    Route::apiResource('events', DashboardEventController::class)
        ->only(['index', 'show'])
        ->middleware('permission:event.view');
    Route::apiResource('events', DashboardEventController::class)
        ->only(['store'])
        ->middleware('permission:event.create');
    Route::apiResource('events', DashboardEventController::class)
        ->only(['update'])
        ->middleware('permission:event.update');
    Route::post('events/{event}/publish', [DashboardEventController::class, 'publish'])
        ->name('events.publish')
        ->middleware('permission:event.update');
    Route::post('events/{event}/unarchive', [DashboardEventController::class, 'unarchive'])
        ->name('events.unarchive')
        ->middleware('permission:event.update');
    // Séria opakovaných termínov. Pridanie termínu je fakticky založenie
    // podujatia v tom istom kanáli, preto zdieľa právo s duplikovaním.
    Route::get('events/{event}/occurrences', [DashboardEventController::class, 'occurrences'])
        ->name('events.occurrences.index')
        ->middleware('permission:event.view');
    Route::post('events/{event}/occurrences', [DashboardEventController::class, 'addOccurrence'])
        ->name('events.occurrences.store')
        ->middleware('permission:event.create');
    Route::delete('events/{event}/series', [DashboardEventController::class, 'detachFromSeries'])
        ->name('events.series.detach')
        ->middleware('permission:event.update');

    Route::post('events/{event}/duplicate', [DashboardEventController::class, 'duplicate'])
        ->name('events.duplicate')
        ->middleware('permission:event.create');
    Route::apiResource('events', DashboardEventController::class)
        ->only(['destroy'])
        ->middleware('permission:event.delete');
    Route::post('events/{event}/restore', [DashboardEventController::class, 'restore'])
        ->name('events.restore')
        ->middleware('permission:event.delete');

    // Konfigurácia predaja lístkov pre podujatie (typy + nastavenia).
    Route::get('events/{event}/ticket-types', [DashboardTicketTypeController::class, 'index'])
        ->name('events.ticket-types.index')
        ->middleware('permission:event.view');
    Route::post('events/{event}/ticket-types', [DashboardTicketTypeController::class, 'store'])
        ->name('events.ticket-types.store')
        ->middleware('permission:event.update');
    Route::put('events/{event}/ticket-types/{type}', [DashboardTicketTypeController::class, 'update'])
        ->name('events.ticket-types.update')
        ->middleware('permission:event.update');
    Route::delete('events/{event}/ticket-types/{type}', [DashboardTicketTypeController::class, 'destroy'])
        ->name('events.ticket-types.destroy')
        ->middleware('permission:event.update');
    Route::put('events/{event}/ticketing', [DashboardTicketController::class, 'settings'])
        ->name('events.ticketing.settings')
        ->middleware('permission:event.update');

    // Dotazník k registrácii (strava, ubytovanie…). Súhrn odpovedí je čítanie
    // zoznamu prihlásených, preto `ticket.view`.
    Route::get('events/{event}/questionnaire', [DashboardEventQuestionController::class, 'index'])
        ->name('events.questionnaire.index')
        ->middleware('permission:event.view');
    Route::post('events/{event}/questionnaire', [DashboardEventQuestionController::class, 'store'])
        ->name('events.questionnaire.store')
        ->middleware('permission:event.update');
    Route::put('events/{event}/questionnaire/order', [DashboardEventQuestionController::class, 'reorder'])
        ->name('events.questionnaire.reorder')
        ->middleware('permission:event.update');
    Route::put('events/{event}/questionnaire/{question}', [DashboardEventQuestionController::class, 'update'])
        ->name('events.questionnaire.update')
        ->middleware('permission:event.update');
    Route::delete('events/{event}/questionnaire/{question}', [DashboardEventQuestionController::class, 'destroy'])
        ->name('events.questionnaire.destroy')
        ->middleware('permission:event.update');
    Route::get('events/{event}/questionnaire/summary', [DashboardEventQuestionController::class, 'summary'])
        ->name('events.questionnaire.summary')
        ->middleware('permission:ticket.view');

    // Nástenky otázok. `event.view` stačí na prezeranie, všetko ostatné (vrátane
    // moderovania) je `event.update` — schválená otázka sa objaví na plátne
    // pred sálou, takže je to publikovanie v mene organizátora.
    Route::get('events/{event}/question-boards', [DashboardQuestionController::class, 'index'])
        ->name('events.question-boards.index')
        ->middleware('permission:event.view');
    Route::post('events/{event}/question-boards', [DashboardQuestionController::class, 'store'])
        ->name('events.question-boards.store')
        ->middleware('permission:event.update');
    Route::put('question-boards/{board}', [DashboardQuestionController::class, 'update'])
        ->name('question-boards.update')
        ->middleware('permission:event.update');
    Route::post('question-boards/{board}/rotate-token', [DashboardQuestionController::class, 'rotateToken'])
        ->name('question-boards.rotate-token')
        ->middleware('permission:event.update');
    Route::get('question-boards/{board}/questions', [DashboardQuestionController::class, 'questions'])
        ->name('question-boards.questions')
        ->middleware('permission:event.view');
    Route::patch('questions/{question}', [DashboardQuestionController::class, 'updateQuestion'])
        ->name('questions.update')
        ->middleware('permission:event.update');
    Route::delete('questions/{question}', [DashboardQuestionController::class, 'destroyQuestion'])
        ->name('questions.destroy')
        ->middleware('permission:event.update');

    Route::get('events/{event}/tickets', [DashboardTicketController::class, 'index'])
        ->name('events.tickets.index')
        ->middleware('permission:ticket.view');
    Route::get('events/{event}/checkin-stats', [DashboardTicketController::class, 'checkinStats'])
        ->name('events.checkin-stats')
        ->middleware('permission:ticket.view');
    Route::get('events/{event}/attendee-stats', [DashboardTicketController::class, 'attendeeStats'])
        ->name('events.attendee-stats')
        ->middleware('permission:ticket.view');

    // Zoznam prihlásených: export a hromadný e-mail. Export má právo `ticket.view`
    // (je to čítanie zoznamu), rozposlanie `event.update` — je to komunikácia
    // v mene organizátora, na to obsluha vstupu nestačí.
    Route::get('events/{event}/attendees/export', [DashboardAttendeeController::class, 'export'])
        ->name('events.attendees.export')
        ->middleware('permission:ticket.view');
    Route::get('events/{event}/attendees/recipients', [DashboardAttendeeController::class, 'recipientCount'])
        ->name('events.attendees.recipients')
        ->middleware('permission:ticket.view');
    Route::get('events/{event}/interests', [DashboardAttendeeController::class, 'interests'])
        ->name('events.interests.index')
        ->middleware('permission:ticket.view');
    Route::delete('events/{event}/interests/{interest}', [DashboardAttendeeController::class, 'destroyInterest'])
        ->name('events.interests.destroy')
        ->middleware('permission:ticket.update');
    Route::post('events/{event}/attendees/email', [DashboardAttendeeController::class, 'email'])
        ->name('events.attendees.email')
        ->middleware(['permission:event.update', 'throttle:attendee-messages']);
    Route::get('events/{event}/attendees/messages', [DashboardAttendeeController::class, 'messages'])
        ->name('events.attendees.messages')
        ->middleware('permission:ticket.view');
    Route::post('events/{event}/attendees', [DashboardAttendeeController::class, 'store'])
        ->name('events.attendees.store')
        ->middleware('permission:ticket.update');
    Route::post('events/{event}/tickets/bulk', [DashboardAttendeeController::class, 'bulk'])
        ->name('events.tickets.bulk')
        ->middleware('permission:ticket.update');
    // Odkazy na skener pre dobrovoľníkov — púšťajú ľudí v mene organizátora,
    // preto `event.update` (policy to dorieši per podujatie).
    Route::get('events/{event}/checkin-links', [DashboardCheckinLinkController::class, 'index'])
        ->name('events.checkin-links.index')
        ->middleware('permission:event.update');
    Route::post('events/{event}/checkin-links', [DashboardCheckinLinkController::class, 'store'])
        ->name('events.checkin-links.store')
        ->middleware('permission:event.update');
    Route::delete('events/{event}/checkin-links/{link}', [DashboardCheckinLinkController::class, 'destroy'])
        ->name('events.checkin-links.destroy')
        ->middleware('permission:event.update');
    Route::post('tickets/checkin', [DashboardTicketController::class, 'checkin'])
        ->name('tickets.checkin')
        ->middleware('permission:ticket.checkin');
    Route::post('tickets/checkin/manual', [DashboardTicketController::class, 'checkinManual'])
        ->name('tickets.checkin.manual')
        ->middleware('permission:ticket.checkin');
    Route::post('tickets/checkin/undo', [DashboardTicketController::class, 'checkinUndo'])
        ->name('tickets.checkin.undo')
        ->middleware('permission:ticket.checkin');
    Route::get('tickets/{id}', [DashboardTicketController::class, 'show'])
        ->name('tickets.show')
        ->middleware('permission:ticket.view');
    Route::post('tickets/{id}', [DashboardTicketController::class, 'update'])
        ->name('tickets.update')
        ->middleware('permission:ticket.update');
    Route::put('tickets/{id}/contact', [DashboardTicketController::class, 'contact'])
        ->name('tickets.contact')
        ->middleware('permission:ticket.update');
    Route::post('tickets/{id}/refunded', [DashboardTicketController::class, 'markRefunded'])
        ->name('tickets.refunded')
        ->middleware('permission:ticket.update');
    Route::post('tickets/{id}/resend', [DashboardTicketController::class, 'resend'])
        ->name('tickets.resend')
        ->middleware('permission:ticket.update');
    Route::post('tickets/{id}/restore', [DashboardTicketController::class, 'restore'])
        ->name('tickets.restore')
        ->middleware('permission:ticket.update');
    Route::post('tickets/{id}/confirm', [DashboardTicketController::class, 'confirm'])
        ->name('tickets.confirm')
        ->middleware('permission:ticket.update');
    Route::post('tickets/{id}/paid', [DashboardTicketController::class, 'markPaid'])
        ->name('tickets.paid')
        ->middleware('permission:ticket.update');
    Route::put('tickets/{id}/answers', [DashboardTicketController::class, 'answers'])
        ->name('tickets.answers')
        ->middleware('permission:ticket.update');
    Route::delete('tickets/{id}', [DashboardTicketController::class, 'destroy'])
        ->name('tickets.destroy')
        ->middleware('permission:ticket.update');
    Route::post('admissions/{admission}/cancel', [DashboardTicketController::class, 'cancelAdmission'])
        ->name('admissions.cancel')
        ->middleware('permission:ticket.update');
    Route::post('admissions/{admission}/restore', [DashboardTicketController::class, 'restoreAdmission'])
        ->name('admissions.restore')
        ->middleware('permission:ticket.update');
    Route::delete('admissions/{admission}', [DashboardTicketController::class, 'destroyAdmission'])
        ->name('admissions.destroy')
        ->middleware('permission:ticket.update');

    // Inbox správ. Bez `permission:` middlewaru — inbox je osobný, právo drží
    // MessagePolicy podľa recipient_user_id, nie globálna rola.
    Route::get('messages', [DashboardMessageController::class, 'index'])->name('messages.index');
    Route::get('messages/unread-count', [DashboardMessageController::class, 'unreadCount'])
        ->name('messages.unread-count');
    Route::get('messages/{message}', [DashboardMessageController::class, 'show'])->name('messages.show');
    Route::post('messages/{message}/read', [DashboardMessageController::class, 'markRead'])
        ->name('messages.read');
    Route::post('messages/{message}/reply', [DashboardMessageController::class, 'reply'])
        ->name('messages.reply')
        ->middleware('throttle:messages');

    // Podpora (Správy → Podpora). Vlastné vlákna vidí každý prihlásený,
    // schránku všetkých (`all=1`) len super-admin — rieši controller.
    Route::get('support/tickets', [DashboardSupportController::class, 'index'])->name('support.index');
    Route::get('support/summary', [DashboardSupportController::class, 'summary'])->name('support.summary');
    Route::post('support/tickets', [DashboardSupportController::class, 'store'])
        ->name('support.store')
        ->middleware('throttle:support');
    Route::get('support/tickets/{supportTicket}', [DashboardSupportController::class, 'show'])->name('support.show');
    Route::post('support/tickets/{supportTicket}/messages', [DashboardSupportController::class, 'reply'])
        ->name('support.reply')
        ->middleware('throttle:support');
    Route::patch('support/tickets/{supportTicket}', [DashboardSupportController::class, 'updateStatus'])
        ->name('support.status');

    // Controller nemá store/update — celý apiResource by ich zaregistroval
    // a volanie by skončilo 500 namiesto 404.
    Route::apiResource('municipalities', DashboardMunicipalityController::class)
        ->only(['index', 'show', 'destroy']);

    Route::post('venues/detect', [DashboardVenueController::class, 'detect'])
        ->name('venues.detect')
        ->middleware(['permission:venue.create', 'throttle:ai']);
    // Alias na `dashboard/geocode` — editor miesta ho volal ešte predtým, než
    // adresu dostal aj kanál a endpoint sa osamostatnil.
    Route::post('venues/geocode', GeocodeController::class)
        ->name('venues.geocode')
        ->middleware(['permission:venue.view', 'throttle:60,1']);
    Route::get('venues/municipalities-overview', [DashboardVenueController::class, 'municipalitiesOverview'])
        ->name('venues.municipalities.overview')
        ->middleware('permission:venue.view');
    Route::apiResource('venues', DashboardVenueController::class)
        ->only(['index', 'show'])
        ->middleware('permission:venue.view');
    Route::apiResource('venues', DashboardVenueController::class)
        ->only(['store'])
        ->middleware('permission:venue.create');
    Route::apiResource('venues', DashboardVenueController::class)
        ->only(['update'])
        ->middleware('permission:venue.update');
    Route::apiResource('venues', DashboardVenueController::class)
        ->only(['destroy'])
        ->middleware('permission:venue.delete');
    Route::post('venues/{venue}/publish', [DashboardVenueController::class, 'publish'])
        ->name('venues.publish')
        ->middleware('permission:venue.update');
    Route::post('venues/{venue}/restore', [DashboardVenueController::class, 'restore'])
        ->name('venues.restore')
        ->middleware('permission:venue.delete');
    Route::get('venues/{venue}/events', [DashboardVenueController::class, 'events'])
        ->name('venues.events')
        ->middleware('permission:venue.view');
    Route::apiResource('users', DashboardUserController::class);
    Route::post('users/{user}/restore', [DashboardUserController::class, 'restore'])->name('users.restore');
    Route::post('users/active-canal', [DashboardUserController::class, 'setActiveCanal']);

    // Musí byť pred apiResource, inak by `{organization}` pohltilo `lookup-ico`.
    Route::post('organizations/lookup-ico', [DashboardOrganizationController::class, 'lookupIco'])
        ->name('organizations.lookup-ico')
        ->middleware(['permission:organization.create', 'throttle:6,1']);
    Route::apiResource('organizations', DashboardOrganizationController::class)
        ->only(['index', 'show'])
        ->middleware('permission:organization.view');
    Route::apiResource('organizations', DashboardOrganizationController::class)
        ->only(['store'])
        ->middleware('permission:organization.create');
    Route::apiResource('organizations', DashboardOrganizationController::class)
        ->only(['update'])
        ->middleware('permission:organization.update');
    Route::apiResource('organizations', DashboardOrganizationController::class)
        ->only(['destroy'])
        ->middleware('permission:organization.delete');
    Route::post('organizations/{organization}/restore', [DashboardOrganizationController::class, 'restore'])
        ->name('organizations.restore')
        ->middleware('permission:organization.delete');
    // Väzba firma ↔ kanál. Členov nespravuje organizácia, ale tím kanála
    // (`canals/{canal}/team`) — rola platí vždy len v konkrétnom kanáli.
    Route::post('organizations/{organization}/canals', [DashboardOrganizationController::class, 'attachCanal'])
        ->name('organizations.canals.store')
        ->middleware('permission:organization.update');
    Route::delete('organizations/{organization}/canals/{canal}', [DashboardOrganizationController::class, 'detachCanal'])
        ->name('organizations.canals.destroy')
        ->middleware('permission:organization.update');

    Route::get('roles', [DashboardRoleController::class, 'roles'])->name('roles.index');
    Route::get('permissions', [DashboardRoleController::class, 'permissions'])->name('permissions.index');
    Route::put('users/{user}/roles', [DashboardRoleController::class, 'syncUserRoles'])->name('users.roles.sync');
});

Route::prefix('admin')->name('admin.')->middleware(['auth:sanctum', 'role:super-admin'])->group(function () {
    Route::get('{resource}/similar', ResourceSimilarityController::class)
        ->whereIn('resource', ['canals', 'venues', 'organizations'])->name('resources.similar')->middleware('throttle:60,1');
    Route::post('{resource}/{id}/merge', ResourceMergeController::class)
        ->whereIn('resource', ['canals', 'venues'])->whereNumber('id')->name('resources.merge');

    Route::get('/', [AdminDashboardController::class, 'index'])->name('home');
    Route::get('persons-search', [EventPersonController::class, 'search'])->name('persons.search');
    Route::prefix('events/{event}/persons')->name('events.persons.')->group(function () {
        Route::get('/', [EventPersonController::class, 'index'])->name('index');
        Route::post('/', [EventPersonController::class, 'store'])->name('store');
        Route::post('detect', [EventPersonController::class, 'detect'])->name('detect');
        Route::delete('{person}', [EventPersonController::class, 'destroy'])->name('destroy');
    });
    Route::get('persons/duplicates', [AdminPersonController::class, 'duplicates'])->name('persons.duplicates');
    Route::get('persons/settings', [AdminPersonController::class, 'settings'])->name('persons.settings.show');
    Route::put('persons/settings', [AdminPersonController::class, 'updateSettings'])->name('persons.settings.update');
    Route::post('persons/{person}/merge', [AdminPersonController::class, 'merge'])->name('persons.merge');
    Route::get('persons', [AdminPersonController::class, 'index'])->name('persons.index');
    Route::post('persons', [AdminPersonController::class, 'store'])->name('persons.store');
    Route::get('persons/{person}', [AdminPersonController::class, 'show'])->whereNumber('person')->name('persons.show');
    Route::put('persons/{person}', [AdminPersonController::class, 'update'])->whereNumber('person')->name('persons.update');
    Route::delete('persons/{person}', [AdminPersonController::class, 'destroy'])->whereNumber('person')->name('persons.destroy');
    Route::get('municipalities/all', [AdminMunicipalityController::class, 'all']);
    Route::post('geocode', GeocodeController::class)
        ->name('geocode')
        ->middleware('throttle:60,1');
    // Podklad na rozšírenie číselníka štítkov (číselník sám je v TagSeeder-i).
    Route::get('canal-claims', [AdminCanalClaimController::class, 'index'])->name('canal-claims.index');
    Route::post('canal-claims/{claim}/approve', [AdminCanalClaimController::class, 'approve'])->name('canal-claims.approve');
    Route::post('canal-claims/{claim}/reject', [AdminCanalClaimController::class, 'reject'])->name('canal-claims.reject');
    Route::post('canal-claims/{claim}/resolve', [AdminCanalClaimController::class, 'resolve'])->name('canal-claims.resolve');
    Route::get('tag-suggestions', [AdminTagSuggestionController::class, 'index'])->name('tag-suggestions.index');
    Route::patch('tag-suggestions/{tagSuggestion}', [AdminTagSuggestionController::class, 'update'])->name('tag-suggestions.update');
    // Spotreba OpenAI — prehľad; limity a vypínače len pre AI vyhľadávanie.
    Route::get('ai-usage', [AdminAiUsageController::class, 'index'])->name('ai-usage.index');
    Route::get('ai-usage/limits', [AdminAiLimitsController::class, 'show'])->name('ai-usage.limits.show');
    Route::put('ai-usage/limits', [AdminAiLimitsController::class, 'update'])->name('ai-usage.limits.update');
    // Weby organizácií, z ktorých sa na kliknutie načítajú oznamy.
    Route::get('notice-sources/assessments', [AdminNoticeSourceController::class, 'assessments'])
        ->name('notice-sources.assessments');
    Route::apiResource('notice-sources', AdminNoticeSourceController::class)
        ->only(['index', 'store', 'show', 'update', 'destroy']);
    Route::post('notice-sources/{notice_source}/approve', [AdminNoticeSourceController::class, 'approve'])
        ->name('notice-sources.approve');
    Route::post('notice-sources/{notice_source}/pause', [AdminNoticeSourceController::class, 'pause'])
        ->name('notice-sources.pause');
    Route::post('notice-sources/{notice_source}/load', [AdminNoticeSourceController::class, 'load'])
        ->name('notice-sources.load')
        ->middleware('throttle:ai');
    // Dohľad nad kontaktmi kanálov (CanalContacts).
    Route::get('contacts', [AdminCanalContactController::class, 'index'])->name('contacts.index');
    Route::post('contacts/lookup', [AdminCanalContactController::class, 'lookup'])->name('contacts.lookup');
    Route::post('contacts/forget', [AdminCanalContactController::class, 'forget'])->name('contacts.forget');
    Route::put('contacts/{canal}', [AdminCanalContactController::class, 'block'])->name('contacts.block');
    Route::delete('contacts/{canal}', [AdminCanalContactController::class, 'destroy'])->name('contacts.destroy');
    // Denník udalostí — maily, prihlásenia, importy, cron. Len čítanie.
    Route::get('system-logs', [AdminSystemLogController::class, 'index'])->name('system-logs.index');
    // Všetky vstupenky/rezervácie a otázky z publika naprieč podujatiami. Len čítanie.
    Route::get('tickets', [AdminTicketController::class, 'index'])->name('tickets.index');
    Route::get('questions', [AdminQuestionController::class, 'index'])->name('questions.index');
    Route::get('canals/municipalities-overview', [AdminCanalController::class, 'municipalitiesOverview'])
        ->name('canals.municipalities.overview')
        ->middleware('permission:canal.view');
    Route::get('canals/identity-modes', [AdminCanalController::class, 'identityModes'])
        ->name('canals.identity-modes')
        ->middleware('permission:canal.view');
    Route::get('files', [AdminFileController::class, 'index'])
        ->name('files.index');
    Route::delete('files/{id}', [AdminFileController::class, 'destroy'])
        ->name('files.destroy')
        ->middleware('permission:file.delete');
    Route::delete('files/{id}/force', [AdminFileController::class, 'forceDestroy'])
        ->name('files.force-destroy')
        ->middleware('permission:file.delete');
    Route::post('files/{id}/restore', [AdminFileController::class, 'restore'])
        ->name('files.restore')
        ->middleware('permission:file.delete');

    Route::apiResource('canals', AdminCanalController::class)
        ->only(['index', 'show'])
        ->middleware('permission:canal.view');
    Route::apiResource('canals', AdminCanalController::class)
        ->only(['store', 'update'])
        ->middleware('permission:canal.update');
    // Informačný list zboru → oznamy kanála. Rozbor volá OpenAI.
    Route::post('canals/{canal}/bulletin/analyze', [DashboardBulletinController::class, 'analyze'])
        ->name('canals.bulletin.analyze')
        ->middleware('throttle:ai');
    Route::post('canals/{canal}/bulletin/publish', [DashboardBulletinController::class, 'publish'])
        ->name('canals.bulletin.publish');
    Route::post('canals/{canal}/publish', [AdminCanalController::class, 'publish'])
        ->name('canals.publish')
        ->middleware('permission:canal.update');
    Route::post('canals/{canal}/restore', [AdminCanalController::class, 'restore'])
        ->name('canals.restore')
        ->middleware('permission:canal.delete');
    Route::get('canals/{canal}/events', [AdminCanalController::class, 'events'])
        ->name('canals.events')
        ->middleware('permission:canal.view');
    // Údaje a časová os (denník, AI, doplnenie) pre detail v administrácii.
    Route::get('canals/{canal}/insights', [AdminRecordInsightsController::class, 'canal'])
        ->name('canals.insights')
        ->middleware('permission:canal.view');
    Route::get('venues/{venue}/insights', [AdminRecordInsightsController::class, 'venue'])
        ->name('venues.insights')
        ->middleware('permission:venue.view');
    // Doplnenie údajov (profil, poloha, e-mail) — stav a ručné spustenie.
    Route::get('canals/{canal}/lookups', [AdminCanalLookupController::class, 'show'])
        ->name('canals.lookups.show')
        ->middleware('permission:canal.view');
    Route::post('canals/{canal}/lookups/{kind}', [AdminCanalLookupController::class, 'run'])
        ->name('canals.lookups.run')
        ->whereIn('kind', ManualLookups::KINDS)
        ->middleware(['permission:canal.update', 'throttle:10,1']);

    Route::get('events/municipalities-overview', [AdminEventController::class, 'municipalitiesOverview'])
        ->name('events.municipalities.overview')
        ->middleware('permission:event.view');
    // Ten istý panel v admin scope — ten istý controller. Kým mal admin
    // vlastnú kópiu `improveText`, mala iné limity validácie než dashboardová
    // a nikto o tom nevedel, kým to nezačalo rôzne padať.
    Route::post('ai/assist', [AiAssistController::class, 'assist'])
        ->name('ai.assist')
        ->middleware('throttle:ai');
    Route::get('ai/review/{kind}/{id}', [AiAssistController::class, 'review'])
        ->name('ai.review')
        ->whereNumber('id');
    Route::get('publish-readiness', [AiAssistController::class, 'readiness'])
        ->name('publish-readiness');

    Route::apiResource('events', AdminEventController::class)
        ->only(['index', 'show'])
        ->middleware('permission:event.view');
    Route::apiResource('events', AdminEventController::class)
        ->only(['store'])
        ->middleware('permission:event.create');
    Route::apiResource('events', AdminEventController::class)
        ->only(['update'])
        ->middleware('permission:event.update');
    Route::post('events/{event}/publish', [AdminEventController::class, 'publish'])
        ->name('events.publish')
        ->middleware('permission:event.update');
    Route::post('events/{event}/unarchive', [AdminEventController::class, 'unarchive'])
        ->name('events.unarchive')
        ->middleware('permission:event.update');
    Route::post('events/{event}/duplicate', [AdminEventController::class, 'duplicate'])
        ->name('events.duplicate')
        ->middleware('permission:event.create');
    Route::post('events/{event}/restore', [AdminEventController::class, 'restore'])
        ->name('events.restore')
        ->middleware('permission:event.delete');

    Route::post('tools/import-events', [AdminToolsController::class, 'runImportEvents'])->name('tools.import-events');
    Route::get('tools/import-events/runs/{runId}', [AdminToolsController::class, 'importRunStatus'])->name('tools.import-events.status');
    Route::post('tools/ai-detector', [AdminToolsController::class, 'runAiDetector'])
        ->name('tools.ai-detector')
        ->middleware('throttle:ai');
    Route::post('tools/archive-events', [AdminToolsController::class, 'runArchiveEvents'])->name('tools.archive-events');
    // Zlúčenie duplicít maže podujatie, preto vlastné právo — zvyšok nástrojov
    // len prepisuje obsah.
    Route::post('tools/merge-duplicates', [AdminToolsController::class, 'runMergeDuplicates'])
        ->name('tools.merge-duplicates')
        ->middleware('permission:event.delete');

    Route::apiResource('users', AdminUserController::class)
        ->only(['index', 'show'])
        ->middleware('permission:user.view');
    Route::apiResource('users', AdminUserController::class)
        ->only(['update'])
        ->middleware('permission:user.update');
    Route::apiResource('users', AdminUserController::class)
        ->only(['destroy'])
        ->middleware('permission:user.delete');
    // Prihlásenie do cudzieho účtu (návrat: DELETE /impersonation).
    Route::post('users/{user}/impersonate', [AdminImpersonationController::class, 'store'])
        ->name('users.impersonate')
        ->middleware('permission:user.update');
    Route::post('users/{user}/restore', [AdminUserController::class, 'restore'])
        ->name('users.restore')
        ->middleware('permission:user.delete');
    // Musí byť pred apiResource, inak by `{organization}` pohltilo `lookup-ico`.
    Route::post('organizations/lookup-ico', [AdminOrganizationController::class, 'lookupIco'])
        ->name('organizations.lookup-ico')
        ->middleware(['permission:organization.create', 'throttle:6,1']);
    Route::apiResource('organizations', AdminOrganizationController::class)
        ->only(['index', 'show'])
        ->middleware('permission:organization.view');
    Route::apiResource('organizations', AdminOrganizationController::class)
        ->only(['store'])
        ->middleware('permission:organization.create');
    Route::apiResource('organizations', AdminOrganizationController::class)
        ->only(['update'])
        ->middleware('permission:organization.update');
    Route::apiResource('organizations', AdminOrganizationController::class)
        ->only(['destroy'])
        ->middleware('permission:organization.delete');
    Route::post('organizations/{organization}/restore', [AdminOrganizationController::class, 'restore'])
        ->name('organizations.restore')
        ->middleware('permission:organization.delete');
    // Väzba firma ↔ kanál; členov spravuje tím kanála, nie organizácia.
    Route::post('organizations/{organization}/canals', [AdminOrganizationController::class, 'attachCanal'])
        ->name('organizations.canals.store')
        ->middleware('permission:organization.update');
    Route::delete('organizations/{organization}/canals/{canal}', [AdminOrganizationController::class, 'detachCanal'])
        ->name('organizations.canals.destroy')
        ->middleware('permission:organization.update');

    Route::middleware('role:super-admin')->group(function () {
        Route::get('roles', [AdminRoleController::class, 'roles'])->name('roles.index');
        Route::get('permissions', [AdminRoleController::class, 'permissions'])->name('permissions.index');
        Route::put('users/{user}/roles', [AdminRoleController::class, 'syncUserRoles'])->name('users.roles.sync');
    });

    // Controller má len index/show (a `all` vyššie) — ostatné akcie neexistujú.
    Route::apiResource('municipalities', AdminMunicipalityController::class)
        ->only(['index', 'show']);

    // Oznamy a bannery verejného layoutu — celá skupina je za `role:super-admin`.
    Route::apiResource('announcements', AdminAnnouncementController::class);

    Route::post('venues/detect', [AdminVenueController::class, 'detect'])
        ->name('venues.detect')
        ->middleware(['permission:venue.create', 'throttle:ai']);
    Route::post('venues/geocode', GeocodeController::class)
        ->name('venues.geocode')
        ->middleware(['permission:venue.view', 'throttle:60,1']);
    Route::get('venues/municipalities-overview', [AdminVenueController::class, 'municipalitiesOverview'])
        ->name('venues.municipalities.overview')
        ->middleware('permission:venue.view');
    Route::apiResource('venues', AdminVenueController::class)
        ->only(['index', 'show'])
        ->middleware('permission:venue.view');
    // Admin UI má /admin/venues/:id/edit už dávno, zapisovacie routy mu ale
    // chýbali — front preto tajne posielal na /dashboard/venues, kde admin na
    // cudzom mieste narazil na vlastníctvo cez kanál.
    Route::apiResource('venues', AdminVenueController::class)
        ->only(['store'])
        ->middleware('permission:venue.create');
    Route::apiResource('venues', AdminVenueController::class)
        ->only(['update'])
        ->middleware('permission:venue.update');
    Route::apiResource('venues', AdminVenueController::class)
        ->only(['destroy'])
        ->middleware('permission:venue.delete');
    Route::post('venues/{venue}/publish', [AdminVenueController::class, 'publish'])
        ->name('venues.publish')
        ->middleware('permission:venue.update');
    Route::post('venues/{venue}/restore', [AdminVenueController::class, 'restore'])
        ->name('venues.restore')
        ->middleware('permission:venue.delete');
    Route::get('venues/{venue}/events', [AdminVenueController::class, 'events'])
        ->name('venues.events')
        ->middleware('permission:venue.view');
});

// Webhooky z Accountu. Autentizáciu rieši HMAC podpis v hlavičke, nie session —
// volá ich server Accountu, nie prehliadač.
Route::post('webhooks/account', AccountWebhookController::class)
    ->middleware('throttle:ops')
    ->name('webhooks.account');

// Po-deploy vyčistenie cache. Hosting nemá shell, preto sa spúšťa cez URL —
// rovnako ako webcron chránené tokenom z CRON_SECRET.
//
// Pozor: zámerne tu nie je queue:work. Ten beží ako blokujúci daemon a v HTTP
// requeste by držal PHP worker až do timeoutu.
Route::get('artisan/run', function (Request $request) {
    if (! CronToken::isValid($request->query('token'))) {
        abort(403);
    }

    Artisan::call('optimize:clear');

    return response()->json(['status' => 'ok', 'output' => Artisan::output()]);
})->middleware('throttle:ops')->name('artisan.run');
