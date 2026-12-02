<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Napojenie na firmu, ktorú v Accounte už používa niekto iný, musí najprv
 * niekto potvrdiť. Dovtedy si tu držíme len číslo žiadosti a jej stav.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->uuid('account_request_uuid')->nullable()->after('account_synced_at');
            $table->string('account_link_status', 20)->nullable()->after('account_request_uuid');
            $table->string('account_request_delivery', 20)->nullable()->after('account_link_status');
        });
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->dropColumn(['account_request_uuid', 'account_link_status', 'account_request_delivery']);
        });
    }
};
