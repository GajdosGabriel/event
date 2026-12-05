<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Oznam (`events.format = notice`) — úzka položka zborového programu. A „Prídem"
 * bez e-mailu: domáci cirkevník nechá len meno.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('format', 20)->default('event')->after('status');
            $table->index(['canal_id', 'format', 'start_at'], 'events_canal_format_start_index');
        });

        Schema::table('event_interests', function (Blueprint $table) {
            $table->string('email', 190)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropIndex('events_canal_format_start_index');
            $table->dropColumn('format');
        });
    }
};
