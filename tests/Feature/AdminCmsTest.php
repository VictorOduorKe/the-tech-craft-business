<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\Project;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\SocialLink;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCmsTest extends TestCase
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

    public function test_guest_is_redirected_to_login_for_cms_routes(): void
    {
        $this->get(route('admin.services.index'))->assertRedirect(route('login'));
        $this->get(route('admin.projects.index'))->assertRedirect(route('login'));
        $this->get(route('admin.testimonials.index'))->assertRedirect(route('login'));
        $this->get(route('admin.articles.index'))->assertRedirect(route('login'));
        $this->get(route('admin.settings.business'))->assertRedirect(route('login'));
    }

    public function test_collaborator_is_forbidden_from_cms_routes(): void
    {
        $this->actingAs($this->collaborator);

        $this->get(route('admin.services.index'))->assertForbidden();
        $this->get(route('admin.projects.index'))->assertForbidden();
        $this->get(route('admin.testimonials.index'))->assertForbidden();
        $this->get(route('admin.articles.index'))->assertForbidden();
        $this->get(route('admin.settings.business'))->assertForbidden();
    }

    public function test_admin_can_manage_services(): void
    {
        $this->actingAs($this->admin);

        // List
        $this->get(route('admin.services.index'))->assertOk();

        // Create form
        $this->get(route('admin.services.create'))->assertOk();

        // Store
        $response = $this->post(route('admin.services.store'), [
            'category' => 'Cloud and Systems',
            'name' => 'Automated DevSecOps Pipeline',
            'icon' => 'cloud',
            'summary' => 'Continuous compliance and high velocity deployment architectures.',
            'description' => 'Detailed enterprise multi-stage pipeline configuration with automated container scanning.',
            'deliverables' => "CI/CD Pipeline\nKubernetes Helm Charts\nSecurity Audit Report",
            'order_index' => 1,
            'is_published' => '1',
        ]);

        $response->assertRedirect(route('admin.services.index'));
        $this->assertDatabaseHas('services', [
            'name' => 'Automated DevSecOps Pipeline',
            'slug' => 'automated-devsecops-pipeline',
            'icon' => 'cloud',
        ]);

        $service = Service::where('slug', 'automated-devsecops-pipeline')->first();
        $this->assertNotNull($service);
        $this->assertCount(3, $service->deliverables);

        // Edit form
        $this->get(route('admin.services.edit', $service))->assertOk();

        // Update
        $this->put(route('admin.services.update', $service), [
            'category' => 'Cloud and Systems',
            'name' => 'Automated DevSecOps & SRE',
            'icon' => 'cloud',
            'summary' => 'Updated summary for SRE pipelines.',
            'description' => 'Updated long form description with reliability patterns.',
            'deliverables' => "CI/CD Pipeline\nSRE Runbooks",
            'order_index' => 2,
            'is_published' => '1',
        ])->assertRedirect(route('admin.services.index'));

        $this->assertDatabaseHas('services', [
            'id' => $service->id,
            'name' => 'Automated DevSecOps & SRE',
        ]);

        // Delete
        $this->delete(route('admin.services.destroy', $service))->assertRedirect(route('admin.services.index'));
        $this->assertSoftDeleted('services', [
            'id' => $service->id,
        ]);
    }

    public function test_admin_can_manage_projects(): void
    {
        $this->actingAs($this->admin);

        // List
        $this->get(route('admin.projects.index'))->assertOk();

        // Create form
        $this->get(route('admin.projects.create'))->assertOk();

        // Store
        $response = $this->post(route('admin.projects.store'), [
            'name' => 'National Clearing Switch Modernization',
            'industry' => 'Financial Infrastructure',
            'summary' => 'Modern low-latency transaction processing backbone for interbank settlement.',
            'problem_statement' => 'Legacy mainframes created transaction processing bottlenecks during peak clearing hours.',
            'solution_delivered' => 'Event-driven distributed ledger architecture processing 15,000 TPS.',
            'technologies' => 'Go, Kafka, Redis, Docker, PostgreSQL',
            'status' => 'completed',
            'completion_date' => '2026-06-30',
            'is_published' => '1',
            'order_index' => 1,
        ]);

        $response->assertRedirect(route('admin.projects.index'));
        $this->assertDatabaseHas('projects', [
            'name' => 'National Clearing Switch Modernization',
            'slug' => 'national-clearing-switch-modernization',
            'status' => 'completed',
        ]);

        $project = Project::where('slug', 'national-clearing-switch-modernization')->first();
        $this->assertNotNull($project);
        $this->assertCount(5, $project->technologies);

        // Edit form
        $this->get(route('admin.projects.edit', $project))->assertOk();

        // Update
        $this->put(route('admin.projects.update', $project), [
            'name' => 'National Clearing Switch & Settlement',
            'industry' => 'Financial Infrastructure',
            'summary' => 'Updated transaction processing backbone summary.',
            'problem_statement' => 'Legacy system limitations.',
            'solution_delivered' => 'Modern event-driven streaming.',
            'technologies' => 'Go, Kafka, Rust',
            'status' => 'completed',
            'is_published' => '1',
            'order_index' => 2,
        ])->assertRedirect(route('admin.projects.index'));

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'National Clearing Switch & Settlement',
        ]);

        // Delete
        $this->delete(route('admin.projects.destroy', $project))->assertRedirect(route('admin.projects.index'));
        $this->assertSoftDeleted('projects', ['id' => $project->id]);
    }

    public function test_admin_can_manage_testimonials(): void
    {
        $this->actingAs($this->admin);

        // List
        $this->get(route('admin.testimonials.index'))->assertOk();

        // Create form
        $this->get(route('admin.testimonials.create'))->assertOk();

        // Store
        $this->post(route('admin.testimonials.store'), [
            'client_name' => 'Grace Wanjiku',
            'client_title' => 'Director of Engineering',
            'company' => 'FinServe Technologies',
            'content' => 'TheTechCraft delivered our core platform on time and exceeded our reliability targets.',
            'rating' => 5,
            'order_index' => 1,
            'is_published' => '1',
        ])->assertRedirect(route('admin.testimonials.index'));

        $testimonial = Testimonial::where('client_name', 'Grace Wanjiku')->first();
        $this->assertNotNull($testimonial);

        // Edit form
        $this->get(route('admin.testimonials.edit', $testimonial))->assertOk();

        // Update
        $this->put(route('admin.testimonials.update', $testimonial), [
            'client_name' => 'Grace Wanjiku, PhD',
            'client_title' => 'VP of Engineering',
            'company' => 'FinServe Global',
            'content' => 'Exceptional engineering leadership and high velocity delivery.',
            'rating' => 5,
            'order_index' => 1,
            'is_published' => '1',
        ])->assertRedirect(route('admin.testimonials.index'));

        $this->assertDatabaseHas('testimonials', [
            'id' => $testimonial->id,
            'client_name' => 'Grace Wanjiku, PhD',
        ]);

        // Delete
        $this->delete(route('admin.testimonials.destroy', $testimonial))->assertRedirect(route('admin.testimonials.index'));
        $this->assertDatabaseMissing('testimonials', ['id' => $testimonial->id]);
    }

    public function test_admin_can_manage_articles(): void
    {
        $this->actingAs($this->admin);

        // List
        $this->get(route('admin.articles.index'))->assertOk();

        // Create form
        $this->get(route('admin.articles.create'))->assertOk();

        // Store
        $this->post(route('admin.articles.store'), [
            'title' => 'Building Fault-Tolerant Payment Gateways',
            'category' => 'Software Craftsmanship',
            'excerpt' => 'Practical patterns for idempotency and distributed saga transactions.',
            'body' => 'In distributed payments, idempotency keys and outbox patterns prevent duplicate debits.',
            'seo_title' => 'Payment Gateway Architecture Guide',
            'seo_description' => 'Distributed patterns for high reliability fintech architectures.',
            'is_published' => '1',
        ])->assertRedirect(route('admin.articles.index'));

        $article = Article::where('slug', 'building-fault-tolerant-payment-gateways')->first();
        $this->assertNotNull($article);
        $this->assertEquals($this->admin->id, $article->author_id);

        // Edit form
        $this->get(route('admin.articles.edit', $article))->assertOk();

        // Update
        $this->put(route('admin.articles.update', $article), [
            'title' => 'Building Ultra-Reliable Payment Gateways',
            'category' => 'Software Craftsmanship',
            'excerpt' => 'Updated excerpt on payment gateway architecture.',
            'body' => 'Expanded content on two-phase commits and saga patterns.',
            'is_published' => '1',
        ])->assertRedirect(route('admin.articles.index'));

        $this->assertDatabaseHas('articles', [
            'id' => $article->id,
            'title' => 'Building Ultra-Reliable Payment Gateways',
        ]);

        // Delete
        $this->delete(route('admin.articles.destroy', $article))->assertRedirect(route('admin.articles.index'));
        $this->assertSoftDeleted('articles', ['id' => $article->id]);
    }

    public function test_admin_can_update_business_settings_and_social_links(): void
    {
        $this->actingAs($this->admin);

        // Business settings view
        $this->get(route('admin.settings.business'))->assertOk();

        // Update business settings
        $this->put(route('admin.settings.business.update'), [
            'contact_email' => 'partnerships@thetechcraft.co.ke',
            'contact_phone' => '+254 711 222 333',
            'physical_address' => 'Delta Corner Tower, Westlands, Nairobi, Kenya',
            'office_hours' => 'Monday - Friday: 8:00 AM - 6:00 PM EAT',
            'hero_badge' => 'Verified Technology Partner',
            'hero_headline' => 'Next-Generation Software Engineering & Architecture',
            'hero_subheadline' => 'We engineer high-performance platforms for leading African and international enterprises.',
            'hero_primary_cta_text' => 'Start Your Project',
            'hero_secondary_cta_text' => 'View Solutions',
            'meta_title' => 'TheTechCraft | Leading Enterprise Engineering Practice',
            'meta_description' => 'Enterprise software, cloud systems, and technical consulting in Nairobi, Kenya.',
        ])->assertRedirect(route('admin.settings.business'));

        $this->assertEquals('partnerships@thetechcraft.co.ke', SiteSetting::get('contact_email'));
        $this->assertEquals('Delta Corner Tower, Westlands, Nairobi, Kenya', SiteSetting::get('physical_address'));

        // Social settings view
        $this->get(route('admin.settings.social'))->assertOk();

        // Add social link
        $this->post(route('admin.settings.social.store'), [
            'platform' => 'GitHub',
            'label' => 'TheTechCraft Open Source',
            'url' => 'https://github.com/thetechcraft',
            'icon' => 'code',
            'order_index' => 1,
            'is_active' => '1',
        ])->assertRedirect(route('admin.settings.social'));

        $socialLink = SocialLink::where('platform', 'GitHub')->first();
        $this->assertNotNull($socialLink);

        // Delete social link
        $this->delete(route('admin.settings.social.destroy', $socialLink))->assertRedirect(route('admin.settings.social'));
        $this->assertDatabaseMissing('social_links', ['id' => $socialLink->id]);
    }
}
