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
        Schema::create('collaboration_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_open')->default(false)->index();
            $table->unsignedInteger('required_collaborators')->default(5);
            $table->string('closure_reason')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('collaboration_settings');
    }
};

