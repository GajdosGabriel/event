<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notice_source_assessments', function (Blueprint $table) {
            $table->dateTime('assessed_at')->change();
            $table->dateTime('next_review_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('notice_source_assessments', function (Blueprint $table) {
            $table->timestamp('assessed_at')->change();
            $table->timestamp('next_review_at')->nullable()->change();
        });
    }
};
