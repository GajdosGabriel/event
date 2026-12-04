<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Osoby, ktoré na podujatiach pôsobia — uvedené v pozvánke, názve alebo na
 * plagáte. Nie sú to používatelia; vlastný kanál osoby je len nepovinná väzba.
 *
 * Samotné väzby doplní `app:persons-detect` z plánovača, po dávkach.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('persons', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 190)->unique();
            $table->string('prefix', 80)->nullable();
            $table->string('first_name', 80);
            $table->string('last_name', 100);
            $table->string('suffix', 80)->nullable();
            $table->string('name', 180);
            $table->string('normalized_name', 180)->index();
            $table->string('bio', 600)->nullable();
            $table->unsignedInteger('canal_id')->nullable();
            // null = rozpoznaná automaticky a ešte neskontrolovaná.
            $table->timestamp('verified_at')->nullable();
            // Nezobrazovať a nepriraďovať (nie je to účinkujúci, nechce byť uvedený).
            // Záznam ostáva, aby ju rozpoznávanie nezaložilo znova.
            $table->timestamp('ignored_at')->nullable();
            $table->timestamps();

            $table->foreign('canal_id')->references('id')->on('canals')->nullOnDelete();
        });

        Schema::create('person_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->string('name', 180);
            $table->string('normalized_name', 180)->index();
            $table->timestamps();

            $table->unique(['person_id', 'normalized_name']);
        });

        Schema::create('event_person', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('event_id');
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->string('role', 20);
            // Rola slovami zdroja („hlavný celebrant", „vedúca chvál").
            $table->string('role_label', 150)->nullable();
            // meta | title | body | poster | ai | manual
            $table->string('source', 10);
            $table->unsignedTinyInteger('confidence');
            $table->string('matched_text', 150)->nullable();
            // Ručne odobratá väzba — rozpoznávanie ju už nevráti.
            $table->timestamp('removed_at')->nullable();
            $table->timestamps();

            $table->foreign('event_id')->references('id')->on('events')->cascadeOnDelete();
            $table->unique(['event_id', 'person_id']);
            $table->index(['person_id', 'removed_at']);
        });

        Schema::table('events', function (Blueprint $table) {
            $table->timestamp('persons_checked_at')->nullable()->index();
            $table->char('persons_hash', 32)->nullable();
            $table->timestamp('persons_ai_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['persons_checked_at', 'persons_hash', 'persons_ai_at']);
        });
        Schema::dropIfExists('event_person');
        Schema::dropIfExists('person_aliases');
        Schema::dropIfExists('persons');
    }
};
