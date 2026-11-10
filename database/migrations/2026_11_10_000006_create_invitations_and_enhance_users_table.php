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
        // 1. Enhance users table with blocking and activity tracking metadata
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'blocked_at')) {
                $table->timestamp('blocked_at')->nullable()->after('status');
            }
            if (!Schema::hasColumn('users', 'blocked_by')) {
                $table->unsignedBigInteger('blocked_by')->nullable()->after('blocked_at');
                $table->foreign('blocked_by')->references('id')->on('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('users', 'blocked_reason')) {
                $table->text('blocked_reason')->nullable()->after('blocked_by');
            }
            if (!Schema::hasColumn('users', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable()->after('email_verified_at');
            }
        });

        // 2. Create invitations table for secure token-based account onboarding
        if (!Schema::hasTable('invitations')) {
            Schema::create('invitations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('application_id')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('email', 255);
                $table->string('name', 255);
                $table->string('category', 50); // partner, collaborator, volunteer, admin, etc.
                $table->string('token_hash', 64)->index();
                $table->string('status', 30)->default('pending'); // pending, accepted, expired, revoked
                $table->unsignedBigInteger('invited_by')->nullable();
                $table->timestamp('expires_at');
                $table->timestamp('accepted_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->foreign('application_id')->references('id')->on('applications')->nullOnDelete();
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                $table->foreign('invited_by')->references('id')->on('users')->nullOnDelete();

                $table->index(['email', 'status'], 'idx_invitations_email_status');
                $table->index(['category', 'status'], 'idx_invitations_category_status');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invitations');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'blocked_by')) {
                $table->dropForeign(['blocked_by']);
                $table->dropColumn('blocked_by');
            }
            if (Schema::hasColumn('users', 'blocked_at')) {
                $table->dropColumn('blocked_at');
            }
            if (Schema::hasColumn('users', 'blocked_reason')) {
                $table->dropColumn('blocked_reason');
            }
            if (Schema::hasColumn('users', 'last_login_at')) {
                $table->dropColumn('last_login_at');
            }
        });
    }
};
