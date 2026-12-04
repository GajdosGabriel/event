<?php

use App\Services\Imports\HtmlBodyCleaner;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Redakčná úprava textov nadchádzajúcich podujatí: gramatika a preklepy,
 * odstránenie zvyškov z importu („Ďalšie podujatia“, kategórie, prepisy
 * plagátov), pútavejšie úvody a zaujímavosti.
 *
 * Zapisuje sa mimo Eloquentu, aby úprava textu nikomu neposielala e-maily.
 * Záznam sa mení len vtedy, keď má popis aj názov ešte pôvodné — medzičasom
 * ručne upravené podujatie ostane tak. `body_rewritten_at` bráni importu
 * prepísať nový popis surovým textom zo zdroja.
 */
return new class extends Migration
{
    public function up(): void
    {
        $items = json_decode(
            file_get_contents(__DIR__.'/assets/2026_12_16_texts/events.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        $cleaner = app(HtmlBodyCleaner::class);

        foreach ($items as $item) {
            $event = DB::table('events')->where('id', $item['id'])->whereNull('deleted_at')->first(['name', 'body']);

            if (! $event || $event->name !== $item['old_name'] || md5((string) $event->body) !== $item['old_body_md5']) {
                continue;
            }

            $changes = ['updated_at' => now()];

            if (isset($item['name'])) {
                $changes['name'] = $item['name'];
                $changes['slug'] = Str::slug($item['name']);
            }

            if (isset($item['body'])) {
                $changes['body'] = $cleaner->cleanHtmlString($item['body']);
                $changes['body_rewritten_at'] = now();
            }

            DB::table('events')->where('id', $item['id'])->update($changes);
        }
    }

    public function down(): void
    {
        // Pôvodné texty sa nevracajú.
    }
};
