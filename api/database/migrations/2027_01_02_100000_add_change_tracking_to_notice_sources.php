<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Denná lacná kontrola webov zdrojov oznamov: hash textu stránky ukáže, či sa
 * web zmenil (AI sa volá len vtedy), a história kontrol je podklad na odhad,
 * ako často sa ktorý web mení.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notice_sources', function (Blueprint $table) {
            $table->string('content_hash', 40)->nullable()->after('last_error');
            $table->timestamp('last_checked_at')->nullable()->after('content_hash');
            $table->timestamp('last_changed_at')->nullable()->after('last_checked_at');
            $table->unsignedSmallInteger('estimated_interval_days')->nullable()->after('last_changed_at');
        });

        Schema::create('notice_source_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notice_source_id')->constrained()->cascadeOnDelete();
            $table->timestamp('checked_at');
            $table->boolean('failed')->default(false);
            // Prvá kontrola len uloží východisko, nie je to zmena.
            $table->boolean('changed')->default(false);
            $table->boolean('ai_called')->default(false);
            $table->unsignedSmallInteger('found')->default(0);
            $table->string('error')->nullable();
            $table->index(['notice_source_id', 'checked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notice_source_checks');

        Schema::table('notice_sources', function (Blueprint $table) {
            $table->dropColumn(['content_hash', 'last_checked_at', 'last_changed_at', 'estimated_interval_days']);
        });
    }
};
