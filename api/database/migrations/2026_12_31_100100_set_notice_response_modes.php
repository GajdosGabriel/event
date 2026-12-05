<?php

use App\Models\Event;
use App\Services\Notices\NoticeRsvp;
use Illuminate\Database\Migrations\Migration;

/**
 * Tri režimy odpovede pri už zverejnených oznamoch namiesto príznaku `signup`.
 * Predvolené je „Prídem"; „Mám záujem" dostávajú pobyty, kurzy, duchovné
 * cvičenia a plesy (prihláška u organizátora), spoveď ostáva bez tlačidla.
 */
return new class extends Migration
{
    /** Kanály, ktorých oznamy sú pobyty a kurzy s prihláškou. */
    private const INTEREST_CANALS = [111, 133, 162, 195, 902, 954, 1387];

    /** Výnimka v kanáli 195 — voľne prístupná. */
    private const ATTEND = [
        [195, 'Vigília Zoslania Ducha Svätého'],
    ];

    private const INTEREST = [
        [20, 'Evanjelický ples 2027'],
        [70, 'Ples spoločenstva Marana Tha'],
        [347, '2. ples nitrianskych farností'],
        [373, 'Sen svätojánskej noci – Divadlo absolventov Kolégia'],
        [458, 'TAŠka pre mládež'],
        [1172, 'X-lógia hľadania výšin 31: Vysoké Tatry'],
        [1710, 'Farská púť do Lichne'],
        [1985, 'Vianočný večierok s Veselka Band'],
        [1985, 'Štefanská oldieska'],
    ];

    private const NONE = [
        [46, 'Spoveď pred vianočnými sviatkami'],
        [266, 'Predvianočná svätá spoveď'],
        [458, 'Predvianočné spovedanie'],
        [1935, 'Spoločná svätá spoveď k Vianociam'],
    ];

    public function up(): void
    {
        Event::query()->notices()->orderBy('id')->each(function (Event $event) {
            $meta = $event->meta ?? [];
            $meta['notice']['rsvp'] = $this->mode((int) $event->canal_id, $event->name);
            unset($meta['notice']['signup']);

            $event->forceFill(['meta' => $meta])->saveQuietly();
        });
    }

    public function down(): void
    {
        // Režim ďalej spravuje organizátor.
    }

    private function mode(int $canalId, string $name): string
    {
        $key = [$canalId, $name];

        return match (true) {
            in_array($key, self::NONE, true) => NoticeRsvp::NONE,
            in_array($key, self::ATTEND, true) => NoticeRsvp::ATTEND,
            in_array($key, self::INTEREST, true), in_array($canalId, self::INTEREST_CANALS, true) => NoticeRsvp::INTEREST,
            default => NoticeRsvp::ATTEND,
        };
    }
};
