<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Article;
use App\Models\BusinessAddress;
use App\Models\CollaboratorProfile;
use App\Models\Founder;
use App\Models\ManagedIcon;
use App\Models\ManagedLink;
use App\Models\PartnerProfile;
use App\Models\Project;
use App\Models\Service;
use App\Models\SocialLink;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DedicatedEditFormsTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private User $collaborator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => UserRole::SUPER_ADMIN,
            'status' => UserStatus::ACTIVE,
            'password' => bcrypt('AdminPass123!'),
        ]);

        $this->collaborator = User::factory()->create([
            'role' => UserRole::COLLABORATOR,
            'status' => UserStatus::ACTIVE,
            'password' => bcrypt('CollabPass123!'),
        ]);
    }

    public function test_guests_and_collaborators_cannot_access_dedicated_edit_pages(): void
    {
        $address = BusinessAddress::create([
            'address_label' => 'HQ Nairobi',
            'address_line' => '123 Tech Way',
            'city' => 'Nairobi',
            'country' => 'Kenya',
            'is_primary' => true,
            'is_active' => true,
            'display_order' => 1,
        ]);

        $social = SocialLink::create([
            'platform' => 'GitHub',
            'url' => 'https://github.com/thetechcraft',
            'icon' => 'code',
            'label' => 'GitHub Repository',
            'order_index' => 1,
            'is_active' => true,
        ]);

        $targetUser = User::factory()->create([
            'role' => UserRole::COLLABORATOR,
            'status' => UserStatus::ACTIVE,
        ]);

        // Unauthenticated guests redirected
        $this->get(route('admin.settings.addresses.edit', $address))->assertRedirect(route('login'));
        $this->get(route('admin.settings.social.edit', $social))->assertRedirect(route('login'));
        $this->get(route('admin.users.edit', $targetUser))->assertRedirect(route('login'));

        // Collaborators forbidden (403)
        $this->actingAs($this->collaborator)->get(route('admin.settings.addresses.edit', $address))->assertForbidden();
        $this->actingAs($this->collaborator)->get(route('admin.settings.social.edit', $social))->assertForbidden();
        $this->actingAs($this->collaborator)->get(route('admin.users.edit', $targetUser))->assertForbidden();
    }

    public function test_admin_can_view_and_update_address_via_dedicated_edit_page(): void
    {
        $address = BusinessAddress::create([
            'address_label' => 'Mombasa Hub',
            'address_line' => '45 Coastal Road',
            'city' => 'Mombasa',
            'country' => 'Kenya',
            'phone' => '+254700111222',
            'email' => 'mombasa@thetechcraft.co.ke',
            'is_primary' => false,
            'is_active' => true,
            'display_order' => 2,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.settings.addresses.edit', $address));
        $response->assertOk();
        $response->assertSee('Edit Address: Mombasa Hub');
        $response->assertSee('Location Identity');
        $response->assertSee('Address Details');
        $response->assertSee('Contact Information');
        $response->assertSee('Mombasa Hub');
        $response->assertSee('45 Coastal Road');
        $response->assertSee('Save Changes');

        // Test update
        $updateResponse = $this->actingAs($this->admin)->put(route('admin.settings.addresses.update', $address), [
            'address_label' => 'Mombasa Innovation Center',
            'address_line' => '50 Coastal Avenue',
            'city' => 'Mombasa',
            'county' => 'Mombasa',
            'country' => 'Kenya',
            'postal_code' => '80100',
            'phone' => '+254700999888',
            'email' => 'innovation@thetechcraft.co.ke',
            'is_primary' => '0',
            'is_active' => '1',
            'display_order' => 3,
        ]);

        $updateResponse->assertRedirect(route('admin.settings.addresses'));
        $this->assertDatabaseHas('business_addresses', [
            'id' => $address->id,
            'address_label' => 'Mombasa Innovation Center',
            'address_line' => '50 Coastal Avenue',
        ]);
    }

    public function test_admin_can_view_and_update_social_link_via_dedicated_edit_page(): void
    {
        $social = SocialLink::create([
            'platform' => 'LinkedIn',
            'url' => 'https://linkedin.com/company/thetechcraft',
            'icon' => 'globe',
            'label' => 'Connect on LinkedIn',
            'is_active' => true,
            'order_index' => 1,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.settings.social.edit', $social));
        $response->assertOk();
        $response->assertSee('Edit Social Channel: Connect on LinkedIn');
        $response->assertSee('Platform & Label', false);
        $response->assertSee('Destination URL & Icon Representation', false);
        $response->assertSee('https://linkedin.com/company/thetechcraft');
        $response->assertSee('Save Changes');

        // Test update
        $updateResponse = $this->actingAs($this->admin)->put(route('admin.settings.social.update', $social), [
            'platform' => 'LinkedIn Corporate',
            'url' => 'https://linkedin.com/company/thetechcraft-enterprise',
            'icon' => 'link',
            'label' => 'Follow Corporate',
            'is_active' => '1',
            'order_index' => 5,
        ]);

        $updateResponse->assertRedirect(route('admin.settings.social'));
        $this->assertDatabaseHas('social_links', [
            'id' => $social->id,
            'platform' => 'LinkedIn Corporate',
            'url' => 'https://linkedin.com/company/thetechcraft-enterprise',
        ]);
    }

    public function test_admin_can_view_and_update_user_via_dedicated_edit_page(): void
    {
        $user = User::factory()->create([
            'name' => 'Jane Engineer',
            'email' => 'jane' . uniqid() . '@example.com',
            'role' => UserRole::COLLABORATOR,
            'status' => UserStatus::ACTIVE,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.users.edit', $user));
        $response->assertOk();
        $response->assertSee('Edit User: Jane Engineer');
        $response->assertSee('User Account Identity');
        $response->assertSee('Role Authorization & Lifecycle Status', false);
        $response->assertSee($user->email);
        $response->assertSee('Save Changes');

        // Test update
        $updateResponse = $this->actingAs($this->admin)->put(route('admin.users.update', $user), [
            'role' => UserRole::ADMIN->value,
            'status' => UserStatus::ACTIVE->value,
        ]);

        $updateResponse->assertRedirect(route('admin.users.show', $user));
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => UserRole::ADMIN->value,
            'status' => UserStatus::ACTIVE->value,
        ]);
    }

    public function test_admin_can_view_project_edit_page_with_breadcrumbs_and_structured_sections(): void
    {
        $project = Project::create([
            'name' => 'High-Performance Core Banking Engine',
            'slug' => 'high-performance-core-banking-engine-' . uniqid(),
            'industry' => 'Financial Technology',
            'status' => 'completed',
            'summary' => 'Engineered high-throughput ledger modernization.',
            'problem_statement' => 'Legacy COBOL bottlenecks.',
            'solution_delivered' => 'Event-driven microservices on AWS.',
            'technologies' => ['PHP', 'Go', 'Kafka', 'Docker'],
            'is_published' => true,
            'order_index' => 1,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.projects.edit', $project));
        $response->assertOk();
        $response->assertSee('Edit Project: High-Performance Core Banking Engine');
        $response->assertSee('Project Identity & Classification', false);
        $response->assertSee('Engagement Scope & Architecture Details', false);
        $response->assertSee('Technologies & Practice Areas', false);
        $response->assertSee('Project Gallery & Showcase Images', false);
        $response->assertSee('Project External Links');
        $response->assertSee('Timeline, Sorting & Visibility', false);
        $response->assertSee('Save Changes');
    }

    public function test_admin_can_view_service_edit_page_with_breadcrumbs_and_structured_sections(): void
    {
        $service = Service::create([
            'name' => 'Enterprise Cloud Modernization',
            'slug' => 'enterprise-cloud-modernization-' . uniqid(),
            'category' => 'Cloud and Systems',
            'icon' => 'cloud',
            'summary' => 'Migrate mission-critical monoliths to distributed cloud.',
            'description' => 'Comprehensive multi-phase cloud adoption lifecycle.',
            'deliverables' => ['Terraform Infrastructure as Code', 'Zero-downtime database migration'],
            'is_published' => true,
            'order_index' => 1,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.services.edit', $service));
        $response->assertOk();
        $response->assertSee('Edit Service: Enterprise Cloud Modernization');
        $response->assertSee('Service Overview & Categorization', false);
        $response->assertSee('Detailed Narrative & Deliverables', false);
        $response->assertSee('Display Sorting & Publishing', false);
        $response->assertSee('Save Changes');
    }

    public function test_admin_can_view_article_edit_page_with_breadcrumbs_and_structured_sections(): void
    {
        $article = Article::create([
            'title' => 'Building Zero-Downtime Microservices',
            'slug' => 'building-zero-downtime-microservices-' . uniqid(),
            'category' => 'Cloud & Infrastructure',
            'author_id' => $this->admin->id,
            'excerpt' => 'A rigorous engineering guide to immutable deployments.',
            'body' => 'Comprehensive architecture breakdown with patterns.',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.articles.edit', $article));
        $response->assertOk();
        $response->assertSee('Edit Article: Building Zero-Downtime Microservices');
        $response->assertSee('Article Identity & Topic Area', false);
        $response->assertSee('Editorial Content & Narrative', false);
        $response->assertSee('Search Engine Optimization (SEO)');
        $response->assertSee('Release Schedule & Publishing Status', false);
        $response->assertSee('Save Changes');
    }

    public function test_admin_can_view_partner_collaborator_founder_testimonial_edit_pages(): void
    {
        $partnerUser = User::factory()->create(['role' => UserRole::PARTNER, 'status' => UserStatus::ACTIVE]);
        $partner = PartnerProfile::create([
            'user_id' => $partnerUser->id,
            'organization_name' => 'Acme Cloud Solutions',
            'industry' => 'Cloud Consulting',
            'contact_email' => 'partner' . uniqid() . '@acme.com',
            'is_published' => true,
        ]);

        $collabUser = User::factory()->create(['role' => UserRole::COLLABORATOR, 'status' => UserStatus::ACTIVE]);
        $collaborator = CollaboratorProfile::create([
            'user_id' => $collabUser->id,
            'title' => 'Staff Solutions Architect',
            'bio' => 'Senior architect with 10+ years experience in distributed systems.',
            'years_of_experience' => 10,
            'skills' => ['AWS', 'Kubernetes'],
            'is_published' => true,
        ]);

        $founder = Founder::create([
            'name' => 'Alex Kimani',
            'role' => 'Chief Technology Officer',
            'short_description' => 'Senior technology leader.',
            'display_order' => 1,
            'is_active' => true,
        ]);

        $testimonial = Testimonial::create([
            'client_name' => 'CTO Global Logistics',
            'client_title' => 'Chief Technology Officer',
            'company' => 'Global Logistics',
            'content' => 'Outstanding engineering partner.',
            'rating' => 5,
            'is_published' => true,
            'order_index' => 1,
        ]);

        // Partners
        $this->actingAs($this->admin)->get(route('admin.partners.edit', $partnerUser))
            ->assertOk()
            ->assertSee('Edit Partner: Acme Cloud Solutions')
            ->assertSee('Save Changes');

        // Collaborators
        $this->actingAs($this->admin)->get(route('admin.collaborators.edit', $collabUser))
            ->assertOk()
            ->assertSee('Edit Collaborator:')
            ->assertSee('Save Changes');

        // Founders
        $this->actingAs($this->admin)->get(route('admin.founders.edit', $founder))
            ->assertOk()
            ->assertSee('Edit Founder: Alex Kimani')
            ->assertSee('Save Changes');

        // Testimonials
        $this->actingAs($this->admin)->get(route('admin.testimonials.edit', $testimonial))
            ->assertOk()
            ->assertSee('Edit Testimonial: CTO Global Logistics')
            ->assertSee('Save Changes');
    }

    public function test_admin_can_view_links_and_icons_edit_pages_with_breadcrumbs(): void
    {
        $link = ManagedLink::create([
            'name' => 'Company Career Portal',
            'slug' => 'careers-portal-' . uniqid(),
            'url' => 'https://careers.thetechcraft.co.ke',
            'group' => 'corporate',
            'is_active' => true,
        ]);

        $icon = ManagedIcon::create([
            'name' => 'Rocket Launch',
            'identifier' => 'rocket_launch_' . uniqid(),
            'source' => 'library',
            'category' => 'actions',
            'svg_content' => '<svg viewBox="0 0 24 24"><path d="M12 2L2 22h20L12 2z"/></svg>',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)->get(route('admin.links.edit', $link))
            ->assertOk()
            ->assertSee('Company Career Portal')
            ->assertSee('Links')
            ->assertSee('Edit');

        $this->actingAs($this->admin)->get(route('admin.icons.edit', $icon))
            ->assertOk()
            ->assertSee('Rocket Launch')
            ->assertSee('Icon Gallery')
            ->assertSee('Edit');
    }
}
