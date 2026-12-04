<?php

namespace App\Enums;

/** Čo osoba na podujatí robí. Poradie prípadov je poradie dôležitosti. */
enum PersonRole: string
{
    case Celebrant = 'celebrant';
    case Preacher = 'preacher';
    case Speaker = 'speaker';
    case Leader = 'leader';
    case Performer = 'performer';
    case Moderator = 'moderator';
    case Guest = 'guest';
    case Participant = 'participant';
    // Organizačná rola — eviduje sa, ale verejne medzi účinkujúcimi nie je.
    case Organizer = 'organizer';

    public function priority(): int
    {
        return (int) array_search($this, self::cases(), true);
    }

    public function isPublic(): bool
    {
        return $this !== self::Organizer;
    }

    /** @return list<string> */
    public static function publicValues(): array
    {
        return array_values(array_map(
            fn (self $role) => $role->value,
            array_filter(self::cases(), fn (self $role) => $role->isPublic()),
        ));
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
