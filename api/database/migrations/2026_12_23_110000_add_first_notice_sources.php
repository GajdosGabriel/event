<?php

use App\Models\Canal;
use App\Models\NoticeSource;
use Illuminate\Database\Migrations\Migration;

/**
 * Prvá várka zdrojov oznamov: vytipované weby organizácií a ručný výber
 * nepravidelných akcií z ich textu stiahnutého 5. 12. 2026 (bez OpenAI).
 *
 * Nič sa nezverejňuje — položky čakajú na schválenie v administrácii
 * (Zdroje oznamov). Bežné omše, týždenné stretnutia, úmysly omší a akcie
 * cudzích organizátorov sú vynechané.
 *
 * Riadok vzniká len vtedy, keď kanál ešte sedí ID aj názvom. Už minulé
 * termíny sa do návrhu nedostanú.
 */
return new class extends Migration
{
    private const FILE = __DIR__.'/assets/2026_12_23_notices/sources.json';

    public function up(): void
    {
        $today = now('Europe/Bratislava')->toDateString();

        foreach (json_decode((string) file_get_contents(self::FILE), true, 512, JSON_THROW_ON_ERROR) as $row) {
            $canal = Canal::query()->find($row['canal_id']);

            if ($canal === null || $canal->name !== $row['canal']) {
                continue;
            }

            if (NoticeSource::query()->where('canal_id', $canal->id)->where('url', $row['url'])->exists()) {
                continue;
            }

            $items = array_values(array_filter(
                $row['items'],
                fn (array $item) => ($item['end_date'] ?: $item['date']) >= $today,
            ));

            NoticeSource::query()->create([
                'canal_id' => $canal->id,
                'url' => $row['url'],
                'note' => $row['note'],
                'draft' => $items === [] ? null : [
                    'title' => preg_replace('/^www\./', '', (string) parse_url($row['url'], PHP_URL_HOST)),
                    'items' => $items,
                ],
            ]);
        }
    }

    public function down(): void
    {
        // Zoznam spravuje super-admin; návrat zmaže až samotná tabuľka.
    }
};
