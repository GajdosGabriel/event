<?php

namespace App\Models;

use App\Services\Persons\PersonName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Iná podoba mena osoby (prezývka, preklep, pôvodný zápis po zlúčení). */
class PersonAlias extends Model
{
    protected $fillable = ['person_id', 'name'];

    protected static function booted(): void
    {
        static::saving(function (self $alias) {
            $alias->normalized_name = PersonName::normalize($alias->name);
        });
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }
}
