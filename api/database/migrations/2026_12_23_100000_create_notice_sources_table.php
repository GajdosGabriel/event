<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Vytipované weby organizácií, z ktorých super-admin na požiadanie načíta
 * oznamy. `draft` je posledné načítanie čakajúce na schválenie.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notice_sources', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('canal_id');
            $table->foreign('canal_id')->references('id')->on('canals')->cascadeOnDelete();
            $table->string('url', 500);
            $table->string('note')->nullable();
            $table->json('draft')->nullable();
            $table->timestamp('loaded_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->string('last_error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notice_sources');
    }
};
