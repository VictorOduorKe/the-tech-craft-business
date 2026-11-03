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
        Schema::create('security_alert_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('security_event_id')->constrained('security_events')->cascadeOnDelete();
            $table->string('recipient_email', 255)->index();
            $table->string('notification_channel', 50)->default('mail');
            $table->string('delivery_status', 30)->default('sent')->index(); // sent, failed
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('security_alert_notifications');
    }
};

