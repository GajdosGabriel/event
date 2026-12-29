<?php

namespace App\Http\Controllers\Public;

use App\Enums\FileType;
use App\Enums\ModelStatus;
use App\Enums\PersonRole;
use App\Enums\QuestionBoardPhase;
use App\Http\Controllers\Controller;
use App\Http\Resources\FileResource;
use App\Models\Canal;
use App\Models\Event;
use App\Models\File;
use App\Models\Municipality;
use App\Models\Person;
use App\Models\QuestionBoard;
use App\Repositories\Contracts\CanalRepository;
use App\Services\Calendar\IcsGenerator;
use App\Services\Canals\CanalClaims;
use App\Services\Canals\CanalContactVerifier;
use App\Services\Canals\CanalLogoFinder;
use App\Services\Notices\NoticeRsvp;
use App\Services\Tickets\QrCodeGenerator;
use App\Services\Views\RecentViewRecorder;
use App\Support\EventDateRange;
use App\Support\EventTimeframe;
use App\Support\LocalDateTime;
use App\Support\PublicUrl;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class CanalController extends Controller
{
    protected $canalRepository;

    public function __construct(CanalRepository $canalRepository)
    {
        $this->canalRepository = $canalRepository;
    }

    /** `?search=` hľadá organizátora podľa názvu (modul „Koho hľadáte"). */
    public function index(Request $request)
    {
        $search = trim((string) $request->string('search'));

        if ($search !== '') {
            return response()->json($this->canalRepository->publicSearchByName($search));
        }

        return response()->json($this->canalRepository->publicIndex());
    }

    /**
     * Verejný adresár organizátorov (`/organizatori`) — stránkovaný výpis
     * s vyhľadávaním, filtrom na zborové oznamy a počtami nadchádzajúcich akcií.
     */
    public function directory(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $municipalitySlug = trim((string) $request->query('municipality_slug', ''));
        $hasNotices = $request->boolean('has_notices');
        $perPage = min(max((int) $request->query('per_page', 24), 1), 48);
        $now = now();

        $query = Canal::query()
            ->where('status', ModelStatus::Published->value)
            ->whereNull('merged_into_id')
            ->with(['municipality:id,shortname,fullname', 'files'])
            ->withCount([
                'events as upcoming_events_count' => fn ($q) => $q->regular()
                    ->where('status', ModelStatus::Published->value)
                    ->where(fn ($w) => $w->where('end_at', '>=', $now)->orWhere(fn ($s) => $s->whereNull('end_at')->where('start_at', '>=', $now))),
                'events as notices_count' => fn ($q) => $q->notices()
                    ->where('status', ModelStatus::Published->value)
                    ->where('start_at', '>=', $now->copy()->startOfDay()),
            ]);

        if ($municipalitySlug !== '') {
            $municipality = Municipality::query()->where('slug', $municipalitySlug)->first();
            if ($municipality) {
                $ids = Municipality::cityWithDistrictIds((int) $municipality->id);
                $query->whereIn('municipality_id', $ids);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($q !== '') {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(function ($sub) use ($like) {
                $sub->where('name', 'like', $like)
                    ->orWhereHas('municipality', fn ($m) => $m->where('shortname', 'like', $like)->orWhere('fullname', 'like', $like));
            });
        }

        if ($hasNotices) {
            $query->whereHas('events', fn ($e) => $e->notices()
                ->where('status', ModelStatus::Published->value)
                ->where('start_at', '>=', $now->copy()->startOfDay()));
        }

        $page = $query
            ->orderByDesc('notices_count')
            ->orderByDesc('upcoming_events_count')
            ->orderBy('name')
            ->paginate($perPage);

        return response()->json([
            'data' => collect($page->items())->map(fn (Canal $canal) => [
                'id' => $canal->id,
                'name' => $canal->name,
                'slug' => $canal->slug,
                'municipality_name' => $canal->municipality?->shortname,
                'image_url' => $canal->primary_image['thumb'] ?? null,
                'upcoming_events_count' => (int) ($canal->upcoming_events_count ?? 0),
                'notices_count' => (int) ($canal->notices_count ?? 0),
            ])->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
        ]);
    }

    /**
     * Odkaz z e-mailu po zmene kontaktu (CanalContactVerifier). Podpis overil
     * `signed` middleware; výsledok sa ukáže na verejnej stránke kanála.
     */
    public function verifyContact(Request $request, Canal $canal, CanalContactVerifier $verifier)
    {
        $ok = $verifier->verify($canal, (string) $request->query('email'));

        return redirect()->away(
            rtrim((string) config('app.frontend_url'), '/').'/organizatori/'.$canal->id.'?kontakt='.($ok ? 'overeny' : 'neplatny'),
        );
    }

    public function show($id, Request $request, RecentViewRecorder $recentViews)
    {
        $canal = $this->canalRepository->publicShow($id);

        if (! $canal) {
            abort(404);
        }

        $recentViews->recordCanal(auth('sanctum')->user(), $canal, $request->userAgent());

        $data = $canal->toArray();
        // Kontaktovateľné len ak má kanál aktívneho majiteľa (self/admin
        // registrácia, overený e-mail) a návštevník ním nie je sám.
        $data['contactable'] = $canal->isContactableBy(auth('sanctum')->user());

        // „Spravujete tento kanál?" — len pri kanáli, ktorý nikto nespravuje
        // a nie je zberný. `claim_contact` = dá sa overiť cez kontaktnú adresu.
        $claims = app(CanalClaims::class);
        $data['claimable'] = $claims->isClaimable($canal);
        $data['claim_contact'] = $data['claimable'] && $claims->contactOf($canal) !== null;
        // Kontaktnú adresu a stav správy UI nepotrebuje — nesú ich tieto
        // príznaky; samotné stĺpce drží Canal::$hidden.

        // Obec a (publikované) miesta pre verejný detail – rovnaký tvar ako
        // v CanalResource, aby ich front vedel zobraziť.
        if ($canal->relationLoaded('municipality') && $canal->municipality) {
            $data['municipality'] = [
                'id' => $canal->municipality->id,
                'name' => $canal->municipality->fullname,
            ];
        }

        if ($canal->relationLoaded('venues')) {
            $data['venues_list'] = $canal->venues->map(fn ($v) => [
                'id' => $v->id,
                'name' => $v->name,
                'is_owner' => (bool) $v->pivot->is_owner,
            ])->values()->all();
        }

        // Logo z webu (app:canals-find-logos) je štvorec s okrajom — do
        // širokého pásu cez celú stránku sa nehodí, ide k názvu. Pás berie
        // fotku: hlavný obrázok, ak to logo nie je, inak prvú z galérie.
        $images = $canal->images()->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id')->get();
        $primary = $images->firstWhere('is_primary', true);
        $isLogo = fn ($file) => data_get($file?->meta, 'origin') === CanalLogoFinder::ORIGIN;
        $hero = $primary && ! $isLogo($primary) ? $primary : $images->first(fn ($file) => ! $isLogo($file));
        $data['logo_image'] = $primary && $isLogo($primary) ? $primary->thumb_image_url : null;
        $data['hero_image'] = $hero?->large_image_url;
        $data['gallery_count'] = $this->galleryFiles($canal)->count();

        return response()->json($data);
    }

    /** Galéria verejného profilu — súbory kanála bez loga z webu. */
    /** Živý odoberateľný iCal feed (`webcal://`) podujatí a oznamov kanála. */
    public function calendar(int $id, IcsGenerator $ics): Response
    {
        $canal = Canal::query()
            ->whereIn('status', ModelStatus::publiclyReadableValues())
            ->findOrFail($id);

        $now = now()->startOfDay();
        $events = Event::query()
            ->where('canal_id', $canal->id)
            ->where('status', ModelStatus::Published->value)
            ->whereNotNull('start_at')
            ->where(fn ($w) => $w->where('end_at', '>=', $now)->orWhere(fn ($s) => $s->whereNull('end_at')->where('start_at', '>=', $now)))
            ->with(['venue.municipality', 'canal'])
            ->orderBy('start_at')
            ->limit(200)
            ->get();

        $filename = Str::slug($canal->name ?: 'kanal-'.$canal->id).'.ics';

        return response($ics->forCanal($canal, $events), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'public, max-age=1800',
        ]);
    }

    /** QR kód verejného profilu kanála (napr. na týždennú A4 vývesku). */
    public function qrSvg(int $id, QrCodeGenerator $qrCodes): Response
    {
        $canal = Canal::query()
            ->whereIn('status', ModelStatus::publiclyReadableValues())
            ->findOrFail($id);

        $svg = $qrCodes->svgForUrl(PublicUrl::canal($canal));

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function files($id): JsonResponse
    {
        $canal = Canal::query()
            ->whereIn('status', ModelStatus::publiclyReadableValues())
            ->findOrFail($id);

        return response()->json(FileResource::collection(
            $this->galleryFiles($canal)->orderBy('sort_order')->orderBy('id')->get(),
        ));
    }

    /** @return MorphMany<File, Canal> */
    private function galleryFiles(Canal $canal)
    {
        return $canal->files()->where(fn ($q) => $q
            ->whereNull('meta->origin')
            ->orWhere('meta->origin', '<>', CanalLogoFinder::ORIGIN));
    }

    /**
     * Program zboru — nadchádzajúce, prebiehajúce a nedávno skončené oznamy
     * (posledných 7 dní, ak majú záznam, materiály alebo otázky z publika).
     */
    public function notices($id): JsonResponse
    {
        $canal = Canal::query()
            ->whereIn('status', ModelStatus::publiclyReadableValues())
            ->findOrFail($id);

        $now = now();
        $recentAfterCutoff = $now->copy()->subDays(7);

        $notices = Event::query()
            ->notices()
            ->where('events.canal_id', $canal->id)
            ->where('events.status', ModelStatus::Published->value)
            ->where(function ($query) use ($recentAfterCutoff) {
                EventTimeframe::upcoming($query, 'events');
                $query->orWhere(function ($recent) use ($recentAfterCutoff) {
                    $recent->whereNotNull('events.end_at')
                        ->where('events.end_at', '<', now())
                        ->where('events.end_at', '>=', $recentAfterCutoff)
                        ->where(function ($withValue) {
                            $withValue
                                ->whereNotNull('events.meta->notice->recording_url')
                                ->orWhereNotNull('events.meta->notice->stream_url')
                                ->orWhereHas('files', fn ($f) => $f->where('files.type', FileType::FILE->value))
                                ->orWhereHas('questionBoard', fn ($qb) => $qb->where('question_boards.questions_count', '>', 0))
                                ->orWhereHas('noticeFeedback');
                        });
                });
            })
            ->with([
                'questionBoard',
                'files' => fn ($q) => $q->where('type', FileType::FILE->value)->orderBy('sort_order')->orderBy('id'),
                'persons',
            ])
            ->withCount('noticeFeedback')
            ->orderBy('start_at')
            ->orderBy('id')
            ->limit(200)
            ->get();

        $publicConfidence = (int) config('persons.public_confidence');

        return response()->json($notices->map(function (Event $event) use ($now, $publicConfidence) {
            $streamUrl = data_get($event->meta, 'notice.stream_url') ?: ($event->website ?: null);
            $requireAttendance = (bool) data_get($event->meta, 'notice.require_attendance', false);
            $recordingUrl = data_get($event->meta, 'notice.recording_url') ?: null;
            $board = $event->questionBoard;
            $isLive = $this->isNoticeLive($event, $streamUrl, $board, $now);
            $phase = $isLive ? 'live' : (EventTimeframe::hasEnded($event) ? 'after' : 'before');
            $note = trim(html_entity_decode(strip_tags((string) $event->body), ENT_QUOTES | ENT_HTML5)) ?: null;

            $persons = $event->persons
                ->filter(fn (Person $person) => $person->ignored_at === null
                    && PersonRole::from($person->pivot->role)->isPublic()
                    && (int) $person->pivot->confidence >= $publicConfidence)
                ->sortBy(fn (Person $person) => [PersonRole::from($person->pivot->role)->priority(), $person->last_name])
                ->map(fn (Person $person) => [
                    'id' => $person->id,
                    'slug' => $person->slug,
                    'display_name' => trim(($person->prefix ? Str::finish($person->prefix, ' ') : '').$person->name.($person->suffix ? ' '.$person->suffix : '')),
                    'role_label' => mb_strlen((string) $person->pivot->role_label) <= 70 ? $person->pivot->role_label : null,
                ])
                ->values()
                ->all();

            $attachments = $event->files
                ->map(fn (File $file) => [
                    'id' => $file->id,
                    'name' => $file->name ?: $file->original_name,
                    'url' => $file->original_file_url,
                    'extension' => $file->extension,
                    'size' => $file->size,
                ])
                ->values()
                ->all();

            $hasDetail = $persons !== []
                || $attachments !== []
                || $board !== null
                || $streamUrl !== null
                || $recordingUrl !== null
                || ($note !== null && mb_strlen($note) > 180);

            return [
                'id' => $event->id,
                'slug' => $event->slug,
                'name' => $event->name,
                'start_at' => $event->start_at,
                'end_at' => $event->end_at,
                'note' => $note,
                // `meta` je skrytá — von ide len týchto pár vymenovaných kľúčov.
                'place' => data_get($event->meta, 'notice.place'),
                'category' => data_get($event->meta, 'notice.category'),
                'rsvp' => NoticeRsvp::of($event),
                'source_label' => data_get($event->meta, 'notice.source_label'),
                'source_url' => data_get($event->meta, 'notice.source_url'),
                'is_live' => $isLive,
                'phase' => $phase,
                'stream_url' => $requireAttendance ? null : $streamUrl,
                'has_stream' => $streamUrl !== null,
                'require_attendance' => $requireAttendance,
                'recording_url' => $recordingUrl,
                'question_board' => $board ? [
                    'token' => $board->token,
                    'is_open' => (bool) $board->is_open,
                    'questions_count' => (int) $board->questions_count,
                    'phase' => QuestionBoardPhase::for($event, $now)->value,
                ] : null,
                'persons' => $persons,
                'attachments' => $attachments,
                'has_detail' => $hasDetail,
                'feedback_count' => (int) ($event->notice_feedback_count ?? 0),
            ];
        }));
    }

    private function isNoticeLive(Event $event, ?string $streamUrl, ?QuestionBoard $board, CarbonInterface $now): bool
    {
        if ($event->start_at === null) {
            return false;
        }

        $startLocal = $event->start_at->copy()->setTimezone(LocalDateTime::TIMEZONE);
        $endLocal = $event->end_at?->copy()->setTimezone(LocalDateTime::TIMEZONE);
        $isAllDay = $endLocal !== null && EventDateRange::isAllDay($startLocal, $endLocal);

        if ($isAllDay && $streamUrl === null && ! ($board?->is_open)) {
            return false;
        }

        $liveFrom = $event->start_at->copy()->subMinutes(15);
        $liveUntil = $event->end_at ?? $event->start_at->copy()->addMinutes(90);

        return $now->betweenIncluded($liveFrom, $liveUntil);
    }

    /**
     * Publikované eventy organizované týmto kanálom (verejný zoznam).
     */
    public function events($id): JsonResponse
    {
        // Nepublikovaný kanál nemá verejný profil — ani jeho zoznam podujatí.
        $canal = Canal::query()
            ->whereIn('status', ModelStatus::publiclyReadableValues())
            ->findOrFail($id);

        // Aj archivované — po skončení podujatia ho tam preklopí
        // `app:events-archive-finished`, takže filter len na `published` by
        // z profilu organizátora spravil zoznam bez histórie. Zoradenie je
        // zostupné, takže nadchádzajúce ostávajú hore.
        $events = Event::where('canal_id', $canal->id)
            ->regular()
            ->whereIn('status', ModelStatus::publiclyReadableValues())
            ->with('canal')
            // Explicitný select, nie get([...]) — withExists by si inak
            // vynútil `events.*`. Uzávierku registrácie číta ticketCta().
            ->select(['id', 'name', 'slug', 'start_at', 'end_at', 'registration_deadline_at', 'status', 'canal_id'])
            ->withTicketCtaFlags()
            ->orderByDesc('start_at')
            ->limit(100)
            ->get();

        return response()->json($events->map(fn ($ev) => [
            'id' => $ev->id,
            'name' => $ev->name,
            // Slug ide von, aby karta odkazovala na kanonickú adresu
            // `/podujatia/{slug}-{id}` a nie na holé číslo.
            'slug' => $ev->slug,
            'start_at' => $ev->start_at,
            'end_at' => $ev->end_at,
            'status' => $ev->status,
            'image_url' => $ev->thumb_image,
            // Karta si z dvojice thumb/large poskladá srcset — na retina displeji
            // je 320px thumb na 160px vysokej karte viditeľne rozmazaný.
            'image_url_large' => $ev->primary_image['large'],
            // Tlačidlo lístkov na karte — viď Event::ticketCta().
            'ticket_cta' => $ev->ticketCta(),
        ]));
    }
}
