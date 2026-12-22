<?php

namespace App\Models;

use App\Casts\Website;
use App\Contracts\Messageable;
use App\Enums\ModelStatus;
use App\Models\Traits\AlwaysHasCoordinates;
use App\Models\Traits\HasCheckedAttributes;
use App\Models\Traits\HasCommonFilters;
use App\Models\Traits\HasContentReview;
use App\Models\Traits\HasFile;
use App\Models\Traits\HasViews;
use App\Models\Traits\InteractsAsMessageable;
use App\Models\Traits\ProtectsReferencedRecords;
use App\Models\Traits\SanitizesHtmlBody;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Venue extends Model implements Messageable
{
    /**
     * Venue je fyzicke miesto, kde sa event kona alebo kde ma canal sidlo.
     */
    use AlwaysHasCoordinates, HasCheckedAttributes, HasCommonFilters, HasContentReview, HasFactory, HasFile, HasViews, InteractsAsMessageable, ProtectsReferencedRecords, SanitizesHtmlBody, SoftDeletes;

    /** Indexy dodáva migrácia `add_fulltext_search_indexes`. */
    protected function usesFulltextSearch(): bool
    {
        return true;
    }

    protected $guarded = [];

    protected $appends = ['primary_image', 'thumb_image', 'files', 'canal_id', 'canal_ids'];

    protected array $pendingCanalIds = [];

    protected $casts = [
        'status' => ModelStatus::class,
        'website' => Website::class,
        // MySQL vracia decimal ako retazec; mapa v UI aj VenueItem cakaju cisla.
        'latitude' => 'float',
        'longitude' => 'float',
        'transit_info' => 'array',
    ];

    public function setNameAttribute($value): void
    {
        $this->attributes['name'] = $value;
        $this->attributes['slug'] = Str::slug($value);
    }

    /** Filter on the active pivot before pagination, including remote form selections. */
    public function scopeByCanal($query, ?int $canalId)
    {
        return $canalId === null ? $query : $query->whereHas('canals', fn ($q) => $q
            ->where('canals.id', $canalId)
            ->where('canal_venue.status', ModelStatus::Published->value));
    }

    /**
     * Miesta, kde sa koná aktuálna akcia (rovnaké okno ako Canal::scopeWithCurrentEvent).
     * Len im sa dopĺňa profil cez AI — rozpočet má ísť na to, čo ľudia práve hľadajú.
     */
    public function scopeWithCurrentEvent($query)
    {
        return $query->whereExists(fn ($q) => Canal::currentEvents($q->selectRaw('1'), 'venue_id', 'venues.id'));
    }

    public function municipality()
    {
        return $this->belongsTo(Municipality::class, 'village_id');
    }

    public function canal()
    {
        return $this->canals();
    }

    public function canals()
    {
        return $this->belongsToMany(Canal::class)
            ->withPivot(['is_owner', 'status'])
            ->withTimestamps();
    }

    public function activeCanals()
    {
        return $this->canals()->wherePivot('status', ModelStatus::Published->value);
    }

    public function ownerCanals()
    {
        return $this->canals()->wherePivot('is_owner', true);
    }

    /**
     * Správu miestu dostane vlastník jeho vlastníckeho kanálu — miesto samo
     * nemá používateľa, patrí kanálu, ktorý má majiteľa.
     */
    public function messageRecipient(): ?User
    {
        foreach ($this->ownerCanals as $canal) {
            if ($recipient = $canal->messageRecipient()) {
                return $recipient;
            }
        }

        return null;
    }

    /** Kontroly miesta idú adresátovi témy „kontroly" jeho vlastníckeho kanála. */
    public function attributeIssueRecipient(): ?User
    {
        foreach ($this->ownerCanals()->get() as $canal) {
            if ($recipient = $canal->attributeIssueRecipient()) {
                return $recipient;
            }
        }

        return null;
    }

    public function events()
    {
        return $this->hasMany(Event::class);
    }

    /**
     * Aj zmazané podujatia držia miesto pri živote — soft delete sa dá vrátiť
     * a obnovené podujatie by inak ukazovalo do prázdna.
     */
    protected function deletionBlockerCounts(): array
    {
        return [
            'venues.errors.blocked_by_events' => $this->events()->withTrashed()->count(),
        ];
    }

    /**
     * Použité miesto sa nesmie stiahnuť z výpisu — podujatie naň verejne
     * odkazuje. Archivácii to nebráni, archív znamená „mimo prevádzky" a
     * záznam ostáva dohľadateľný (viď VenuePolicy::update()).
     */
    protected function unpublishBlockerCounts(): array
    {
        return [
            'venues.errors.unpublish_blocked_by_events' => $this->events()->withTrashed()->count(),
        ];
    }

    public function assignCanal(Canal|int $canal, bool $isOwner = false, ModelStatus|string|bool|null $status = null): void
    {
        $canalId = $canal instanceof Canal ? $canal->id : $canal;
        $status = match (true) {
            $status instanceof ModelStatus => $status->value,
            $status === false => ModelStatus::Draft->value,
            $status === true || $status === null => ModelStatus::Published->value,
            default => $status,
        };

        if ($isOwner) {
            $this->canals()
                ->newPivotStatement()
                ->where('venue_id', $this->id)
                ->where('is_owner', true)
                ->update(['is_owner' => false, 'updated_at' => now()]);
        }

        $this->canals()->syncWithoutDetaching([
            (int) $canalId => [
                'is_owner' => $isOwner,
                'status' => $status,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Nastaví (alebo zruší) správcu miesta — kanál, ktorý smie miesto upravovať.
     *
     * Ostatné väzby ostávajú: kanál, ktorého podujatia sa na mieste konajú
     * (alebo predošlý správca), je stále „používateľ" miesta, len ho už
     * nespravuje. Prenájom sa tak deje na podujatí, nie na mieste. `null`
     * správcu odoberie — miesto potom spravuje len admin.
     */
    public function assignOwner(?int $canalId): void
    {
        $this->canals()
            ->newPivotStatement()
            ->where('venue_id', $this->id)
            ->where('is_owner', true)
            ->update(['is_owner' => false, 'updated_at' => now()]);

        if ($canalId !== null) {
            $this->assignCanal($canalId, true);
        }
    }

    public function syncCanalAssignments(array $canalIds, bool $markFirstAsOwner = false, ?int $ownerCanalId = null): void
    {
        $canalIds = collect($canalIds)
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $this->canals()->sync(
            $canalIds
                ->mapWithKeys(fn (int $canalId, int $index) => [
                    $canalId => [
                        'is_owner' => $ownerCanalId !== null
                            ? $canalId === $ownerCanalId
                            : $markFirstAsOwner && $index === 0,
                        'status' => ModelStatus::Published->value,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                ])
                ->all()
        );
    }

    public function setCanalIdAttribute($value): void
    {
        if ($value !== null && $value !== '') {
            $this->pendingCanalIds = [(int) $value];
        }
    }

    public function getCanalIdAttribute(): ?int
    {
        if ($this->relationLoaded('canal')) {
            return $this->getRelation('canal')->first()?->id;
        }

        if ($this->relationLoaded('canals')) {
            return $this->getRelation('canals')->first()?->id;
        }

        if (! $this->exists) {
            return $this->pendingCanalIds[0] ?? null;
        }

        return $this->canal()->value('canals.id');
    }

    public function getCanalIdsAttribute(): array
    {
        if ($this->relationLoaded('canal')) {
            return $this->getRelation('canal')->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        if ($this->relationLoaded('canals')) {
            return $this->getRelation('canals')->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        if (! $this->exists) {
            return $this->pendingCanalIds;
        }

        return $this->canal()->pluck('canals.id')->map(fn ($id) => (int) $id)->all();
    }

    public function pendingCanalIds(): array
    {
        return $this->pendingCanalIds;
    }

    protected function defaultThumbImageUrl(): string
    {
        return $this->publicImageUrl('images/venue.svg', 'images/default.svg');
    }
}
