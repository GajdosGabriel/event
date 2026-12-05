<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Web organizácie, z ktorého sa na požiadanie načítajú oznamy jej kanála. */
class NoticeSource extends Model
{
    protected $guarded = [];

    protected $casts = [
        'draft' => 'array',
        'loaded_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    public function canal(): BelongsTo
    {
        return $this->belongsTo(Canal::class);
    }

    /** Pod týmto zdrojom sa volania AI ukazujú v prehľade spotreby. */
    public function usageSource(): string
    {
        $host = (string) parse_url($this->url, PHP_URL_HOST);

        return mb_substr('notices:'.preg_replace('/^www\./i', '', $host), 0, 120);
    }
}
