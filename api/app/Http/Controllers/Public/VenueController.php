<?php

namespace App\Http\Controllers\Public;

use App\Enums\ModelStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\FileResource;
use App\Models\Event;
use App\Models\Venue;
use App\Repositories\Contracts\VenueRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VenueController extends Controller
{
    public function __construct(protected VenueRepository $venueRepository) {}

    /**
     * Verejný adresár miest (`/miesta`) — stránkovaný výpis publikovaných miest
     * s vyhľadávaním a počtom nadchádzajúcich podujatí.
     */
    public function directory(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $perPage = min(max((int) $request->query('per_page', 24), 6), 48);
        $now = now();

        $query = Venue::query()
            ->where('status', ModelStatus::Published->value)
            ->where(fn ($sub) => $sub->whereNull('category')->orWhere('category', '!=', 'fallback'))
            ->with(['municipality:id,shortname,fullname', 'files'])
            ->withCount([
                'events as upcoming_events_count' => fn ($e) => $e->regular()
                    ->where('status', ModelStatus::Published->value)
                    ->where(fn ($w) => $w->where('end_at', '>=', $now)->orWhere(fn ($s) => $s->whereNull('end_at')->where('start_at', '>=', $now))),
            ]);

        if ($q !== '') {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(function ($sub) use ($like) {
                $sub->where('name', 'like', $like)
                    ->orWhere('street', 'like', $like)
                    ->orWhereHas('municipality', fn ($m) => $m->where('shortname', 'like', $like)->orWhere('fullname', 'like', $like));
            });
        }

        $page = $query
            ->orderByDesc('upcoming_events_count')
            ->orderBy('name')
            ->paginate($perPage);

        return response()->json([
            'data' => collect($page->items())->map(fn (Venue $venue) => [
                'id' => $venue->id,
                'name' => $venue->name,
                'slug' => $venue->slug,
                'street' => $venue->street,
                'municipality_name' => $venue->municipality?->shortname,
                'image_url' => $venue->primary_image['thumb'] ?? null,
                'upcoming_events_count' => (int) ($venue->upcoming_events_count ?? 0),
            ])->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
        ]);
    }

    public function show($id)
    {
        $venue = $this->venueRepository->publicShow($id);

        if (! $venue) {
            abort(404);
        }

        // Bez obce ostala na detaile z adresy len ulica a PSČ. Tvar {id, name}
        // držíme rovnaký ako vo VenueResource — surová relácia nesie `fullname`,
        // nie `name`, a front tak má na obec jedinú cestu.
        $venue->loadMissing('municipality');

        $data = $venue->toArray();
        $data['municipality'] = $venue->municipality
            ? ['id' => $venue->municipality->id, 'name' => $venue->municipality->fullname]
            : null;
        // Kontaktovateľné len ak má miesto vlastnícky kanál s aktívnym majiteľom
        // (a návštevník ním nie je sám).
        // Kto miesto spravuje — odkaz na profil, aby sa kontakt dal nájsť aj
        // mimo tlačidla. Len verejný kanál, za ktorým stojí reálny človek:
        // nespravovaný import by sľuboval kontakt, ktorý neexistuje.
        $manager = $venue->ownerCanals()->first();
        $data['manager'] = $manager !== null && $manager->status === ModelStatus::Published && $manager->isManaged()
            ? ['id' => $manager->id, 'name' => $manager->name, 'slug' => $manager->slug]
            : null;
        $data['contactable'] = $venue->isContactableBy(auth('sanctum')->user());

        return response()->json($data);
    }

    public function files($id)
    {
        $venue = Venue::findOrFail($id);
        $files = $venue->files()->orderBy('sort_order')->orderBy('id')->get();

        return response()->json(FileResource::collection($files));
    }

    public function events($id): JsonResponse
    {
        $venue = Venue::findOrFail($id);

        // Aj archivované — pozri Public\CanalController::events(). Bez nich by
        // profil miesta nemal históriu a na skončené podujatia by z portálu
        // neviedol žiadny odkaz.
        $events = Event::where('venue_id', $venue->id)
            ->regular()
            ->whereIn('status', ModelStatus::publiclyReadableValues())
            ->with('canal:id,name')
            // Pozri Public\CanalController::events() — select + príznaky lístkov.
            ->select(['id', 'name', 'slug', 'start_at', 'end_at', 'registration_deadline_at', 'status', 'canal_id'])
            ->withTicketCtaFlags()
            ->orderByDesc('start_at')
            ->limit(100)
            ->get();

        return response()->json($events->map(fn ($ev) => [
            'id' => $ev->id,
            'name' => $ev->name,
            // Pozri Public\CanalController::events() — kanonická adresa karty.
            'slug' => $ev->slug,
            'start_at' => $ev->start_at,
            'end_at' => $ev->end_at,
            'status' => $ev->status,
            'canal_id' => $ev->canal_id,
            'canal_name' => $ev->canal?->name,
            'image_url' => $ev->thumb_image,
            // Pozri Public\CanalController::events() — dvojica pre srcset karty.
            'image_url_large' => $ev->primary_image['large'],
            // Tlačidlo lístkov na karte — viď Event::ticketCta().
            'ticket_cta' => $ev->ticketCta(),
        ]));
    }
}
