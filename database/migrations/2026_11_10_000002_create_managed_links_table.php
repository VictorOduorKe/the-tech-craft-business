<?php

use App\Models\ManagedLink;
use App\Models\SocialLink;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('managed_links', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->text('url');
            $table->string('category', 50)->default('custom')->index();
            $table->text('description')->nullable();
            $table->string('icon', 50)->nullable();
            $table->string('display_label', 120)->nullable();
            $table->boolean('open_in_new_tab')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->integer('sort_order')->default(0)->index();
            $table->timestamps();

            $table->index(['category', 'is_active', 'sort_order']);
            $table->index(['is_active', 'sort_order']);
        });

        // Migrate existing social_links into managed_links seamlessly
        try {
            if (Schema::hasTable('social_links')) {
                $existing = SocialLink::all();
                foreach ($existing as $social) {
                    $slug = Str::slug('social-' . ($social->platform ?: 'link-' . $social->id));
                    ManagedLink::firstOrCreate(
                        ['slug' => $slug],
                        [
                            'name' => $social->platform ?: 'Social Link',
                            'url' => $social->url,
                            'category' => 'social',
                            'icon' => $social->icon ?: 'link',
                            'display_label' => $social->label ?: $social->platform,
                            'open_in_new_tab' => true,
                            'is_active' => (bool) $social->is_active,
                            'sort_order' => (int) ($social->order_index ?? 0),
                            'description' => 'Migrated from social media settings',
                        ]
                    );
                }
            }
        } catch (\Throwable $e) {
            // Log or ignore if table is empty
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('managed_links');
    }
};
