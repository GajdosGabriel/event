<?php

use App\Models\Venue;
use Illuminate\Database\Migrations\Migration;

/**
 * Kontakty novších miest z webov farností (6. 12. 2026).
 *
 * Údaj sa dopĺňa len do prázdneho poľa a len keď miesto ešte sedí ID aj
 * názvom. Ostatné neúplné záznamy z posledného týždňa sa nemenia: osobné
 * kanály a ich súkromné adresy sa nehľadajú, totožnosť „Premonštrátskej
 * rehole“ je nejasná (premonstratky.sk je web kongregácie sestier) a
 * Františkánske námestie je verejné priestranstvo bez vlastného kontaktu.
 */
return new class extends Migration
{
    /** @var array<int, array{name: string, contacts: array<string, string>}> */
    private const VENUES = [
        // https://faraturzovka.sk/farsky-urad/kontakt (farský úrad)
        1146 => [
            'name' => 'Kostol Nanebovzatia Panny Márie',
            'contacts' => ['email' => 'turzovka@fara.sk', 'phone' => '041/4352 492'],
        ],
    ];

    public function up(): void
    {
        foreach (self::VENUES as $id => $data) {
            $venue = Venue::query()->find($id);

            if ($venue === null || $venue->name !== $data['name']) {
                continue;
            }

            $changes = array_filter(
                $data['contacts'],
                fn (string $value, string $field) => blank($venue->{$field}),
                ARRAY_FILTER_USE_BOTH,
            );

            if ($changes !== []) {
                $venue->forceFill($changes)->save();
            }
        }
    }

    public function down(): void
    {
        // Doplnené údaje sa nevracajú.
    }
};
