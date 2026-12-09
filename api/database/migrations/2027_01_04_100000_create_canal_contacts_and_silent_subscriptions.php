<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kontakty nahrané správcom kanála. Len odtlačok adresy: zoznam
        // e-mailov členov zboru by prezrádzal vierovyznanie.
        Schema::create('canal_contacts', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('canal_id');
            $table->char('email_hash', 64)->index();
            // Meno od správcu, inak maskovaná adresa — aby sa v zozname vyznal.
            $table->string('name', 190);
            $table->unsignedBigInteger('added_by')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->unique(['canal_id', 'email_hash']);
            $table->foreign('canal_id')->references('id')->on('canals')->cascadeOnDelete();
        });

        // Adresy, ktorých majiteľ požiadal o výmaz — ďalší import ich preskočí.
        Schema::create('canal_contact_suppressions', function (Blueprint $table) {
            $table->char('email_hash', 64)->primary();
            $table->timestamp('created_at')->nullable();
        });

        // Administrátorom zastavený import kontaktov.
        Schema::table('canals', fn (Blueprint $table) => $table->timestamp('contacts_blocked_at')->nullable());

        // Tiché sledovanie: kanál je medzi sledovanými, e-maily nechodia.
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->boolean('silent')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', fn (Blueprint $table) => $table->dropColumn('silent'));
        Schema::dropIfExists('canal_contacts');
        Schema::dropIfExists('canal_contact_suppressions');
        Schema::table('canals', fn (Blueprint $table) => $table->dropColumn('contacts_blocked_at'));
    }
};
