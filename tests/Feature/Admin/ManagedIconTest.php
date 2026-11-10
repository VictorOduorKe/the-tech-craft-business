<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\ManagedIcon;
use App\Models\ManagedLink;
use App\Models\User;
use App\Services\IconCatalogue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ManagedIconTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $collaborator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => UserRole::ADMIN,
            'status' => UserStatus::ACTIVE,
            'password' => bcrypt('AdminPass123!'),
        ]);

        $this->collaborator = User::factory()->create([
            'role' => UserRole::COLLABORATOR,
            'status' => UserStatus::ACTIVE,
            'password' => bcrypt('CollabPass123!'),
        ]);
    }

    public function test_guests_and_collaborators_are_forbidden(): void
    {
        $this->get(route('admin.icons.index'))
            ->assertRedirect(route('login'));

        $this->actingAs($this->collaborator)
            ->get(route('admin.icons.index'))
            ->assertForbidden();

        $this->actingAs($this->collaborator)
            ->get(route('admin.icons.create'))
            ->assertForbidden();
    }

    public function test_admin_can_view_icons_index(): void
    {
        $icon = ManagedIcon::create([
            'name' => 'Test Index Icon',
            'slug' => 'test-index-icon',
            'source_type' => ManagedIcon::SOURCE_LIBRARY,
            'icon_identifier' => 'home',
            'svg_content' => IconCatalogue::getSvgPath('home'),
            'category' => 'navigation',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.icons.index'));

        $response->assertOk()
            ->assertSee('Icon Management')
            ->assertSee('Test Index Icon');
    }

    public function test_admin_can_search_and_filter_icons(): void
    {
        ManagedIcon::create([
            'name' => 'Unique Special Alpha Icon',
            'slug' => 'unique-special-alpha-icon',
            'source_type' => ManagedIcon::SOURCE_LIBRARY,
            'icon_identifier' => 'star',
            'svg_content' => IconCatalogue::getSvgPath('star'),
            'category' => 'general',
            'is_active' => true,
        ]);

        ManagedIcon::create([
            'name' => 'Ordinary Beta Icon',
            'slug' => 'ordinary-beta-icon',
            'source_type' => ManagedIcon::SOURCE_LIBRARY,
            'icon_identifier' => 'check',
            'svg_content' => IconCatalogue::getSvgPath('check'),
            'category' => 'general',
            'is_active' => true,
        ]);

        $searchResponse = $this->actingAs($this->admin)
            ->get(route('admin.icons.index', ['q' => 'Alpha']));

        $searchResponse->assertOk()
            ->assertSee('Unique Special Alpha Icon')
            ->assertDontSee('Ordinary Beta Icon');
    }

    public function test_admin_can_register_library_icon(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.icons.store'), [
                'name' => 'Brand New Instagram',
                'source_type' => 'library',
                'icon_identifier' => 'instagram',
                'category' => 'social',
                'description' => 'Official Instagram icon',
                'is_active' => '1',
            ]);

        $response->assertRedirect(route('admin.icons.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('managed_icons', [
            'name' => 'Brand New Instagram',
            'icon_identifier' => 'instagram',
            'category' => 'social',
        ]);
    }

    public function test_admin_cannot_register_invalid_library_icon(): void
    {
        $response = $this->actingAs($this->admin)
            ->from(route('admin.icons.create'))
            ->post(route('admin.icons.store'), [
                'name' => 'Fake Icon',
                'source_type' => 'library',
                'icon_identifier' => 'completely_fake_icon_identifier_404',
                'category' => 'general',
            ]);

        $response->assertRedirect(route('admin.icons.create'))
            ->assertSessionHasErrors(['icon_identifier']);
    }

    public function test_admin_can_upload_custom_svg_icon(): void
    {
        $svgMarkup = '<svg viewBox="0 0 24 24"><path d="M12 2L2 22h20L12 2z"/></svg>';

        $response = $this->actingAs($this->admin)
            ->post(route('admin.icons.store'), [
                'name' => 'Custom Triangle Logo',
                'source_type' => 'custom_svg',
                'svg_content' => $svgMarkup,
                'category' => 'technology',
                'description' => 'Custom triangle logo for our tech hub',
                'is_active' => '1',
            ]);

        $response->assertRedirect(route('admin.icons.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('managed_icons', [
            'name' => 'Custom Triangle Logo',
            'source_type' => 'custom_svg',
            'category' => 'technology',
        ]);

        $created = ManagedIcon::where('name', 'Custom Triangle Logo')->first();
        $this->assertNotNull($created);
        $this->assertTrue(\Illuminate\Support\Facades\Storage::disk('public')->exists($created->file_path));

        // Clean up file
        \Illuminate\Support\Facades\Storage::disk('public')->delete($created->file_path);
    }

    public function test_admin_can_toggle_icon_active_status(): void
    {
        $icon = ManagedIcon::create([
            'name' => 'Toggleable Icon',
            'slug' => 'toggleable-icon',
            'source_type' => ManagedIcon::SOURCE_LIBRARY,
            'icon_identifier' => 'mail',
            'svg_content' => IconCatalogue::getSvgPath('mail'),
            'category' => 'communication',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->patch(route('admin.icons.toggle', $icon));

        $response->assertRedirect(route('admin.icons.index'))
            ->assertSessionHas('status');

        $this->assertFalse($icon->fresh()->is_active);
    }

    public function test_admin_can_delete_unused_icon(): void
    {
        $icon = ManagedIcon::create([
            'name' => 'Unused Icon',
            'slug' => 'unused-icon',
            'source_type' => ManagedIcon::SOURCE_LIBRARY,
            'icon_identifier' => 'briefcase',
            'svg_content' => IconCatalogue::getSvgPath('briefcase'),
            'category' => 'business',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.icons.destroy', $icon));

        $response->assertRedirect(route('admin.icons.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('managed_icons', ['id' => $icon->id]);
    }

    public function test_admin_cannot_delete_icon_assigned_to_link(): void
    {
        $icon = ManagedIcon::create([
            'name' => 'Locked Icon',
            'slug' => 'locked-icon',
            'source_type' => ManagedIcon::SOURCE_LIBRARY,
            'icon_identifier' => 'phone',
            'svg_content' => IconCatalogue::getSvgPath('phone'),
            'category' => 'communication',
            'is_active' => true,
        ]);

        ManagedLink::create([
            'name' => 'Help Line',
            'url' => 'tel:+254700000000',
            'category' => 'contact',
            'icon' => $icon->slug,
            'icon_id' => $icon->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.icons.destroy', $icon));

        $response->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('managed_icons', ['id' => $icon->id]);
    }

    public function test_admin_can_create_link_with_managed_icon(): void
    {
        $icon = ManagedIcon::create([
            'name' => 'Our Community Telegram',
            'slug' => 'our-community-telegram',
            'source_type' => ManagedIcon::SOURCE_LIBRARY,
            'icon_identifier' => 'mail',
            'svg_content' => IconCatalogue::getSvgPath('mail'),
            'category' => 'social',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.links.store'), [
                'name' => 'Telegram Group',
                'url' => 'https://t.me/thetechcraft',
                'category' => 'social',
                'icon' => $icon->slug,
                'open_in_new_tab' => '1',
                'is_active' => '1',
            ]);

        $response->assertRedirect(route('admin.links.index'));

        $this->assertDatabaseHas('managed_links', [
            'name' => 'Telegram Group',
            'icon' => $icon->slug,
            'icon_id' => $icon->id,
        ]);
    }

    public function test_admin_can_upload_and_render_tiktok_custom_svg_icon(): void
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

        $response = $this->actingAs($this->admin)
            ->post(route('admin.icons.store'), [
                'name' => 'TikTok Official',
                'source_type' => 'custom_svg',
                'svg_content' => $tiktokSvg,
                'category' => 'social',
                'description' => 'Official TikTok video platform icon',
                'is_active' => '1',
            ]);

        $response->assertRedirect(route('admin.icons.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('managed_icons', [
            'name' => 'TikTok Official',
            'slug' => 'tiktok-official',
            'source_type' => ManagedIcon::SOURCE_CUSTOM_SVG,
        ]);

        $icon = ManagedIcon::where('slug', 'tiktok-official')->firstOrFail();
        $this->assertNotNull($icon->file_path);
        $this->assertTrue(\Illuminate\Support\Facades\Storage::disk('public')->exists($icon->file_path));

        // Ensure sanitized content preserved the cyan color
        $savedContent = \Illuminate\Support\Facades\Storage::disk('public')->get($icon->file_path);
        $this->assertStringContainsString('#25f4ee', $savedContent);
        $this->assertStringContainsString('viewBox="0 0 352.28 398.67"', $savedContent);

        // Verify gallery displays it
        $galleryResponse = $this->actingAs($this->admin)->get(route('admin.icons.index'));
        $galleryResponse->assertOk()
            ->assertSee('TikTok Official')
            ->assertSee($icon->storage_url);

        // Create a public link with this icon
        $linkResponse = $this->actingAs($this->admin)
            ->post(route('admin.links.store'), [
                'name' => 'Follow us on TikTok',
                'url' => 'https://tiktok.com/@thetechcraft',
                'category' => 'social',
                'icon' => $icon->slug,
                'open_in_new_tab' => '1',
                'is_active' => '1',
            ]);

        $linkResponse->assertRedirect(route('admin.links.index'));

        // Verify public home page renders it as an img tag pointing to storage url
        $publicResponse = $this->get(route('home'));
        $publicResponse->assertOk()
            ->assertSee($icon->storage_url);

        // Clean up file
        \Illuminate\Support\Facades\Storage::disk('public')->delete($icon->file_path);
    }
}
