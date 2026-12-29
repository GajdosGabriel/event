<?php

namespace App\Models;

use App\Casts\StringLength250;
use App\Casts\Website;
use App\Contracts\HasQuestionBoard;
use App\Contracts\Messageable;
use App\Enums\AdmissionStatus;
use App\Enums\FileType;
use App\Enums\ModelStatus;
use App\Models\Traits\HasCheckedAttributes;
use App\Models\Traits\HasCommonFilters;
use App\Models\Traits\HasContentReview;
use App\Models\Traits\HasFile;
use App\Models\Traits\HasViews;
use App\Models\Traits\InteractsAsMessageable;
use App\Models\Traits\InteractsAsQuestionBoard;
use App\Models\Traits\SanitizesHtmlBody;
use App\Services\Canals\CanalTakeover;
use App\Support\EventTimeframe;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class Event extends Model implements HasQuestionBoard, Messageable
{
    use HasCheckedAttributes, HasCommonFilters, HasContentReview, HasFactory, HasFile, HasViews, InteractsAsMessageable, InteractsAsQuestionBoard, SanitizesHtmlBody, SoftDeletes;

    /** Indexy dodáva migrácia `add_fulltext_search_indexes`. */
    protected function usesFulltextSearch(): bool
    {
        return true;
    }

    protected $guarded = [];

    public const FORMAT_EVENT = 'event';

    /**
     * Oznam — položka zborového programu. Žije len na stránke svojho kanála:
     * mimo verejných výpisov, sitemapy, AI spracovania a e-mailov o zverejnení.
     */
    public const FORMAT_NOTICE = 'notice';

    public function isNotice(): bool
    {
        return ($this->attributes['format'] ?? null) === self::FORMAT_NOTICE;
    }

    /** Plnohodnotné podujatia, teda všetko okrem oznamov. */
    public function scopeRegular(Builder $query): Builder
    {
        return $query->where('events.format', self::FORMAT_EVENT);
    }

    public function scopeNotices(Builder $query): Builder
    {
        return $query->where('events.format', self::FORMAT_NOTICE);
    }

    /** Keep overview counts and their linked lists on the same predicates. */
    public function scopeNeedsAttention(Builder $query, ?string $attention, ?CarbonInterface $at = null): Builder
    {
        $at = ($at ?? now())->toImmutable();

        return match ($attention) {
            'stale_drafts' => $query->where('events.status', ModelStatus::Draft->value)
                ->where('events.created_at', '<', $at->subDays(7)),
            'past_drafts' => $query->where('events.status', ModelStatus::Draft->value)
                ->where('events.start_at', '<', $at),
            'missing_image' => $query->whereNull('events.meta->notice') // oznamy obrázok nemajú; podľa meta, lebo filter volá aj staršia migrácia
                ->where('events.status', ModelStatus::Published->value)
                ->where(fn ($q) => $q->where('events.end_at', '>=', $at)
                    ->orWhere(fn ($q) => $q->whereNull('events.end_at')->where('events.start_at', '>=', $at->startOfDay())))
                ->whereDoesntHave('files', fn ($file) => $file->where('files.type', FileType::IMAGE->value)->where('files.is_primary', true)),
            'empty_upcoming' => $query->where('events.status', ModelStatus::Published->value)
                ->whereBetween('events.start_at', [$at, $at->addDays(7)])
                ->whereHas('ticketTypes', fn ($type) => $type->where('ticket_types.is_active', true))
                ->whereDoesntHave('admissions', fn ($seat) => $seat->where('ticket_admissions.status', AdmissionStatus::Valid->value)),
            default => $query,
        };
    }

    /**
     * Vnútorná réžia, ktorá nepatrí do odpovede.
     *
     * Verejné endpointy serializujú model priamo cez toArray()
     * (Public\EventController::show) a EventResource stavia na
     * parent::toArray(), takže bez $hidden by tieto stĺpce videl každý
     * návštevník — rovnaký dôvod ako pri `views_count` v HasViews.
     *
     * `meta` je z nich najcitlivejšia: drží surový text importu
     * (`raw_text`, `imported_raw_body`) a celú odpoveď detektora vrátane
     * `ai_detector.event_payload.persons[]`, kde bývajú mená, telefóny
     * a e-maily kontaktných osôb. V UI sa nezobrazuje nikde; organizátorovi
     * a adminovi ju vracia späť EventResource po kontrole práva `view`.
     */
    protected $hidden = [
        'meta',
        'ai_tagged_at',
        'ai_tags_hash',
        'ai_tags_attempts',
        'body_rewritten_at',
        // Interná poistka app:canal-followers-notify — návštevníka nezaujíma.
        'followers_notified_at',
        // Stav rozpoznávania osôb (app:persons-detect).
        'persons_checked_at',
        'persons_hash',
        'persons_ai_at',
        // Pomocné príznaky z withTicketCtaFlags(); von ide z nich ticket_cta.
        'has_active_ticket_types',
        'has_paid_ticket_types',
        'has_any_ticket_types',
    ];

    protected $appends = ['has_primary_image', 'primary_image', 'thumb_image', 'owner', 'canal', 'venue', 'municipality', 'files', 'tickets_enabled', 'reservable'];

    protected $casts = [
        'name' => StringLength250::class,
        'website' => Website::class,
        'status' => ModelStatus::class,
        'published_at' => 'datetime',
        'followers_notified_at' => 'datetime',
        'publish_at' => 'datetime',
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'registration_deadline_at' => 'datetime',
        'reminder_sent_at' => 'datetime',
        'body_rewritten_at' => 'datetime',
        'workshop_lock_on_start' => 'boolean',
        'price_amount' => 'integer',
        'meta' => 'array',
        'additional_emails' => 'array',
        'additional_phones' => 'array',
    ];

    public function setNameAttribute($value)
    {
        $this->attributes['name'] = $value;
        $this->attributes['slug'] = Str::slug($value);
    }

    /** Osoby, ktoré na podujatí pôsobia (nie účastníci ani používatelia). */
    public function persons()
    {
        return $this->belongsToMany(Person::class, 'event_person')
            ->withPivot(['role', 'role_label', 'source', 'confidence', 'removed_at'])
            ->wherePivotNull('removed_at')
            ->withTimestamps();
    }

    public function canal()
    {
        return $this->belongsTo(Canal::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Správu k podujatiu dostane jeho vlastník — ale len pri „vlastnom" obsahu.
     * Importované podujatia (orginal_source) vlastní ten, kto ich importoval,
     * a ten nevie odpovedať za cudzieho organizátora → nekontaktovateľné.
     */
    public function messageRecipient(): ?User
    {
        if (! empty($this->orginal_source)) {
            return null;
        }

        $owner = $this->user;

        return $owner && $owner->canReceiveMessages() ? $owner : null;
    }

    /**
     * Komu sa ozveme, keď na nástenke pribudne súkromná otázka alebo podnet
     * z publika.
     *
     * Zámerne to **nie je** `messageRecipient()`, hoci otázka znie rovnako
     * („kto sa o toto podujatie stará?"). Ten pri importovanom zázname vracia
     * null a má na to dobrý dôvod: na verejnú správu určenú organizátorovi
     * nemá kto odpovedať, keď sme podujatie len prevzali z cudzieho zdroja.
     *
     * Nástenka otázok je iný prípad. Neexistuje sama od seba — vzniká až tým,
     * že ju niekto ručne zapol v dashboarde, a ten niekto sa o podujatie stará
     * bez ohľadu na to, odkiaľ sa doviezlo. S pravidlom o importe by podnet
     * „v sále je zima" na importovanom podujatí nedostal nikdy nikto, hoci
     * nástenku naň niekto vedome zapol. Presne to sa aj stalo pri prvom
     * ostrom podnete.
     *
     * Prvá voľba je vlastník podujatia; keď jeho účet e-mail prijať nemôže
     * (neoverený, zablokovaný), skúsi sa vlastník kanála — ten má na nástenku
     * práva tak či tak (QuestionBoardPolicy).
     */
    public function questionBoardRecipient(): ?User
    {
        // Explicitný dotaz namiesto `$this->user`: mimo produkcie je lenivé
        // načítanie tvrdá chyba a sem sa chodí z verejnej cesty, kde model
        // prišiel z repozitára bez relácií.
        $owner = $this->relationLoaded('user') ? $this->getRelation('user') : $this->user()->first();

        if ($owner?->canReceiveMessages()) {
            return $owner;
        }

        return User::query()
            ->whereHas('canals', fn ($query) => $query
                ->where('canals.id', (int) $this->canal_id)
                ->where('canal_user.is_owner', true))
            ->get()
            ->first(fn (User $user) => $user->canReceiveMessages());
    }

    /** Nástenka otázok na podujatí patrí samotnému podujatiu. */
    public function questionBoardEvent(): ?Event
    {
        return $this;
    }

    public function questionBoardTitle(): string
    {
        return (string) $this->name;
    }

    public function venue()
    {
        return $this->belongsTo(Venue::class);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    public function noticeFeedback(): HasMany
    {
        return $this->hasMany(NoticeFeedback::class);
    }

    /**
     * Séria opakovaných termínov, ak do nejakej patrí. `null` je bežný stav —
     * väčšina podujatí sa koná raz.
     */
    public function series(): BelongsTo
    {
        return $this->belongsTo(EventSeries::class, 'series_id');
    }

    /**
     * Všetky termíny série vrátane tohto — pre `withCount` vo výpise.
     *
     * Samostatná relácia popri `siblingOccurrences()` preto, že tá vylučuje
     * seba cez `$this->getKey()`, a to pri počítaní nad dotazom (bez inštancie)
     * nefunguje. Volajúci si od počtu odpočíta jednotku.
     */
    public function seriesEvents(): HasMany
    {
        return $this->hasMany(Event::class, 'series_id', 'series_id')
            ->whereNotNull('series_id');
    }

    /**
     * Ostatné termíny tej istej série (bez tohto). Prázdna kolekcia aj vtedy,
     * keď podujatie sériu nemá — volajúci sa tak nemusí pýtať dvakrát.
     */
    public function siblingOccurrences(): HasMany
    {
        return $this->hasMany(Event::class, 'series_id', 'series_id')
            ->whereKeyNot($this->getKey())
            // `series_id` NULL sa v SQL nerovná ničomu vrátane seba, takže
            // podujatie bez série tu prirodzene nedostane ani jeden riadok.
            ->whereNotNull('series_id')
            ->orderByRaw('start_at IS NULL')
            ->orderBy('start_at');
    }

    public function ticketTypes()
    {
        return $this->hasMany(TicketType::class);
    }

    /** Otázky dotazníka k registrácii (strava, ubytovanie…). */
    public function questions()
    {
        return $this->hasMany(EventQuestion::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Odbery „Pripomeň mi" na tomto podujatí. Polymorfné, lebo tá istá tabuľka
     * nesie aj sledovanie organizátora — pozri App\Models\Subscription.
     */
    public function subscriptions()
    {
        return $this->morphMany(Subscription::class, 'subscribable');
    }

    /** Akcia už bola oznámená sledovateľom kanála (app:canal-followers-notify)? */
    public function scopeAwaitingFollowerNotice(Builder $query): Builder
    {
        return $query->whereNull('followers_notified_at');
    }

    public function admissions()
    {
        return $this->hasMany(Admission::class);
    }

    /**
     * Obsahové štítky naprieč facetmi (druh, téma, publikum, charakter).
     *
     * Pivot drží, kto štítok priradil — preštítkovanie cez AI sa dotýka len
     * riadkov so source='ai', takže ručný výber organizátora prežije.
     *
     * Zámerne NIE JE v $appends: accessor by pri výpise strieľal dotaz na každý
     * riadok. Štítky sa načítavajú eager loadom (indexEagerLoads, publicIndexQuery,
     * publicShow) a do odpovede ich dáva EventResource.
     */
    public function tags()
    {
        return $this->belongsToMany(Tag::class)
            ->withPivot(['confidence', 'source'])
            ->withTimestamps();
    }

    /**
     * Registrácia / predaj lístkov je dostupná, keď má podujatie aspoň jeden
     * aktívny typ lístka. Nie je to samostatný prepínač — odvádza sa z typov.
     */
    public function getTicketsEnabledAttribute(): bool
    {
        // Príznak z withTicketCtaFlags() — výpis sa tak nepýta na každý riadok.
        if (array_key_exists('has_active_ticket_types', $this->attributes)) {
            return (bool) $this->attributes['has_active_ticket_types'];
        }

        if ($this->relationLoaded('ticketTypes')) {
            return $this->ticketTypes->contains(fn ($type) => (bool) $type->is_active);
        }

        if ($this->id === null) {
            return false;
        }

        return $this->ticketTypes()->where('is_active', true)->exists();
    }

    /**
     * Organizátor lístky nenastavil vôbec (ani vypnuté, ani zmazané) →
     * podujatie ponúka rezerváciu miesta zdarma. Typ lístka sa pritom
     * nezakladá — vznikne až pri prvej rezervácii (DefaultReservation),
     * aby sme nezakladali riadky pre podujatia, na ktoré sa nikto nehlási.
     */
    public function usesDefaultReservation(): bool
    {
        if (array_key_exists('has_any_ticket_types', $this->attributes)) {
            return ! $this->attributes['has_any_ticket_types'];
        }

        if ($this->relationLoaded('ticketTypes') && $this->ticketTypes->isNotEmpty()) {
            return false;
        }

        if ($this->id === null) {
            return false;
        }

        return ! $this->ticketTypes()->withTrashed()->exists();
    }

    /**
     * Dá sa na podujatie rezervovať — nastavené lístky, alebo predvolená
     * rezervácia zdarma. Tá len vtedy, keď má o rezervácii kto vedieť
     * (CanalTakeover::hasOrganizerContact): importovaný kanál bez e-mailu by
     * dal návštevníkovi miesto, o ktorom organizátor nikdy nepočuje.
     */
    public function isReservable(): bool
    {
        if ($this->tickets_enabled) {
            return true;
        }

        return ! $this->isNotice()
            && $this->usesDefaultReservation()
            && app(CanalTakeover::class)->hasOrganizerContact($this);
    }

    /** `reservable` v odpovedi — front podľa neho ukáže sekciu rezervácie. */
    public function getReservableAttribute(): bool
    {
        return $this->isReservable();
    }

    /**
     * Prilepí k dotazu exists-príznaky, z ktorých tickets_enabled
     * a ticketCta() čítajú bez ďalšieho dotazu na riadok. Patrí do každého
     * výpisu, ktorý na karte ukazuje tlačidlo lístkov.
     */
    public function scopeWithTicketCtaFlags(Builder $query): Builder
    {
        return $query->withExists([
            'ticketTypes as has_active_ticket_types' => fn ($q) => $q->where('is_active', true),
            'ticketTypes as has_paid_ticket_types' => fn ($q) => $q
                ->where('is_active', true)
                ->where('price_amount', '>', 0),
            'ticketTypes as has_any_ticket_types' => fn ($q) => $q->withTrashed(),
        ]);
    }

    /**
     * Tlačidlo „Kúpiť lístok" / „Rezervovať" na karte podujatia.
     *
     * Druh aj text drží backend (lang events.ticket_cta), front ho len
     * vykreslí — ktorákoľvek stránka s kartou ho tak dostane zadarmo.
     * Null, keď sa lístok získať nedá: organizátor lístky vypol, po skončení
     * podujatia alebo po uzávierke registrácie. Podujatie bez lístkov má
     * „Rezervovať" (usesDefaultReservation).
     *
     * @return array{kind: 'buy'|'reserve', label: string}|null
     */
    public function ticketCta(): ?array
    {
        if (! $this->isReservable() || EventTimeframe::hasEnded($this)) {
            return null;
        }

        if ($this->registration_deadline_at !== null && $this->registration_deadline_at->isPast()) {
            return null;
        }

        $kind = $this->hasPaidTicketTypes() ? 'buy' : 'reserve';

        return ['kind' => $kind, 'label' => __('events.ticket_cta.'.$kind)];
    }

    /** Aspoň jeden aktívny typ lístka je platený — inak ide o rezerváciu zdarma. */
    private function hasPaidTicketTypes(): bool
    {
        if (array_key_exists('has_paid_ticket_types', $this->attributes)) {
            return (bool) $this->attributes['has_paid_ticket_types'];
        }

        if ($this->relationLoaded('ticketTypes')) {
            return $this->ticketTypes->contains(fn ($type) => $type->is_active && $type->price_amount > 0);
        }

        return $this->ticketTypes()->where('is_active', true)->where('price_amount', '>', 0)->exists();
    }

    /**
     * Po začiatku podujatia sa prihlásenie na workshopy už nedá meniť
     * (ak to organizátor nevypol). Po skončení podujatia vždy.
     */
    public function workshopChangesLocked(): bool
    {
        if ($this->end_at !== null && $this->end_at->isPast()) {
            return true;
        }

        return (bool) $this->workshop_lock_on_start
            && $this->start_at !== null
            && $this->start_at->isPast();
    }

    public function getOwnerAttribute()
    {
        return Auth::check() && Auth::id() === $this->user_id;
    }

    public function getCanalAttribute()
    {
        return $this->relationLoaded('canal')
            ? $this->getRelation('canal')
            : $this->canal()->first();
    }

    public function getVenueAttribute()
    {
        return $this->relationLoaded('venue')
            ? $this->getRelation('venue')
            : $this->venue()->first();
    }

    public function getMunicipalityAttribute()
    {
        $venue = $this->relationLoaded('venue')
            ? $this->getRelation('venue')
            : $this->venue()->first();

        if ($venue === null) {
            return null;
        }

        if ($venue->relationLoaded('municipality')) {
            return $venue->getRelation('municipality');
        }

        if ($venue->village_id === null) {
            return null;
        }

        return Municipality::query()->find($venue->village_id);
    }

    protected function defaultThumbImageUrl(): string
    {
        $canal = $this->relationLoaded('canal')
            ? $this->getRelation('canal')
            : $this->canal()->first();

        // Use canal image only when canal has a real primary image
        if ($canal?->has_primary_image) {
            return $canal->thumb_image;
        }

        return $this->publicImageUrl('images/event.svg', 'images/default.svg');
    }

    protected function defaultPrimaryImage(): array
    {
        $canal = $this->relationLoaded('canal')
            ? $this->getRelation('canal')
            : $this->canal()->first();

        // Use canal image only when canal has a real primary image
        if ($canal?->has_primary_image) {
            return $canal->primary_image;
        }

        $fallback = $this->defaultThumbImageUrl();

        return [
            'thumb' => $fallback,
            'large' => $fallback,
        ];
    }
}
