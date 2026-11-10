<?php

use App\Services\IconCatalogue;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('managed_icons', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->string('source_type', 30)->default('library')->index(); // 'library' or 'custom_svg'
            $table->string('library_name', 50)->nullable()->default('catalogue');
            $table->string('icon_identifier', 100)->nullable();
            $table->text('svg_content')->nullable();
            $table->string('file_path', 255)->nullable();
            $table->string('category', 50)->default('general')->index();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->integer('sort_order')->default(0)->index();
            $table->timestamps();

            $table->index(['category', 'is_active', 'sort_order']);
            $table->index(['is_active', 'sort_order']);
            $table->index(['source_type', 'is_active']);
        });

        // Add foreign key reference to managed_links table
        if (Schema::hasTable('managed_links')) {
            Schema::table('managed_links', function (Blueprint $table) {
                $table->foreignId('icon_id')->nullable()->after('icon')->constrained('managed_icons')->nullOnDelete();
            });
        }

        // Populate initial icons from the application's supported IconCatalogue
        $categoryMap = [
            'social' => ['linkedin', 'github', 'facebook', 'x', 'instagram', 'youtube', 'whatsapp'],
            'communication' => ['mail', 'phone', 'send', 'notifications'],
            'navigation' => ['home', 'menu', 'arrow_forward', 'arrow_back', 'expand_more', 'link', 'open_in_new', 'logout'],
            'business' => ['business', 'work', 'handshake', 'groups', 'person'],
            'technology' => ['code', 'devices', 'cloud', 'security', 'database', 'cloud_upload'],
            'location' => ['location'],
            'general' => [
                'dashboard', 'settings', 'support', 'star', 'article', 'check', 'close',
                'add', 'edit', 'delete', 'check-circle', 'warning', 'report', 'schedule',
                'search', 'upload', 'file', 'visibility', 'visibility_off'
            ],
        ];

        $now = now();
        $order = 1;

        foreach (IconCatalogue::list() as $iconKey) {
            $category = 'general';
            foreach ($categoryMap as $cat => $keys) {
                if (in_array($iconKey, $keys, true)) {
                    $category = $cat;
                    break;
                }
            }

            $name = Str::headline($iconKey);
            $slug = Str::slug($iconKey);
            $svgPath = IconCatalogue::getSvgPath($iconKey);

            $iconId = DB::table('managed_icons')->insertGetId([
                'name' => $name,
                'slug' => $slug,
                'source_type' => 'library',
                'library_name' => 'catalogue',
                'icon_identifier' => $iconKey,
                'svg_content' => $svgPath,
                'file_path' => null,
                'category' => $category,
                'description' => "Standard application {$name} icon from the built-in catalogue.",
                'is_active' => 1,
                'sort_order' => $order++,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // Synchronize existing links that already use this icon
            if (Schema::hasTable('managed_links')) {
                DB::table('managed_links')
                    ->where('icon', $iconKey)
                    ->update(['icon_id' => $iconId]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('managed_links') && Schema::hasColumn('managed_links', 'icon_id')) {
            Schema::table('managed_links', function (Blueprint $table) {
                $table->dropForeign(['icon_id']);
                $table->dropColumn('icon_id');
            });
        }

        Schema::dropIfExists('managed_icons');
    }
};
