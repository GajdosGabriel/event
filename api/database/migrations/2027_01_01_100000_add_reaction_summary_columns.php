<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sumár po akcii (app:event-reaction-summary): o ktorej akcii už odišiel a kedy na adresu. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->timestamp('reaction_summary_at')->nullable();
        });

        Schema::table('canal_invitations', function (Blueprint $table) {
            $table->timestamp('reaction_summary_at')->nullable();
            $table->index(['email', 'reaction_summary_at']);
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('reaction_summary_at');
        });

        Schema::table('canal_invitations', function (Blueprint $table) {
            $table->dropIndex(['email', 'reaction_summary_at']);
            $table->dropColumn('reaction_summary_at');
        });
    }
};
