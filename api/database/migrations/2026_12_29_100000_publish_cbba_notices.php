<?php

use App\Models\Canal;
use App\Models\Event;
use App\Models\NoticeSource;
use App\Models\User;
use App\Services\Notices\NoticePublisher;
use App\Support\LocalDateTime;
use Illuminate\Database\Migrations\Migration;

/**
 * Oznamy Cirkvi bratskej Bratislava z webu cbba.sk (5. 12. 2026, bez OpenAI):
 * stránka „Iné stretnutia“, turistika a plagáty. Nedeľné bohoslužby a
 * pravidelné stretnutia sa vynechávajú. Zdroj prechádza z mesačného PDF na web.
 */
return new class extends Migration
{
    private const CANAL_ID = 1172;

    private const CANAL = 'Cirkev bratská Bratislava';

    private const URL = 'https://cbba.sk';

    private const ITEMS = [
        ['name' => 'Stretnutie seniorov: Staroba ako dar', 'date' => '2026-12-11', 'time' => '10:00', 'end_date' => null,
            'note' => 'S Danielom a Noemi Komrskovcami. Po stretnutí posedenie pri adventnej polievke.',
            'place' => 'Cukrová 4, Bratislava', 'category' => 'seniors', 'signup' => false],
        ['name' => 'Štedrý večer s Kaplnkou', 'date' => '2026-12-24', 'time' => '15:00', 'end_date' => null,
            'note' => null, 'place' => 'Cukrová 4, Bratislava', 'category' => 'service', 'signup' => false],
        ['name' => 'Vianočné bohoslužby: Knieža pokoja', 'date' => '2026-12-25', 'time' => '10:00', 'end_date' => null,
            'note' => 'Simultánny preklad do angličtiny.', 'place' => 'Cukrová 4, Bratislava', 'category' => 'service', 'signup' => false],
        ['name' => 'Silvestrovské posedenie', 'date' => '2026-12-31', 'time' => '17:00', 'end_date' => null,
            'note' => 'Zdieľanie, rozhovory a modlitby.', 'place' => 'Cukrová 4, Bratislava', 'category' => 'other', 'signup' => false],
        ['name' => 'X-lógia hľadania výšin 31: Vysoké Tatry', 'date' => '2027-05-28', 'time' => null, 'end_date' => '2027-05-30',
            'note' => 'Turistický víkend. Nevratnú zálohu 30 € za osobu treba uhradiť do 28. februára 2027.',
            'place' => 'Penzión Lomnicky, Stará Lesná', 'category' => 'other', 'signup' => true],
    ];

    public function up(): void
    {
        $canal = Canal::query()->find(self::CANAL_ID);

        if ($canal === null || $canal->name !== self::CANAL) {
            return;
        }

        $user = User::query()->whereHas('canals', fn ($q) => $q->where('canals.id', $canal->id))->first();

        if ($user === null) {
            return;
        }

        $today = now('Europe/Bratislava')->toDateString();

        $items = array_values(array_filter(
            self::ITEMS,
            fn (array $item) => ($item['end_date'] ?: $item['date']) >= $today && ! $this->isAlreadyEvent($canal, $item),
        ));

        if ($items !== []) {
            app(NoticePublisher::class)->publish($canal, $user, $items, ['label' => 'cbba.sk', 'url' => self::URL]);
        }

        // Zdroj kanála: adresa sa na živom serveri už mohla zmeniť ručne.
        NoticeSource::query()
            ->where('canal_id', $canal->id)
            ->where('url', 'like', '%cbba.sk%')
            ->orderBy('id')
            ->first()
            ?->update(['url' => self::URL, 'note' => 'Web zboru: aktuality, iné stretnutia a turistika; časť programu je na plagátoch.',
                'draft' => null, 'loaded_at' => now(), 'published_at' => now(), 'last_error' => null]);
    }

    public function down(): void
    {
        // Zverejnené oznamy spravuje organizátor; migrácia ich nemaže.
    }

    /** Časovaná položka, ktorú kanál už má ako obyčajné podujatie (import). */
    private function isAlreadyEvent(Canal $canal, array $item): bool
    {
        if (empty($item['time'])) {
            return false;
        }

        return Event::query()
            ->where('canal_id', $canal->id)
            ->where('start_at', LocalDateTime::toUtc($item['date'].' '.$item['time']))
            ->where(fn ($q) => $q->whereNull('format')->orWhere('format', '!=', Event::FORMAT_NOTICE))
            ->exists();
    }
};
