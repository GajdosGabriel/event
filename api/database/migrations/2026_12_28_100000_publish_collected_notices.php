<?php

use App\Models\Canal;
use App\Models\Event;
use App\Models\NoticeSource;
use App\Models\User;
use App\Services\Notices\NoticePublisher;
use App\Support\LocalDateTime;
use Illuminate\Database\Migrations\Migration;

/**
 * Zverejnenie oznamov zo všetkých zdrojov: ručný výber nepravidelných akcií
 * z textu webov stiahnutého 5. 12. 2026 (bez OpenAI), približne do leta 2027.
 * Nahrádza návrhy z predošlých dvoch várok, ktoré čakali na schválenie.
 *
 * Kanál musí sedieť ID aj názvom a mať používateľa. Preskakujú sa minulé
 * termíny a akcie, ktoré kanál už má ako podujatie s rovnakým začiatkom.
 * Opakovaný beh nič nezdvojí (NoticePublisher).
 */
return new class extends Migration
{
    private const FILE = __DIR__.'/assets/2026_12_28_notices/notices.json';

    public function up(): void
    {
        $today = now('Europe/Bratislava')->toDateString();
        $publisher = app(NoticePublisher::class);

        foreach (json_decode((string) file_get_contents(self::FILE), true, 512, JSON_THROW_ON_ERROR) as $row) {
            $canal = Canal::query()->find($row['canal_id']);

            if ($canal === null || $canal->name !== $row['canal']) {
                continue;
            }

            $user = User::query()->whereHas('canals', fn ($q) => $q->where('canals.id', $canal->id))->first();

            if ($user === null) {
                continue;
            }

            $items = array_values(array_filter(
                $row['items'],
                fn (array $item) => ($item['end_date'] ?: $item['date']) >= $today && ! $this->isAlreadyEvent($canal, $item),
            ));

            if ($items !== []) {
                $publisher->publish($canal, $user, $items, [
                    'label' => preg_replace('/^www\./', '', (string) parse_url($row['url'], PHP_URL_HOST)),
                    'url' => $row['url'],
                ]);
            }

            NoticeSource::query()
                ->where('canal_id', $canal->id)
                ->where('url', $row['url'])
                ->update(['draft' => null, 'loaded_at' => now(), 'published_at' => now(), 'last_error' => null]);
        }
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
