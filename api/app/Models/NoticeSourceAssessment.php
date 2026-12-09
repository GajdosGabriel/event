<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Posúdenie webu kanála: má zmysel sledovať na ňom oznamy? */
class NoticeSourceAssessment extends Model
{
    public const WORTHWHILE = 'worthwhile';

    public const NOT_WORTHWHILE = 'not_worthwhile';

    public const INACTIVE = 'inactive';

    public const UNREACHABLE = 'unreachable';

    protected $guarded = ['id'];

    protected $casts = [
        'signals' => 'array',
        'assessed_at' => 'datetime',
        'next_review_at' => 'datetime',
    ];

    public function canal(): BelongsTo
    {
        return $this->belongsTo(Canal::class);
    }

    /** Hash adresy webu — zmena adresy znamená nové posúdenie. */
    public static function hashFor(?string $website): string
    {
        return sha1(mb_strtolower(trim((string) $website)));
    }

    /** Zdroj stále zlyháva (web zmizol či sa presťahoval) — posúdi sa znova. */
    public static function markStale(int $canalId): void
    {
        static::query()->where('canal_id', $canalId)->update(['next_review_at' => now()]);
    }
}
