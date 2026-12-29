<?php

namespace App\Http\Resources;

use App\Enums\ModelStatus;
use App\Enums\TicketTypeKindOption;
use App\Http\Resources\Traits\HasAllowedStatuses;
use App\Http\Resources\Traits\HasAttributeCheckState;
use App\Models\Canal;
use App\Models\Venue;
use App\Support\EventDateRange;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;

class EventResource extends JsonResource
{
    use HasAllowedStatuses, HasAttributeCheckState;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // The nested canal/venue are only output as a slim shape below, but the model's
        // appended accessors would otherwise serialize their full image/pivot appends
        // (extra file/pivot queries per row). Drop those appends on the loaded relations
        // before parent serialization; real columns (id, name, address…) stay available.
        foreach (['canal', 'venue'] as $relation) {
            if ($this->resource->relationLoaded($relation)) {
                $this->resource->getRelation($relation)?->setAppends([]);
            }
        }

        $user = $request->user();
        $data = parent::toArray($request);

        $data['registration_deadline_at'] = $this->registration_deadline_at;
        $data['date_range_label'] = $this->dateRangeLabel();
        $data['date_range_days'] = $this->dateRangeDays();
        $data['status_label'] = $this->statusLabel();
        // Nefunkčné hodnoty (dnes web) — viď App\Services\Attributes.
        $data['attribute_issues'] = $this->attributeCheckState($request);

        // Séria opakovaných termínov. `series_upcoming_count` prilepí verejný
        // výpis (withCount) a počíta aj tento termín — na karte nás zaujíma,
        // koľko ich je *okrem* neho.
        $data['series_id'] = $this->series_id;

        if ($this->resource->series_id !== null && $this->resource->series_upcoming_count !== null) {
            $data['series_upcoming_count'] = max(0, (int) $this->resource->series_upcoming_count - 1);
        }

        $data['tickets_enabled'] = $this->tickets_enabled;
        // Tlačidlo lístkov na karte — druh aj text z lang, viď Event::ticketCta().
        $data['ticket_cta'] = $this->resource->ticketCta();
        $data['workshop_lock_on_start'] = (bool) $this->workshop_lock_on_start;
        $data['price_amount'] = $this->price_amount;
        $data['price_currency'] = $this->price_currency;

        if ($this->resource->relationLoaded('ticketTypes')) {
            $data['ticket_types'] = TicketTypeResource::collection($this->ticketTypes);
        }

        // Štítky sú v odpovedi len keď sú načítané — accessor v $appends by pri
        // výpise strieľal dotaz na každý riadok. Eager load robí repozitár
        // (indexEagerLoads, publicIndexQuery, publicShow).
        if ($this->resource->relationLoaded('tags')) {
            $data['tags'] = $this->tags
                ->map(fn ($tag) => [
                    'id' => $tag->id,
                    'slug' => $tag->slug,
                    'name' => $tag->name,
                    'group' => $tag->group?->value,
                    'emoji' => $tag->emoji,
                    // Kto štítok priradil. Editor podľa toho vie, ktoré štítky
                    // spravuje človek a ktoré prepočítava AI / odvodenie.
                    'source' => $tag->pivot?->source ?? 'manual',
                ])
                ->values();
        }

        $data['allowed_statuses'] = $this->allowedStatuses($request);

        // Vnútorná réžia, ktorú model drží v $hidden (views_count z HasViews,
        // zvyšok z Event::$hidden), sa vracia späť až po kontrole práv — teda
        // organizátorovi a adminovi. `meta` je medzi nimi tá citlivá: drží
        // surový text importu a odpoveď detektora s kontaktnými osobami.
        if ($user?->can('view', $this->resource)) {
            $data['views_count'] = (int) $this->views_count;
            $data['meta'] = $this->meta;
            $data['notice_stream_url'] = data_get($this->meta, 'notice.stream_url') ?: ($this->isNotice() ? ($this->website ?: null) : null);
            $data['notice_recording_url'] = data_get($this->meta, 'notice.recording_url');
            $data['notice_require_attendance'] = (bool) data_get($this->meta, 'notice.require_attendance', false);
            $data['ai_tagged_at'] = $this->ai_tagged_at;
            $data['ai_tags_hash'] = $this->ai_tags_hash;
            $data['ai_tags_attempts'] = (int) $this->ai_tags_attempts;
            $data['body_rewritten_at'] = $this->body_rewritten_at;

            // Odkiaľ zobrazenia prišli (QR, pozvánka, odkaz z panela Propagácia).
            // Len na detaile — vo výpise by to bol dotaz navyše na každý riadok.
            if ($request->route()?->getActionMethod() === 'show') {
                $data['views_by_source'] = (object) DB::table('event_view_sources')
                    ->where('event_id', $this->id)
                    ->pluck('views', 'source')
                    ->map(fn ($views) => (int) $views)
                    ->all();
            }
        }

        $isShow = $request->route()?->getActionMethod() === 'show';

        // Formulár typu lístka (TicketTypeForm) si ich berie z detailu — vo
        // výpisoch by to bol ten istý blok textov zopakovaný na každom riadku.
        if ($isShow) {
            // Možnosti „Druhu" typu lístka pre <select> — hodnoty aj popisky drží
            // backend (lang + policy), front ich len vykreslí.
            $data['ticket_type_kind_options'] = TicketTypeKindOption::options(
                TicketTypeKindOption::allowedForUser($user)
            );

            // Popisky polí formulára typu lístka — držané v lang, aby ich front
            // nemal natvrdo a preklad bol len otázka lang súboru.
            $data['ticket_type_labels'] = __('tickets.type_form');
        }

