<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('job_sources', function (Blueprint $table) {
            $table->unique(['name', 'type']);
        });

        Schema::table('search_runs', function (Blueprint $table) {
            $table->index(['user_id', 'started_at']);
        });

        Schema::table('job_listings', function (Blueprint $table) {
            $table->index(['company', 'published_at']);
            $table->index(['work_type', 'location']);
        });

        Schema::table('job_source_listings', function (Blueprint $table) {
            $table->index(['job_source_id', 'retrieved_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('job_source_listings', function (Blueprint $table) {
            $table->dropIndex(['job_source_id', 'retrieved_at']);
        });

        Schema::table('job_listings', function (Blueprint $table) {
            $table->dropIndex(['company', 'published_at']);
            $table->dropIndex(['work_type', 'location']);
        });

        Schema::table('search_runs', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'started_at']);
        });

        Schema::table('job_sources', function (Blueprint $table) {
            $table->dropUnique(['name', 'type']);
        });
    }
};
