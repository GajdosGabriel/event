<?php

namespace App\Console\Commands;

use App\Models\Canal;
use App\Models\User;
use App\Services\Notices\NoticePublisher;
use Illuminate\Console\Command;

/**
 * Oznamy kanála zo súboru JSON. Opakovaný beh položky s rovnakým termínom
 * a názvom aktualizuje.
 *
 * {"source": {"label": "…", "url": "…"},
 *  "items": [{"name": "…", "date": "2026-12-08", "time": "17:30", "end_date": null,
 *             "note": "…", "place": null, "category": "women", "signup": true}]}
 */
class ImportNotices extends Command
{
    protected $signature = 'app:notices-import {canal : ID kanála} {file : Cesta k JSON súboru} {--user= : ID autora záznamov}';

    protected $description = 'Import canal notices (church bulletin items) from a JSON file';

    public function handle(NoticePublisher $publisher): int
    {
        $canal = Canal::query()->find($this->argument('canal'));
        $file = (string) $this->argument('file');
        $payload = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        if ($canal === null || ! is_array($payload['items'] ?? null)) {
            $this->error('Kanál neexistuje alebo súbor nie je platný JSON s kľúčom „items".');

            return self::FAILURE;
        }

        $user = $this->option('user')
            ? User::query()->find($this->option('user'))
            : User::query()->whereHas('canals', fn ($q) => $q->where('canals.id', $canal->id))->first();

        if ($user === null) {
            $this->error('Kanál nemá používateľa — zadajte --user.');

            return self::FAILURE;
        }

        $result = $publisher->publish($canal, $user, $payload['items'], $payload['source'] ?? []);

        $this->info(sprintf('Oznamy: %d nových, %d aktualizovaných.', $result['created'], $result['updated']));

        return self::SUCCESS;
    }
}
