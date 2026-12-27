<?php

namespace App\Http\Resources;

use App\Enums\CanalIdentityMode;
use App\Enums\CanalRole;
use App\Enums\ModelStatus;
use App\Http\Resources\Traits\HasAllowedStatuses;
use App\Http\Resources\Traits\HasAttributeCheckState;
use App\Services\Canals\CanalEmails;
use App\Services\Canals\CanalEventOffer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CanalResource extends JsonResource
{
    use HasAllowedStatuses, HasAttributeCheckState;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $data = parent::toArray($request);

        $data['status_label'] = $this->statusLabel();
        $data['allowed_statuses'] = $this->allowedStatuses($request);

        $isAdminContext = $user?->hasRole('super-admin') && ! $request->routeIs('dashboard.*');

        // Prevzatý kanál správca nearchivuje (CanalPolicy::archive) — stav mu
        // vo formulári neponúkame. Admin ho mení v /admin.
        if ($this->resource->isClaimed() && ! $isAdminContext
            && $this->status !== ModelStatus::Archived) {
            $data['allowed_statuses'] = array_values(array_filter(
                $data['allowed_statuses'],
                fn (array $option) => $option['value'] !== ModelStatus::Archived->value,
            ));
        }
        $data['identity_mode_label'] = $this->identityModeLabel();
        // Nefunkčné hodnoty (dnes web) — viď App\Services\Attributes.
        $data['attribute_issues'] = $this->attributeCheckState($request);

        // Len pre organizátora a admina — model ich drží v $hidden (HasViews,
        // Canal::$hidden), verejne kontakt kanála nevychádza.
        if ($user?->can('view', $this->resource)) {
            $data['views_count'] = (int) $this->views_count;
            $data['email'] = $this->email;
            $data['email_verified_at'] = $this->email_verified_at;
            $data['claimed_by_user_id'] = $this->claimed_by_user_id;
        }

        // Technický e-mail o zverejnenej akcii (CanalEventOffer) — len super-admin v /admin.
        if ($isAdminContext) {
            // Pôvod kanála: kto ho založil a kto ho prevzal. Organizátor to
            // nevidí — prevzatý kanál založila platforma, správca ho len spravuje.
            if ($request->route()?->getActionMethod() === 'show') {
                $claimedBy = $this->resource->claimedBy;
                $data['origin'] = [
                    'source' => $this->registration_source?->value,
                    'created_at' => $this->created_at,
                    'claimed_at' => $this->claimed_at,
                    'claimed_by' => $claimedBy ? ['id' => $claimedBy->id, 'name' => $claimedBy->displayName()] : null,
                ];
            }

            $data['event_offer_disabled'] = (bool) $this->event_offer_disabled;
            $data['event_offer_domain_excluded'] = CanalEventOffer::excludedDomain($this->email);
        }

        $isPublished = $this->status === ModelStatus::Published;
        $isTrashed = $this->resource->trashed();
        $canUpdate = $user?->can('update', $this->resource) ?? false;

        // Všetky adresy so stavom vidí len ten, kto kanál upravuje — a nie vo
        // výpise, ten by sa na ne pýtal pri každom riadku.
        if ($canUpdate && $request->route()?->getActionMethod() !== 'index') {
            $data['emails'] = app(CanalEmails::class)->all($this->resource)->map(fn ($email) => [
                'email' => $email->email,
                'is_primary' => $email->is_primary,
                'status' => $email->status->value,
                'verified_at' => $email->verified_at,
                // Pridal ju tím a čaká na potvrdenie odkazom; `pending_primary`
                // = po potvrdení sa stane primárnou (CanalEmails::request).
                'pending' => $email->isPending(),
                'pending_primary' => $email->isPending() && $email->pending_primary,
                'bounced_at' => $email->bounced_at,
                'bounce_type' => $email->bounce_type,
                'bounce_reason' => $email->bounce_reason,
            ])->values()->all();
        }

        // Viď VenueResource — dôvod, prečo mazanie neprejde, ide do tlačidla.
        $blocker = $canUpdate ? $this->resource->deletionBlocker() : null;

        $data['delete_blocked_reason'] = $blocker;
        // To isté pre stiahnutie z výpisu: policy vráti len „nesmieš",
        // tlačidlo potrebuje vedieť prečo. Viď VenueResource — počíta sa
        // v každom stave, lebo voľbu „Koncept" zamyká aj archivovanému kanálu.
        $data['unpublish_blocked_reason'] = $canUpdate ? $this->resource->unpublishBlocker() : null;

        $data['permissions'] = [
            'view' => $user?->can('view', $this->resource) ?? false,
            'update' => $canUpdate,
            'publish' => $user?->can('publish', $this->resource) ?? false,
            'unpublish' => $user?->can('unpublish', $this->resource) ?? false,
            // Viď VenueResource — k policy a referenčnému zámku pribúda kôš:
            // zmazaný záznam sa už len obnovuje, živý sa neobnovuje.
            'delete' => ! $isTrashed && $blocker === null && ($user?->can('delete', $this->resource) ?? false),
            'archive' => $isPublished && ($user?->can('archive', $this->resource) ?? false),
            'restore' => $isTrashed && ($user?->can('restore', $this->resource) ?? false),
        ];

        if ($this->relationLoaded('municipality') && $this->municipality) {
            $data['municipality'] = [
                'id' => $this->municipality->id,
                'name' => $this->municipality->fullname,
            ];
        }

        // Fakturačná identita kanála. Osobný kanál žiadnu nemá, preto sa kľúč
        // pridáva len keď vzťah naozaj sedí.
        if ($this->relationLoaded('organization') && $this->organization) {
            $data['organization'] = [
                'id' => $this->organization->id,
                'name' => $this->organization->title,
            ];
        }

        if ($this->relationLoaded('venues')) {
            $data['venues_list'] = $this->venues->map(fn ($v) => [
                'id' => $v->id,
                'name' => $v->name,
                'is_owner' => (bool) $v->pivot->is_owner,
            ])->values()->all();
        }

        if ($this->relationLoaded('users')) {
            $data['members_list'] = $this->users->map(fn ($u) => [
                'id' => $u->id,
                // Používateľ nemá stĺpec s menom — meno je v osobnom kanáli
                // (displayName()); `display_name`/`name` tu boli vždy null.
                'name' => $u->displayName(),
                'is_owner' => (bool) $u->pivot->is_owner,
                'role' => $u->pivot->role,
                'role_label' => CanalRole::tryFrom((string) $u->pivot->role)?->label(),
                'is_primary' => $this->resource->isClaimed() && (int) $this->claimed_by_user_id === (int) $u->id,
            ])->values()->all();
        }

        // „Poslať správu" potrebuje príznak len na detaile (show) — na výpisoch
        // (index) by isContactableBy() robilo dotaz na každý riadok, preto len tu.
        if ($request->route()?->getActionMethod() === 'show') {
            $data['contactable'] = $this->resource->isContactableBy($user);
        }

        return $data;
    }

    private function identityModeLabel(): ?string
    {
        $mode = $this->identity_mode instanceof CanalIdentityMode
            ? $this->identity_mode
            : CanalIdentityMode::tryFrom((string) $this->identity_mode);

        return $mode?->label();
    }
}
