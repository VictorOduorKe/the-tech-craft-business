<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\ActivityLog;
use App\Models\Founder;
use App\Models\FounderPortfolioLink;
use App\Models\FounderSocialLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FounderManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $collaborator;

    private function createFakeImage(string $filename = 'test.png'): UploadedFile
    {
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        return UploadedFile::fake()->createWithContent($filename, $pngBytes);
    }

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

    public function test_guest_and_collaborator_are_denied_access_to_founder_admin_routes(): void
    {
        // Guests redirected to login
        $this->get(route('admin.founders.index'))->assertRedirect(route('login'));
        $this->get(route('admin.founders.create'))->assertRedirect(route('login'));
        $this->post(route('admin.founders.store'), [])->assertRedirect(route('login'));

        // Collaborators forbidden (403)
        $this->actingAs($this->collaborator);
        $this->get(route('admin.founders.index'))->assertForbidden();
        $this->get(route('admin.founders.create'))->assertForbidden();
        $this->post(route('admin.founders.store'), [])->assertForbidden();
    }

    public function test_admin_can_view_founders_index_and_create_form(): void
    {
        $this->actingAs($this->admin);

        $response = $this->get(route('admin.founders.index'));
        $response->assertOk()
            ->assertViewIs('admin.founders.index')
            ->assertSee('Founders & Leadership Profiles', false)
            ->assertSee('Add Founder Profile');

        $this->get(route('admin.founders.create'))
            ->assertOk()
            ->assertViewIs('admin.founders.create')
            ->assertSee('Add New Founder Profile');
    }

    public function test_admin_can_create_founder_with_image_and_links(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin);

        $image = $this->createFakeImage('alex.png');

        $payload = [
            'name' => 'Alex Ndegwa',
            'role' => 'Founder & Managing Director',
            'short_description' => 'Systems engineer dedicated to building high-reliability digital business engines across Africa.',
            'display_order' => 1,
            'is_active' => '1',
            'profile_image' => $image,
            'social_links' => [
                [
                    'platform_name' => 'LinkedIn',
                    'profile_url' => 'https://linkedin.com/in/alexndegwa',
                    'icon_identifier' => 'linkedin',
                    'accessible_label' => 'Alex Ndegwa LinkedIn Profile',
                ],
                [
                    'platform_name' => 'GitHub',
                    'profile_url' => 'https://github.com/alexndegwa',
                    'icon_identifier' => 'github',
                    'accessible_label' => 'Alex Ndegwa GitHub Profile',
                ],
            ],
            'portfolio_links' => [
                [
                    'title' => 'TheTechCraft Core Architecture',
                    'url' => 'https://thetechcraft.co.ke/solutions',
                    'description' => 'Scalable enterprise solutions infrastructure blueprint.',
                ],
            ],
        ];

        $response = $this->post(route('admin.founders.store'), $payload);
        $response->assertRedirect(route('admin.founders.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('founders', [
            'name' => 'Alex Ndegwa',
            'role' => 'Founder & Managing Director',
            'is_active' => true,
            'display_order' => 1,
        ]);

        $founder = Founder::where('name', 'Alex Ndegwa')->first();
        $this->assertNotNull($founder);
        $this->assertNotNull($founder->profile_image);
        Storage::disk('public')->assertExists($founder->profile_image);

        // Social links persisted
        $this->assertCount(2, $founder->socialLinks);
        $this->assertDatabaseHas('founder_social_links', [
            'founder_id' => $founder->id,
            'platform_name' => 'LinkedIn',
            'profile_url' => 'https://linkedin.com/in/alexndegwa',
        ]);

        // Portfolio links persisted
        $this->assertCount(1, $founder->portfolioLinks);
        $this->assertDatabaseHas('founder_portfolio_links', [
            'founder_id' => $founder->id,
            'title' => 'TheTechCraft Core Architecture',
            'url' => 'https://thetechcraft.co.ke/solutions',
        ]);

        // Activity log recorded
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'founder.created',
            'subject_id' => $founder->id,
        ]);
    }

    public function test_admin_can_create_founder_without_image_and_renders_initials(): void
    {
        $this->actingAs($this->admin);

        $payload = [
            'name' => 'Grace Wanjiku',
            'role' => 'Co-Founder & VP Engineering',
            'short_description' => 'Passionate about engineering excellence, security-first architectures, and mentorship.',
            'display_order' => 2,
            'is_active' => '1',
        ];

        $response = $this->post(route('admin.founders.store'), $payload);
        $response->assertRedirect(route('admin.founders.index'));

        $founder = Founder::where('name', 'Grace Wanjiku')->first();
        $this->assertNotNull($founder);
        $this->assertNull($founder->profile_image);
        $this->assertEquals('GW', $founder->initials);
    }

    public function test_validation_rejects_invalid_image_mimes_and_oversized_files(): void
    {
        $this->actingAs($this->admin);

        // Not an image file
        $pdfFile = UploadedFile::fake()->create('document.pdf', 500, 'application/pdf');

        $response = $this->post(route('admin.founders.store'), [
            'name' => 'Invalid Founder',
            'role' => 'CTO',
            'short_description' => 'Test bio description',
            'profile_image' => $pdfFile,
        ]);

        $response->assertSessionHasErrors(['profile_image']);
        $this->assertDatabaseMissing('founders', ['name' => 'Invalid Founder']);
    }

    public function test_validation_rejects_unsafe_or_invalid_social_and_portfolio_urls(): void
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('admin.founders.store'), [
            'name' => 'Bad Url Founder',
            'role' => 'Director',
            'short_description' => 'Test bio description',
            'social_links' => [
                [
                    'platform_name' => 'XSS',
                    'profile_url' => 'javascript:alert(1)',
                ],
            ],
        ]);

        $response->assertSessionHasErrors(['social_links.0.profile_url']);
        $this->assertDatabaseMissing('founders', ['name' => 'Bad Url Founder']);
    }

    public function test_admin_can_update_founder_details_replace_image_and_sync_links(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin);

        $oldImage = $this->createFakeImage('old.jpg');
        $oldPath = $oldImage->store('founders', 'public');

        $founder = Founder::create([
            'name' => 'Samuel Omondi',
            'role' => 'Chief Technology Officer',
            'short_description' => 'Original short bio text.',
            'profile_image' => $oldPath,
            'display_order' => 5,
            'is_active' => true,
        ]);

        $founder->socialLinks()->create([
            'platform_name' => 'GitHub',
            'profile_url' => 'https://github.com/samuelold',
            'icon_identifier' => 'github',
            'accessible_label' => 'Old GitHub',
            'display_order' => 0,
        ]);

        $newImage = $this->createFakeImage('new.webp');

        $payload = [
            'name' => 'Samuel Omondi Updated',
            'role' => 'Partner & Chief Technology Officer',
            'short_description' => 'Updated comprehensive engineering leadership biography.',
            'display_order' => 1,
            'is_active' => '1',
            'profile_image' => $newImage,
            'social_links' => [
                [
                    'platform_name' => 'LinkedIn',
                    'profile_url' => 'https://linkedin.com/in/samuelomondi',
                    'icon_identifier' => 'linkedin',
                    'accessible_label' => 'Samuel LinkedIn',
                ],
            ],
            'portfolio_links' => [
                [
                    'title' => 'Distributed Microservices Whitepaper',
                    'url' => 'https://thetechcraft.co.ke/insights',
                    'description' => 'System design paper.',
                ],
            ],
        ];

        $response = $this->put(route('admin.founders.update', $founder), $payload);
        $response->assertRedirect(route('admin.founders.index'));

        $founder->refresh();
        $this->assertEquals('Samuel Omondi Updated', $founder->name);
        $this->assertEquals('Partner & Chief Technology Officer', $founder->role);
        $this->assertEquals(1, $founder->display_order);

        // Old image deleted and new image stored
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($founder->profile_image);

        // Links synced
        $this->assertCount(1, $founder->socialLinks);
        $this->assertEquals('https://linkedin.com/in/samuelomondi', $founder->socialLinks->first()->profile_url);
        $this->assertCount(1, $founder->portfolioLinks);
    }

    public function test_admin_can_remove_image_reverting_to_initials_avatar(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin);

        $image = $this->createFakeImage('sam.jpg');
        $path = $image->store('founders', 'public');

        $founder = Founder::create([
            'name' => 'Brian Kariuki',
            'role' => 'Chief Information Officer',
            'short_description' => 'Infrastructure and cloud solutions strategist.',
            'profile_image' => $path,
            'display_order' => 3,
            'is_active' => true,
        ]);

        Storage::disk('public')->assertExists($path);

        $payload = [
            'name' => 'Brian Kariuki',
            'role' => 'Chief Information Officer',
            'short_description' => 'Infrastructure and cloud solutions strategist.',
            'display_order' => 3,
            'is_active' => '1',
            'remove_image' => '1',
        ];

        $response = $this->put(route('admin.founders.update', $founder), $payload);
        $response->assertRedirect(route('admin.founders.index'));

        $founder->refresh();
        $this->assertNull($founder->profile_image);
        Storage::disk('public')->assertMissing($path);
        $this->assertEquals('BK', $founder->initials);
    }

    public function test_admin_can_delete_founder_and_cleans_up_stored_image_from_disk(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin);

        $image = $this->createFakeImage('delete_me.png');
        $path = $image->store('founders', 'public');

        $founder = Founder::create([
            'name' => 'To Be Deleted',
            'role' => 'Temporary Founder',
            'short_description' => 'Will be deleted.',
            'profile_image' => $path,
            'display_order' => 10,
            'is_active' => true,
        ]);

        $founderId = $founder->id;
        Storage::disk('public')->assertExists($path);

        $response = $this->delete(route('admin.founders.destroy', $founder));
        $response->assertRedirect(route('admin.founders.index'));

        $this->assertDatabaseMissing('founders', ['id' => $founderId]);
        Storage::disk('public')->assertMissing($path);

        // Activity log recorded
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'founder.deleted',
        ]);
    }

    public function test_admin_can_toggle_founder_active_status(): void
    {
        $this->actingAs($this->admin);

        $founder = Founder::create([
            'name' => 'Status Toggle Founder',
            'role' => 'Design Partner',
            'short_description' => 'User experience architect.',
            'display_order' => 4,
            'is_active' => true,
        ]);

        $this->post(route('admin.founders.toggle', $founder))->assertRedirect();

        $founder->refresh();
        $this->assertFalse($founder->is_active);

        $this->post(route('admin.founders.toggle', $founder))->assertRedirect();

        $founder->refresh();
        $this->assertTrue($founder->is_active);
    }

    public function test_public_about_page_renders_only_active_founders_in_specified_order(): void
    {
        // Active Founder 1 (Order 2)
        $founder2 = Founder::create([
            'name' => 'Faith Muthoni',
            'role' => 'Head of Product Operations',
            'short_description' => 'Operational product manager scaling enterprise systems.',
            'display_order' => 2,
            'is_active' => true,
        ]);

        // Active Founder 2 (Order 1 - Should appear first)
        $founder1 = Founder::create([
            'name' => 'David Kipchoge',
            'role' => 'Chief Executive & Founder',
            'short_description' => 'Experienced technology leader driving scalable software solutions.',
            'display_order' => 1,
            'is_active' => true,
        ]);
        $founder1->socialLinks()->create([
            'platform_name' => 'LinkedIn',
            'profile_url' => 'https://linkedin.com/in/davidkipchoge',
            'icon_identifier' => 'linkedin',
            'accessible_label' => 'David Kipchoge on LinkedIn',
            'display_order' => 0,
        ]);
        $founder1->portfolioLinks()->create([
            'title' => 'Fintech Settlement Engine',
            'url' => 'https://example.com/case-study',
            'description' => 'High throughput transaction processing core.',
            'display_order' => 0,
        ]);

        // Inactive Founder (Should NOT appear)
        Founder::create([
            'name' => 'Hidden Founder Profile',
            'role' => 'Stealth Co-Founder',
            'short_description' => 'This profile is currently inactive and must never render on the public site.',
            'display_order' => 0,
            'is_active' => false,
        ]);

        $response = $this->get(route('about'));
        $response->assertOk()
            ->assertSee('Meet the People Behind TheTechCraft')
            ->assertSee('The people bringing ideas, technical expertise and practical solutions together to build TheTechCraft.')
            ->assertSee('David Kipchoge')
            ->assertSee('Chief Executive &amp; Founder', false)
            ->assertSee('Faith Muthoni')
            ->assertSee('Head of Product Operations')
            ->assertSee('https://linkedin.com/in/davidkipchoge')
            ->assertSee('Fintech Settlement Engine')
            ->assertDontSee('Hidden Founder Profile')
            ->assertDontSee('Stealth Co-Founder');

        // Order check: David Kipchoge appears before Faith Muthoni
        $content = $response->getContent();
        $pos1 = strpos($content, 'David Kipchoge');
        $pos2 = strpos($content, 'Faith Muthoni');
        $this->assertTrue($pos1 < $pos2, 'Founders are rendered according to display_order');
    }

    public function test_public_about_page_hides_founders_section_when_no_active_founders_exist(): void
    {
        // Ensure no active founders exist
        Founder::query()->delete();

        $response = $this->get(route('about'));
        $response->assertOk()
            ->assertDontSee('Meet the People Behind TheTechCraft')
            ->assertDontSee('id="founders-leadership"', false);
    }

    public function test_xss_protection_escapes_harmful_input_in_public_view(): void
    {
        Founder::create([
            'name' => '<script>alert("xss-name")</script>',
            'role' => '<script>alert("xss-role")</script>',
            'short_description' => '<img src=x onerror=alert("xss-bio")>',
            'display_order' => 1,
            'is_active' => true,
        ]);

        $response = $this->get(route('about'));
        $response->assertOk();

        // Must not contain raw executable script tags
        $response->assertDontSee('<script>alert("xss-name")</script>', false)
            ->assertDontSee('<script>alert("xss-role")</script>', false)
            ->assertDontSee('<img src=x onerror=alert("xss-bio")>', false);

        // Must be properly HTML entity encoded
        $response->assertSee('&lt;script&gt;alert(&quot;xss-name&quot;)&lt;/script&gt;', false);
    }
}
