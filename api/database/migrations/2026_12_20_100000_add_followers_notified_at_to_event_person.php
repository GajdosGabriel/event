<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** „Daj mi vedieť" pri osobe: o každej väzbe osoby na podujatie píšeme sledovateľom najviac raz. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_person', function (Blueprint $table) {
            $table->timestamp('followers_notified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('event_person', function (Blueprint $table) {
            $table->dropColumn('followers_notified_at');
        });
    }
};
