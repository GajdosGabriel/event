<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Jedna denná kontrola webu zdroja oznamov (história zmien). */
class NoticeSourceCheck extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'checked_at' => 'datetime',
        'failed' => 'boolean',
        'changed' => 'boolean',
        'ai_called' => 'boolean',
    ];
}
