<?php

use App\Models\Event;
use App\Support\LocalDateTime;
use Illuminate\Database\Migrations\Migration;

/**
 * Tlačidlo „Prídem“ pri oznamoch z predošlých dvoch migrácií, kde má zmysel
 * vopred vedieť, kto príde (menšie stretnutie, jedlo, pozvánka, pobyt).
 * Bohoslužby, spoveď, trhy, koncerty a dni otvorených dverí ostávajú bez neho.
 *
 * Oznam sa hľadá podľa kanála, názvu a dňa; chýbajúci (minulý) sa preskočí.
 */
return new class extends Migration
{
    private const NOTICES = [
        [29, '2026-12-09', 'Diskusný večer s vladykom Milanom v Prahe'],
        [70, '2026-12-16', 'Modlitbové stretnutie mužov'],
        [149, '2026-12-10', 'Prednáška: Tobiáš a jeho neobyčajný spoločník'],
        [149, '2026-12-17', 'Komentovaná prehliadka výstavy Ikona ako dotyk Boha'],
        [195, '2027-05-15', 'Vigília Zoslania Ducha Svätého'],
        [278, '2026-12-14', 'Prednáškový cyklus: Vina a strach a ako z nich von'],
        [443, '2027-03-12', 'Železný pútnik 2027 – pôstna nočná púť'],
        [458, '2026-12-12', 'Stretnutie seniorov'],
        [811, '2026-12-08', 'Rorátna svätá omša s raňajkami'],
        [811, '2026-12-15', 'Rorátna svätá omša s raňajkami'],
        [1172, '2026-12-11', 'Stretnutie seniorov: Staroba ako dar'],
        [1172, '2026-12-31', 'Silvestrovské posedenie'],
        [1985, '2026-12-26', 'Štefanská oldieska'],
    ];

    public function up(): void
    {
        foreach (self::NOTICES as [$canalId, $date, $name]) {
            // Dátum v zozname je miestny, začiatok v databáze v UTC.
            $events = Event::query()
                ->notices()
                ->where('canal_id', $canalId)
                ->where('name', $name)
                ->whereBetween('start_at', [LocalDateTime::toUtc($date.' 00:00'), LocalDateTime::toUtc($date.' 23:59')])
                ->get();

            foreach ($events as $event) {
                $meta = $event->meta ?? [];
                $meta['notice']['signup'] = true;

                $event->forceFill(['meta' => $meta])->save();
            }
        }
    }

    public function down(): void
    {
        // Príznak ďalej spravuje organizátor.
    }
};
