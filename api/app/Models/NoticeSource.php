<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Web organizácie, z ktorého sa na požiadanie načítajú oznamy jej kanála. */
class NoticeSource extends Model
{
    protected $guarded = [];

    protected $casts = [
        'auto' => 'boolean',
        'approved_at' => 'datetime',
        'paused_at' => 'datetime',
        'draft' => 'array',
        'documents' => 'array',
        'new_document_at' => 'datetime',
        'loaded_at' => 'datetime',
        'published_at' => 'datetime',
        'last_checked_at' => 'datetime',
        'last_changed_at' => 'datetime',
    ];

    public function canal(): BelongsTo
    {
        return $this->belongsTo(Canal::class);
    }

    public function checks(): HasMany
    {
        return $this->hasMany(NoticeSourceCheck::class);
    }

    /** Pod týmto zdrojom sa volania AI ukazujú v prehľade spotreby. */
    public function usageSource(): string
    {
        $host = (string) parse_url($this->url, PHP_URL_HOST);

        return mb_substr('notices:'.preg_replace('/^www\./i', '', $host), 0, 120);
    }
}
