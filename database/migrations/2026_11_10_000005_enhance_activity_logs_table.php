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
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->string('event_type', 50)->nullable()->index()->after('action');
            $table->string('module', 50)->nullable()->index()->after('event_type');
            $table->string('description', 500)->nullable()->after('module');
            $table->string('status', 20)->default('success')->index()->after('description');
            $table->string('correlation_id', 64)->nullable()->index()->after('status');
            $table->json('metadata')->nullable()->after('payload');

            $table->index(['module', 'created_at']);
            $table->index(['event_type', 'created_at']);
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex(['module', 'created_at']);
            $table->dropIndex(['event_type', 'created_at']);
            $table->dropIndex(['status', 'created_at']);

            $table->dropColumn([
                'event_type',
                'module',
                'description',
                'status',
                'correlation_id',
                'metadata',
            ]);
        });
    }
};
