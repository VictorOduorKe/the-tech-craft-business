<?php

namespace Tests\Unit;

use App\Models\ManagedIcon;
use App\Models\ManagedLink;
use App\Services\IconCatalogue;
use App\Services\ManagedIconService;
use App\Services\SvgSanitizerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ManagedIconServiceTest extends TestCase
{
    use RefreshDatabase;

    private ManagedIconService $iconService;
    private SvgSanitizerService $sanitizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->iconService = app(ManagedIconService::class);
        $this->sanitizer = app(SvgSanitizerService::class);
    }

    public function test_svg_sanitizer_accepts_clean_svg(): void
    {
        $cleanSvg = '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>';
        $result = $this->sanitizer->sanitize($cleanSvg);

        $this->assertNotEmpty($result['inner_content']);
        $this->assertStringContainsString('d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"', $result['inner_content']);
        $this->assertSame('0 0 24 24', $result['viewbox']);
        $this->assertStringStartsWith('<svg', $result['full_svg']);
    }

    public function test_tiktok_svg_sanitization_inlines_css_classes_and_preserves_colors(): void
    {
        $tiktokSvg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" id="Layer_2" viewBox="0 0 352.28 398.67">
<defs>
<style>
.cls-2{fill:#fe2c55}
.cls-3{fill:#25f4ee}
</style>
</defs>
<g id="Layer_1-2">
<path d="M137.17 156.98v-15.56c-5.34-.73-10.76-1.18-16.29-1.18C54.23 140.24 0 194.47 0 261.13c0 40.9 20.43 77.09 51.61 98.97-20.12-21.6-32.46-50.53-32.46-82.31 0-65.7 52.69-119.28 118.03-120.81Z" class="cls-3"/>
<path d="M140.02 333c29.74 0 54-23.66 55.1-53.13l.11-263.2h48.08c-1-5.41-1.55-10.97-1.55-16.67h-65.67l-.11 263.2c-1.1 29.47-25.36 53.13-55.1 53.13-9.24 0-17.95-2.31-25.61-6.34C105.3 323.9 121.6 333 140.02 333ZM333.13 106V91.37c-18.34 0-35.43-5.45-49.76-14.8 12.76 14.65 30.09 25.22 49.76 29.43Z"/>
<path d="M283.38 76.57c-13.98-16.05-22.47-37-22.47-59.91h-17.59c4.63 25.02 19.48 46.49 40.06 59.91ZM120.88 205.92c-30.44 0-55.21 24.77-55.21 55.21 0 21.2 12.03 39.62 29.6 48.86-6.55-9.08-10.45-20.18-10.45-32.2 0-30.44 24.77-55.21 55.21-55.21 5.68 0 11.13.94 16.29 2.55v-67.05c-5.34-.73-10.76-1.18-16.29-1.18-.96 0-1.9.05-2.85.07v51.49c-5.16-1.61-10.61-2.55-16.29-2.55Z"/>
<path d="M333.13 106v51.04c-34.05 0-65.61-10.89-91.37-29.38v133.47c0 66.66-54.23 120.88-120.88 120.88-25.76 0-49.64-8.12-69.28-21.91 22.08 23.71 53.54 38.57 88.42 38.57 66.66 0 120.88-54.23 120.88-120.88V144.33c25.76 18.49 57.32 29.38 91.37 29.38v-65.68c-6.57 0-12.97-.71-19.14-2.03Z"/>
<path d="M241.76 261.13V127.66c25.76 18.49 57.32 29.38 91.37 29.38V106c-19.67-4.21-37-14.77-49.76-29.43-20.58-13.42-35.43-34.88-40.06-59.91h-48.08l-.11 263.2c-1.1 29.47-25.36 53.13-55.1 53.13-18.42 0-34.72-9.1-44.75-23.01-17.57-9.25-29.6-27.67-29.6-48.86 0-30.44 24.77-55.21 55.21-55.21 5.68 0 11.13.94 16.29 2.55v-51.49C71.83 158.5 19.14 212.08 19.14 277.78c0 31.78 12.34 60.71 32.46 82.31C71.23 373.87 95.12 382 120.88 382c66.65 0 120.88-54.23 120.88-120.88Z"/>
</g>
</svg>
SVG;

        $result = $this->sanitizer->sanitize($tiktokSvg);

        $this->assertSame('0 0 352.28 398.67', $result['viewbox']);
        $this->assertStringContainsString('fill="#25f4ee"', $result['full_svg']);
        $this->assertStringContainsString('class="cls-3"', $result['full_svg']);
        $this->assertStringNotContainsString('<style', $result['full_svg']);
        $this->assertStringContainsString('width="24"', $result['full_svg']);
        $this->assertStringContainsString('height="24"', $result['full_svg']);
    }

    public function test_multicolor_svg_preserves_all_distinct_colors(): void
    {
        $multicolorSvg = <<<SVG
<svg viewBox="0 0 100 100">
    <path d="M0 0h50v50H0z" fill="#ff0000"/>
    <path d="M50 0h50v50H50z" fill="#00ff00"/>
    <path d="M0 50h50v50H0z" fill="#0000ff"/>
</svg>
SVG;

        $result = $this->sanitizer->sanitize($multicolorSvg);

        $this->assertStringContainsString('fill="#ff0000"', $result['full_svg']);
        $this->assertStringContainsString('fill="#00ff00"', $result['full_svg']);
        $this->assertStringContainsString('fill="#0000ff"', $result['full_svg']);
    }

    public function test_svg_sanitizer_blocks_scripts_and_malicious_handlers(): void
    {
        $scriptSvg = '<svg viewBox="0 0 24 24"><script>alert(document.cookie)</script><path d="M0 0"/></svg>';
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('SVG contains disallowed executable elements');

        $this->sanitizer->sanitize($scriptSvg);
    }

    public function test_svg_sanitizer_blocks_inline_event_handlers(): void
    {
        $handlerSvg = '<svg viewBox="0 0 24 24" onload="alert(1)"><path d="M0 0"/></svg>';
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('SVG contains disallowed inline event handlers');

        $this->sanitizer->sanitize($handlerSvg);
    }

    public function test_svg_sanitizer_rejects_oversized_payloads(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('SVG file size exceeds the maximum permitted limit of 64 KB.');

        $hugeSvg = '<svg>' . str_repeat('<!-- padding -->', 6000) . '<path d="M0 0"/></svg>';
        $this->sanitizer->sanitize($hugeSvg);
    }

    public function test_svg_sanitizer_rejects_invalid_or_non_svg_content(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->sanitizer->sanitize('<div>Not an SVG element</div>');
    }

    public function test_register_library_icon(): void
    {
        $icon = $this->iconService->registerLibraryIcon([
            'name' => 'Custom Twitter Link',
            'icon_identifier' => 'x',
            'category' => 'social',
            'description' => 'Twitter/X link icon',
        ]);

        $this->assertInstanceOf(ManagedIcon::class, $icon);
        $this->assertSame(ManagedIcon::SOURCE_LIBRARY, $icon->source_type);
        $this->assertSame('x', $icon->icon_identifier);
        $this->assertSame('custom-twitter-link', $icon->slug);
        $this->assertNotEmpty($icon->svg_content);
        $this->assertTrue($icon->is_active);
    }

    public function test_register_library_icon_fails_for_invalid_identifier(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("does not exist in the supported catalogue");

        $this->iconService->registerLibraryIcon([
            'name' => 'Invalid Icon',
            'icon_identifier' => 'non_existent_icon_xyz_123',
            'category' => 'general',
        ]);
    }

    public function test_register_custom_svg_string(): void
    {
        $rawSvg = '<svg viewBox="0 0 32 32"><circle cx="16" cy="16" r="14" fill="#25f4ee"/></svg>';

        $icon = $this->iconService->registerCustomSvg([
            'name' => 'Cyan Circle Badge',
            'category' => 'general',
            'svg_content' => $rawSvg,
            'description' => 'A custom badge icon',
        ]);

        $this->assertInstanceOf(ManagedIcon::class, $icon);
        $this->assertSame(ManagedIcon::SOURCE_CUSTOM_SVG, $icon->source_type);
        $this->assertSame('cyan-circle-badge', $icon->slug);
        $this->assertStringContainsString('circle', $icon->renderable_inner_svg);
        $this->assertNotNull($icon->file_path);
        $this->assertNotNull($icon->storage_url);
        $this->assertStringContainsString('/storage/icons/', $icon->storage_url);
        $this->assertFileExists(public_path('storage/' . $icon->file_path));

        // Clean up created file
        if (File::exists(public_path('storage/' . $icon->file_path))) {
            File::delete(public_path('storage/' . $icon->file_path));
        }
    }

    public function test_get_svg_path_resolves_custom_and_library_icons(): void
    {
        $icon = ManagedIcon::create([
            'name' => 'Rocket Ship',
            'slug' => 'rocket-ship',
            'source_type' => ManagedIcon::SOURCE_CUSTOM_SVG,
            'category' => 'technology',
            'svg_content' => '<path d="M12 2.5L2 14.5h7v7h6v-7h7L12 2.5z"/>',
            'is_active' => true,
        ]);

        $this->iconService->clearCache();

        // Resolves registered custom icon
        $resolvedSvg = $this->iconService->getSvgPath('rocket-ship');
        $this->assertNotNull($resolvedSvg);
        $this->assertStringContainsString('d="M12 2.5L2 14.5h7v7h6v-7h7L12 2.5z"', $resolvedSvg);

        // Resolves catalogue fallback icon
        $fallbackSvg = $this->iconService->getSvgPath('github');
        $this->assertNotNull($fallbackSvg);
    }

    public function test_delete_is_prevented_when_icon_is_in_use(): void
    {
        $icon = ManagedIcon::create([
            'name' => 'Active Corporate Icon',
            'slug' => 'active-corp-icon',
            'source_type' => ManagedIcon::SOURCE_LIBRARY,
            'icon_identifier' => 'globe',
            'svg_content' => IconCatalogue::getSvgPath('globe') ?? '<path d="M0 0"/>',
            'category' => 'navigation',
            'is_active' => true,
        ]);

        // Create a link assigned to this icon
        $link = ManagedLink::create([
            'name' => 'Corporate Portal',
            'url' => 'https://example.com/portal',
            'category' => 'website',
            'icon' => $icon->slug,
            'icon_id' => $icon->id,
            'is_active' => true,
        ]);

        $this->assertTrue($icon->isInUse());
        $this->assertSame(1, $icon->usageCount());

        $result = $this->iconService->delete($icon);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('currently assigned to 1 website link(s)', $result['message']);
        $this->assertDatabaseHas('managed_icons', ['id' => $icon->id]);
    }

    public function test_delete_succeeds_when_icon_is_not_in_use(): void
    {
        $icon = ManagedIcon::create([
            'name' => 'Temporary Icon',
            'slug' => 'temporary-icon',
            'source_type' => ManagedIcon::SOURCE_LIBRARY,
            'icon_identifier' => 'work',
            'svg_content' => IconCatalogue::getSvgPath('work'),
            'category' => 'general',
            'is_active' => true,
        ]);

        $this->assertFalse($icon->isInUse());
        $result = $this->iconService->delete($icon);

        $this->assertTrue($result['success']);
        $this->assertDatabaseMissing('managed_icons', ['id' => $icon->id]);
    }

    public function test_toggle_active_status(): void
    {
        $icon = ManagedIcon::create([
            'name' => 'Toggle Icon',
            'slug' => 'toggle-icon',
            'source_type' => ManagedIcon::SOURCE_LIBRARY,
            'icon_identifier' => 'check',
            'svg_content' => IconCatalogue::getSvgPath('check'),
            'category' => 'general',
            'is_active' => true,
        ]);

        $toggled = $this->iconService->toggleActive($icon);
        $this->assertFalse($toggled->is_active);

        $toggledAgain = $this->iconService->toggleActive($icon);
        $this->assertTrue($toggledAgain->is_active);
    }
}
