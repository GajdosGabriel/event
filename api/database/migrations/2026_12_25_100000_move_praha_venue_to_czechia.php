<?php

use App\Models\Municipality;
use App\Models\Venue;
use App\Services\SystemLog\Recorder;
use Illuminate\Database\Migrations\Migration;

/**
 * Zberné miesto „Praha“ (#365) viselo na slovenskej obci Praha pri Lučenci,
 * hoci všetky jeho podujatia sú z Prahy a Česka. Miesto sa presúva do obce
 * „Praha (Česko)“ aj s PSČ, krajinou a polohou; podujatia ostávajú pri ňom.
 *
 * Mení sa len miesto, ktoré ešte sedí názvom aj pôvodnou obcou.
 */
return new class extends Migration
{
    private const VENUE = 365;

    public function up(): void
    {
        $venue = Venue::query()->find(self::VENUE);
        $slovak = Municipality::query()->where('slug', 'praha')->value('id');
        $czech = Municipality::query()->where('slug', 'praha-cesko')->value('id');

        if (! $venue || ! $czech || $venue->name !== 'Praha' || (int) $venue->village_id !== (int) $slovak) {
            return;
        }

        $changes = [
            'village_id' => $czech,
            'postcode' => '110 00',
            'country' => 'Česko',
        ];

        if ($venue->coordinates_source !== 'manual') {
            $changes += ['latitude' => 50.0874654, 'longitude' => 14.4212535, 'coordinates_source' => 'municipality'];
        }

        if (trim((string) $venue->body) === '') {
            $changes['body'] = implode('', array_map(fn (string $paragraph) => '<p>'.e($paragraph).'</p>', [
                'Pod týmto miestom sú podujatia z Prahy a Česka, pri ktorých zdroj neuviedol konkrétnu budovu.',
                'Presné miesto konania nájdete vždy v detaile podujatia.',
            ]));
        }

        $venue->forceFill($changes)->save();

        Recorder::info('venues', 'profile_described', "Miesto {$venue->name}: presunuté zo slovenskej obce do obce Praha (Česko)",
            status: 'ok', subject: $venue, context: ['fields' => array_keys($changes)]);
    }

    public function down(): void
    {
        // Oprava chybného zaradenia sa nevracia.
    }
};
