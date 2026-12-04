<?php

use App\Models\Event;
use App\Services\Events\DuplicateEventMerger;
use App\Services\Imports\HtmlBodyCleaner;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Opravy po redakcii nadchádzajúcich podujatí, overené v pôvodných článkoch:
 * staré správy s vymysleným budúcim dátumom dostávajú termín zo zdroja,
 * duchovné obnovy v Marianke úplný zoznam termínov a zdvojený vianočný koncert
 * v Detve sa zlučuje do ručne pridaného #11476 (#11444 ide do koša).
 *
 * Termíny a popisy sa zapisujú mimo Eloquentu, aby oprava údajov nikomu
 * neposielala e-maily o zmene termínu. Záznam sa mení len vtedy, keď má názov,
 * začiatok aj popis ešte pôvodné.
 */
return new class extends Migration
{
    private const DUPLICATE = 11444;

    private const SURVIVOR = 11476;

    public function up(): void
    {
        $items = json_decode(
            file_get_contents(__DIR__.'/assets/2026_12_17_event_fixes/events.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        $cleaner = app(HtmlBodyCleaner::class);
        $updated = [];

        foreach ($items as $item) {
            $event = DB::table('events')->where('id', $item['id'])->whereNull('deleted_at')->first(['name', 'body', 'start_at']);

            if (! $event || $event->name !== $item['old_name'] || (string) $event->start_at !== $item['old_start_at']
                || md5((string) $event->body) !== $item['old_body_md5']) {
                continue;
            }

            $changes = ['updated_at' => now()];

            if (isset($item['start_at'])) {
                $changes['start_at'] = $item['start_at'];
                $changes['end_at'] = $item['end_at'];
            }

            if (isset($item['body'])) {
                $changes['body'] = $cleaner->cleanHtmlString($item['body']);
                $changes['body_rewritten_at'] = now();
            }

            DB::table('events')->where('id', $item['id'])->update($changes);
            $updated[$item['id']] = true;
        }

        // Duplicitu zahodíme len vtedy, keď ostávajúce podujatie už prevzalo jej údaje.
        if (isset($updated[self::SURVIVOR])) {
            $this->mergeDuplicate();
        }
    }

    public function down(): void
    {
        // Pôvodné údaje sa nevracajú.
    }

    private function mergeDuplicate(): void
    {
        $keep = Event::query()->find(self::SURVIVOR);
        $drop = Event::query()->find(self::DUPLICATE);
        $merger = app(DuplicateEventMerger::class);

        if (! $keep || ! $drop || ! $keep->start_at?->equalTo($drop->start_at) || $merger->referenceCount($drop) !== null) {
            return;
        }

        DB::transaction(fn () => $merger->mergeGroup($keep, [$drop]));
    }
};
