<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Odhlásenie z „Prídem" (aj bez účtu) a evidencia, že sa o ňom organizátor dozvedel. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_interests', function (Blueprint $table) {
            $table->string('cancel_token', 64)->nullable();
            $table->timestamp('organizer_notified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('event_interests', function (Blueprint $table) {
            $table->dropColumn(['cancel_token', 'organizer_notified_at']);
        });
    }
};
