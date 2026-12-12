<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * História naposledy pozretých podujatí a kanálov pre prihlásených používateľov.
 *
 * Zložený primárny kľúč (user_id, viewable_type, viewable_id) zaručuje
 * deduplikáciu cez upsert bez rastu duplicitných riadkov. Expirované podujatia
 * sa neukladajú (resp. priebežne mažú) — hlavný účel je rýchly prístup ku
 * kanálom a možnosť dať si na ne odber.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_recent_views', function (Blueprint $table) {
            $table->unsignedInteger('user_id');
            $table->string('viewable_type', 16);
            $table->unsignedInteger('viewable_id');
            $table->timestamp('viewed_at');

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->primary(['user_id', 'viewable_type', 'viewable_id'], 'user_recent_views_pk');
            $table->index(['user_id', 'viewable_type', 'viewed_at'], 'user_recent_views_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_recent_views');
    }
};
