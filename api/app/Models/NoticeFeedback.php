<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Verejná spätná väzba po skončení oznamu / webinára.
 */
class NoticeFeedback extends Model
{
    protected $table = 'notice_feedback';

    protected $guarded = [];

    protected $casts = [
        'rating' => 'integer',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
