<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Odtlačok sa odteraz počíta bez denných riadkov (dnešný dátum, meniny,
 * liturgický kalendár), starý sa s ním porovnať nedá. Prvá kontrola po
 * nasadení uloží nové východisko a AI nevolá.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('notice_sources')->update(['content_hash' => null, 'last_checked_at' => null]);
    }

    public function down(): void
    {
        // Východisko si kontrola vytvorí sama.
    }
};
