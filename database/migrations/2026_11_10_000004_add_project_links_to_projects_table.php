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
        Schema::table('projects', function (Blueprint $table) {
            if (!Schema::hasColumn('projects', 'github_url')) {
                $table->string('github_url', 2048)->nullable()->after('live_url');
            }
            if (!Schema::hasColumn('projects', 'live_url')) {
                $table->string('live_url', 2048)->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            if (Schema::hasColumn('projects', 'github_url')) {
                $table->dropColumn('github_url');
            }
        });
    }
};
