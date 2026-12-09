<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // „Pečiatka“ kanála: stojí jeho web za sledovanie oznamov? Viaže sa na
        // adresu webu — po jej zmene sa posúdi znova.
        Schema::create('notice_source_assessments', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('canal_id')->unique();
            $table->foreign('canal_id')->references('id')->on('canals')->cascadeOnDelete();
            $table->string('website', 500);
            $table->string('website_hash', 40);
            // worthwhile, not_worthwhile, inactive, unreachable
            $table->string('verdict', 20);
            $table->string('source_url', 500)->nullable();
            $table->string('reason')->nullable();
            $table->json('signals')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('assessed_at');
            $table->timestamp('next_review_at')->nullable();
            $table->timestamps();
        });

        Schema::table('notice_sources', function (Blueprint $table) {
            // Zdroj založilo automatické posúdenie webu; len také sa pri zmene
            // adresy webu prepisujú. Ručne pridané ostávajú, ako sú.
            $table->boolean('auto')->default(false)->after('note');
        });
    }

    public function down(): void
    {
        Schema::table('notice_sources', fn (Blueprint $table) => $table->dropColumn('auto'));
        Schema::dropIfExists('notice_source_assessments');
    }
};
