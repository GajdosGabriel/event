<?php

namespace App\Console\Commands;

use App\Services\Canals\CanalContacts;
use Illuminate\Console\Command;

/** Kontakty, ktorých majiteľ sa do roka nezaregistroval, nedržíme ďalej. */
class PruneCanalContacts extends Command
{
    protected $signature = 'app:canal-contacts-prune';

    protected $description = 'Delete uploaded canal contacts that did not register within a year';

    public function handle(CanalContacts $contacts): int
    {
        $this->info('Canal contacts pruned: '.$contacts->prune());

        return self::SUCCESS;
    }
}
