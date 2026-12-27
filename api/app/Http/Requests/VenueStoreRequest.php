<?php

namespace App\Http\Requests;

use App\Enums\FileType;
use App\Enums\ModelStatus;
use App\Rules\PhoneNumber;
use App\Rules\Postcode;
use App\Rules\WebsiteUrl;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VenueStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $allowedStatuses = array_column(
            ModelStatus::allowedForUser($this->user()),
            'value'
        );

        // Správca miesta je voliteľný — miesto môže byť v správe admina alebo
        // (neskôr) samotného vlastníka. Povinný ostáva pre používateľa
        // dashboardu (vrátane super-admina v /dashboard), inak by si miesto
        // vytvoril a vzápätí k nemu stratil prístup.
        $isAdmin = (bool) $this->user()?->hasRole('super-admin') && ! $this->routeIs('dashboard.*');

        return [
            'canal_id' => [$isAdmin ? 'nullable' : 'required_without_all:canal_ids,owner_canal_id', 'integer', 'exists:canals,id'],
            'owner_canal_id' => ['nullable', 'integer', 'exists:canals,id'],
            'canal_ids' => ['sometimes', 'array', 'min:1'],
            'canal_ids.*' => ['integer', 'exists:canals,id'],
            'village_id' => 'required|integer|exists:municipalities,id',
            'name' => 'required|string|max:250',
            'street' => 'nullable|string|max:250',
            'postcode' => ['nullable', 'string', 'max:20', new Postcode],
            'body' => 'nullable|string',
            'website' => ['nullable', 'string', 'max:150', new WebsiteUrl],
            'email' => 'nullable|email|max:100',
            'phone' => ['nullable', 'string', 'max:20', new PhoneNumber],
            'country' => 'nullable|string|max:100',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            // Presnost suradnic: budova / adresa / odhad AI / stred obce / rucne.
            'coordinates_source' => ['nullable', 'string', Rule::in(['venue', 'address', 'ai', 'municipality', 'manual'])],
            'capacity' => 'nullable|integer|min:0|max:1000000',
            'opening_hours' => 'nullable|array',
            'transit_info' => 'nullable|array',
            'transit_info.note' => 'nullable|string|max:1000',
            'transit_info.parking_note' => 'nullable|string|max:500',
            'category' => 'nullable|string|max:100',
            'status' => ['nullable', 'string', Rule::in($allowedStatuses)],
            'files' => ['sometimes', 'array'],
            'files.*' => FileStoreRequest::FILE_RULES,
            'file_type' => ['sometimes', 'string', Rule::enum(FileType::class)],
            'file_disk' => ['sometimes', 'string', Rule::in(FileStoreRequest::DISKS)],
            'make_primary_file' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $user = $this->user();

            if ($user === null || ($user->hasRole('super-admin') && ! $this->routeIs('dashboard.*'))) {
                return;
            }

            $canalIds = collect($this->input('canal_ids', []));

            if ($this->filled('owner_canal_id')) {
                $canalIds->push($this->input('owner_canal_id'));
            }

            // `canal_id` sa kontroluje vždy, keď príde — repozitár ho použije
            // popri `owner_canal_id` a pri použití existujúceho miesta sa
            // pripája popri všetkých ostatných.
            if ($this->filled('canal_id')) {
                $canalIds->push($this->input('canal_id'));
            }

            $unauthorizedCanalIds = $canalIds
                ->map(fn ($id) => (int) $id)
                ->diff($user->dashboardCanalIds())
                ->values();

            if ($unauthorizedCanalIds->isNotEmpty()) {
                $validator->errors()->add('canal_ids', __('venues.errors.canal_not_accessible'));
            }
        });
    }
}
