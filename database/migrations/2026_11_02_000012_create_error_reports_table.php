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
        Schema::create('error_reports', function (Blueprint $table) {
            $table->id();
            $table->char('error_uuid', 36)->unique()->index();
            $table->string('source', 30)->index(); // 'frontend' or 'backend'
            $table->string('severity', 30)->index(); // 'info', 'warning', 'error', 'critical'
            $table->string('category', 100)->index();
            $table->text('message');
            $table->longText('stack_trace')->nullable();
            $table->string('route_or_url', 500)->nullable()->index();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('occurrence_count')->default(1);
            $table->timestamp('first_seen_at')->useCurrent();
            $table->timestamp('last_seen_at')->useCurrent()->index();
            $table->string('status', 30)->default('new')->index(); // 'new', 'reviewed', 'resolved', 'archived'
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('error_reports');
    }
};
