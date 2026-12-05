<?php

namespace App\Services\Notices;

use App\Models\Event;

/** Čo oznam ponúka návštevníkovi (`meta.notice.rsvp`). */
final class NoticeRsvp
{
    /** Nezáväzné „Prídem" — predvolené. */
    public const ATTEND = 'attend';

    /** „Mám záujem" a odkaz na skutočnú prihlášku u organizátora (pobyty, kurzy, lístky). */
    public const INTEREST = 'interest';

    /** Čistá informácia, spoveď a podobne — bez tlačidla. */
    public const NONE = 'none';

    public const ALL = [self::ATTEND, self::INTEREST, self::NONE];

    public static function normalize(mixed $value): string
    {
        return in_array($value, self::ALL, true) ? $value : self::ATTEND;
    }

    public static function of(Event $notice): string
    {
        return self::normalize(data_get($notice->meta, 'notice.rsvp'));
    }
}
