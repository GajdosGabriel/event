<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dokumenty odkazované zo stránky zdroja oznamov: nový PDF pod rovnakým textom
 * odkazu by porovnanie textu neodhalilo. `documents` null = ešte bez východiska.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notice_sources', function (Blueprint $table) {
            $table->json('documents')->nullable()->after('content_hash');
            $table->string('new_document_url', 1000)->nullable()->after('documents');
            $table->timestamp('new_document_at')->nullable()->after('new_document_url');
        });
    }

    public function down(): void
    {
        Schema::table('notice_sources', function (Blueprint $table) {
            $table->dropColumn(['documents', 'new_document_url', 'new_document_at']);
        });
    }
};
