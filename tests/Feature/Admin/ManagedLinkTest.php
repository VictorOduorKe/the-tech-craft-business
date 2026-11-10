<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\ManagedLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagedLinkTest extends TestCase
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
        // Guest redirected to login
        $this->get(route('admin.links.index'))
            ->assertRedirect(route('login'));

        // Collaborator forbidden (403)
        $this->actingAs($this->collaborator)
            ->get(route('admin.links.index'))
            ->assertForbidden();
    }

    public function test_admin_can_view_links_index(): void
    {
        $link = ManagedLink::create([
            'name' => 'Corporate Twitter',
            'url' => 'https://x.com/thetechcraft',
            'category' => 'social',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.links.index'));

        $response->assertOk()
            ->assertSee('Link Management')
            ->assertSee('Corporate Twitter')
            ->assertSee('https://x.com/thetechcraft');
    }

    public function test_admin_can_search_and_filter_links(): void
    {
        ManagedLink::create([
            'name' => 'Advisory Services',
            'url' => '/solutions',
            'category' => 'website',
            'is_active' => true,
        ]);

        ManagedLink::create([
            'name' => 'GitHub Repos',
            'url' => 'https://github.com/thetechcraft',
            'category' => 'social',
            'is_active' => true,
        ]);

        // Search by keyword
        $resSearch = $this->actingAs($this->admin)
            ->get(route('admin.links.index', ['q' => 'GitHub']));

        $resSearch->assertOk()
            ->assertSee('GitHub Repos')
            ->assertDontSee('Advisory Services');

        // Filter by category
        $resCategory = $this->actingAs($this->admin)
            ->get(route('admin.links.index', ['category' => 'website']));

        $resCategory->assertOk()
            ->assertSee('Advisory Services')
            ->assertDontSee('GitHub Repos');
    }

    public function test_admin_can_create_a_valid_managed_link(): void
    {
        $payload = [
            'name' => 'Engineering Blog',
            'slug' => 'engineering-blog',
            'url' => 'https://blog.thetechcraft.co.ke',
            'category' => 'website',
            'display_label' => 'Read Our Engineering Blog',
            'icon' => 'article',
            'description' => 'Architecture insights and case studies',
            'open_in_new_tab' => 1,
            'is_active' => 1,
            'sort_order' => 5,
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('admin.links.store'), $payload);

        $response->assertRedirect(route('admin.links.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('managed_links', [
            'name' => 'Engineering Blog',
            'slug' => 'engineering-blog',
            'url' => 'https://blog.thetechcraft.co.ke',
            'category' => 'website',
            'open_in_new_tab' => true,
            'is_active' => true,
        ]);
    }

    public function test_validation_rejects_missing_required_fields(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.links.store'), [
                'name' => '',
                'url' => '',
                'category' => '',
            ]);

        $response->assertSessionHasErrors(['name', 'url', 'category']);
    }

    public function test_validation_rejects_malicious_url_schemes(): void
    {
        $dangerousUrls = [
            'javascript:alert(1)',
            'data:text/html,<script>alert(1)</script>',
            'vbscript:msgbox(1)',
            'file:///etc/shadow',
        ];

        foreach ($dangerousUrls as $badUrl) {
            $response = $this->actingAs($this->admin)
                ->post(route('admin.links.store'), [
                    'name' => 'XSS Link',
                    'url' => $badUrl,
                    'category' => 'custom',
                ]);

            $response->assertSessionHasErrors(['url']);
        }
    }

    public function test_admin_can_update_existing_link(): void
    {
        $link = ManagedLink::create([
            'name' => 'Legacy Name',
            'url' => 'https://old.thetechcraft.co.ke',
            'category' => 'website',
        ]);

        $response = $this->actingAs($this->admin)
            ->put(route('admin.links.update', $link), [
                'name' => 'Modern Name',
                'slug' => 'modern-name',
                'url' => 'https://new.thetechcraft.co.ke',
                'category' => 'website',
                'open_in_new_tab' => 0,
                'is_active' => 1,
                'sort_order' => 1,
            ]);

        $response->assertRedirect(route('admin.links.index'));

        $this->assertDatabaseHas('managed_links', [
            'id' => $link->id,
            'name' => 'Modern Name',
            'url' => 'https://new.thetechcraft.co.ke',
            'open_in_new_tab' => false,
        ]);
    }

    public function test_admin_can_toggle_link_active_status(): void
    {
        $link = ManagedLink::create([
            'name' => 'Toggle Target',
            'url' => 'https://example.com',
            'category' => 'website',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.links.toggle', $link))
            ->assertRedirect(route('admin.links.index'));

        $this->assertFalse($link->fresh()->is_active);

        // Toggle back
        $this->actingAs($this->admin)
            ->post(route('admin.links.toggle', $link));

        $this->assertTrue($link->fresh()->is_active);
    }

    public function test_admin_can_delete_a_link(): void
    {
        $link = ManagedLink::create([
            'name' => 'Temporary Promo',
            'url' => 'https://promo.thetechcraft.co.ke',
            'category' => 'custom',
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.links.destroy', $link));

        $response->assertRedirect(route('admin.links.index'));
        $this->assertDatabaseMissing('managed_links', ['id' => $link->id]);
    }

    public function test_admin_can_reorder_links_in_bulk(): void
    {
        $linkA = ManagedLink::create(['name' => 'Link A', 'url' => '/a', 'sort_order' => 10]);
        $linkB = ManagedLink::create(['name' => 'Link B', 'url' => '/b', 'sort_order' => 20]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.links.reorder'), [
                'orders' => [
                    $linkA->id => 5,
                    $linkB->id => 1,
                ],
            ]);

        $response->assertRedirect(route('admin.links.index'));

        $this->assertSame(5, $linkA->fresh()->sort_order);
        $this->assertSame(1, $linkB->fresh()->sort_order);
    }

    public function test_active_links_are_rendered_on_frontend_components(): void
    {
        ManagedLink::create([
            'name' => 'Official YouTube',
            'url' => 'https://youtube.com/thetechcraft',
            'category' => 'social',
            'display_label' => 'Watch our YouTube Channel',
            'icon' => 'link',
            'is_active' => true,
        ]);

        ManagedLink::create([
            'name' => 'Secret Test Channel',
            'url' => 'https://secret.com',
            'category' => 'social',
            'is_active' => false,
        ]);

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('https://youtube.com/thetechcraft')
            ->assertDontSee('https://secret.com');
    }
}