        // Nested canal/venue are exposed via the Event model's appended accessors,
        // which serialize the whole related model (all columns + their own image/pivot
        // appends). The event views only need a handful of fields, so trim to those:
        // this shrinks the payload and avoids leaking canal/venue email/body publicly.
        $data['canal'] = self::canalSummary($this->canal);
        $data['venue'] = self::venueSummary($this->venue);

        $isPublished = $this->status === ModelStatus::Published;
        $isTrashed = $this->resource->trashed();

        $data['permissions'] = [
            'view' => $user?->can('view', $this->resource) ?? false,
            'update' => $user?->can('update', $this->resource) ?? false,
            'publish' => $user?->can('publish', $this->resource) ?? false,
            'unpublish' => $user?->can('unpublish', $this->resource) ?? false,
            // Kôš je súčasť práva, nie dopočet v menu — viď VenueResource.
            'delete' => ! $isTrashed && ! $isPublished && ($user?->can('delete', $this->resource) ?? false),
            'archive' => $isPublished && ($user?->can('archive', $this->resource) ?? false),
            // Stav sa pýta vopred, nech sa policy (a jej dotaz na lístky) nespúšťa
            // na každom riadku výpisu — odomykať je čo len archivovanému.
            'unarchive' => $this->status === ModelStatus::Archived
                && ($user?->can('unarchive', $this->resource) ?? false),
            'duplicate' => $user?->can('duplicate', $this->resource) ?? false,
            'restore' => $isTrashed && ($user?->can('restore', $this->resource) ?? false),
            // These links target /dashboard, where the admin bypass does not apply.
            'view_tickets' => $user?->canInCanal((int) $this->canal_id, 'event.view') ?? false,
            'checkin' => ($user?->canInCanal((int) $this->canal_id, 'event.view') ?? false) && ($user?->hasPermissionTo('ticket.checkin') ?? false),
        ];

        // „Poslať správu" potrebuje príznak len na detaile (show) — na výpisoch
        // (index) by isContactableBy() robilo dotaz na každý riadok, preto len tu.
        if ($isShow) {
            $data['contactable'] = $this->resource->isContactableBy($user);
        }

        return $data;
    }

    /**
     * Kanál pri podujatí — len to, čo ukazuje karta a detail. Celý model by
     * verejne vyniesol kontaktný e-mail kanála aj stav jeho správy. Používa ho
     * aj verejný detail (Public\EventController::show), ktorý ide mimo resource.
     *
     * @return array<string, mixed>|null
     */
    public static function canalSummary(?Canal $canal): ?array
    {
        return $canal ? [
            'id' => $canal->id,
            'name' => $canal->name,
            'website' => $canal->website,
            // Len keď ju dotaz eager loadol (admin výpis). Bez tejto podmienky
            // by sa na každý riadok strieľal dotaz na firmu.
            'organization' => $canal->relationLoaded('organization') && $canal->organization
                ? ['id' => $canal->organization->id, 'title' => $canal->organization->title]
                : null,
        ] : null;
    }

    /**
     * Miesto pri podujatí — adresa, poloha a verejný kontakt, bez e-mailu
     * a interných stĺpcov. Viď canalSummary().
     *
     * @return array<string, mixed>|null
     */
    public static function venueSummary(?Venue $venue): ?array
    {
        return $venue ? [
            'id' => $venue->id,
            'name' => $venue->name,
            'street' => $venue->street,
            'postcode' => $venue->postcode,
            'latitude' => $venue->latitude,
            'longitude' => $venue->longitude,
            'phone' => $venue->phone,
            'website' => $venue->website,
            'opening_hours' => $venue->opening_hours,
            'transit_info' => $venue->transit_info,
        ] : null;
    }

    /** Podujatie sa dá naplánovať na neskôr — viď ModelStatus::allowedForEvent(). */
    protected function allowedStatuses(Request $request): array
    {
        return ModelStatus::allowedForEvent($request->user());
    }

    private function dateRangeLabel(): ?string
    {
        return EventDateRange::label($this->start_at, $this->end_at);
    }

    private function dateRangeDays(): ?array
    {
        if (! $this->start_at instanceof CarbonInterface) {
            return null;
        }

        $start = EventDateRange::toLocal($this->start_at);
        $end = $this->end_at instanceof CarbonInterface ? EventDateRange::toLocal($this->end_at) : null;

        if ($start === null) {
            return null;
        }

        $days = [
            'start' => $this->localizedDayName($start),
            'end' => null,
        ];

        if ($end !== null) {
            $effectiveEnd = EventDateRange::isAllDay($start, $end) && $end->format('H:i') === '00:00'
                ? $end->copy()->subMinute()
                : $end;

            if (! $start->isSameDay($effectiveEnd)) {
                $days['end'] = $this->localizedDayName($effectiveEnd);
            }
        }

        return $days;
    }

    private function localizedDayName(CarbonInterface $date): string
    {
        return [
            0 => 'Nedeľa',
            1 => 'Pondelok',
            2 => 'Utorok',
            3 => 'Streda',
            4 => 'Štvrtok',
            5 => 'Piatok',
            6 => 'Sobota',
        ][$date->dayOfWeek];
    }
}
