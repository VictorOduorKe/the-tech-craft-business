<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_addresses', function (Blueprint $table) {
            $table->id();
            $table->string('address_label', 100);
            $table->string('address_line', 255);
            $table->string('city', 100);
            $table->string('county', 100)->nullable();
            $table->string('country', 100)->default('Kenya');
            $table->string('postal_code', 50)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email', 255)->nullable();
            $table->text('map_url')->nullable();
            $table->boolean('is_primary')->default(false)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->integer('display_order')->default(0)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_addresses');
    }
};

