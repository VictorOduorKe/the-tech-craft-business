<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProjectExternalLinksTest extends TestCase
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

    public function test_database_columns_exist_and_are_nullable(): void
    {
        $this->assertTrue(Schema::hasColumn('projects', 'github_url'));
        $this->assertTrue(Schema::hasColumn('projects', 'live_url'));

        $project = Project::create([
            'name' => 'Bare Minimum Project',
            'slug' => 'bare-minimum-project',
            'industry' => 'Technology',
            'summary' => 'A project without external links.',
            'status' => 'completed',
            'is_published' => true,
        ]);

        $this->assertNull($project->github_url);
        $this->assertNull($project->live_url);
        $this->assertFalse($project->hasExternalLinks());
        $this->assertFalse($project->hasGithubLink());
        $this->assertFalse($project->hasLiveLink());
    }

    public function test_admin_can_create_project_with_both_links(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.projects.store'), [
                'name' => 'High Scale E-Commerce Engine',
                'industry' => 'Retail & Commerce',
                'summary' => 'A scalable microservices commerce backend.',
                'problem_statement' => 'High cart abandonment during peak flash sales.',
                'solution_delivered' => 'Event-driven order management platform.',
                'technologies' => 'PHP, Laravel, Redis, Vue',
                'github_url' => 'https://github.com/thetechcraft/ecommerce-engine',
                'live_url' => 'https://demo.thetechcraft.com/store',
                'status' => 'completed',
                'completion_date' => '2026-05-15',
                'is_published' => '1',
                'order_index' => 1,
            ]);

        $response->assertRedirect(route('admin.projects.index'));

        $this->assertDatabaseHas('projects', [
            'name' => 'High Scale E-Commerce Engine',
            'github_url' => 'https://github.com/thetechcraft/ecommerce-engine',
            'live_url' => 'https://demo.thetechcraft.com/store',
        ]);

        $project = Project::where('slug', 'high-scale-e-commerce-engine')->firstOrFail();
        $this->assertTrue($project->hasExternalLinks());
        $this->assertTrue($project->hasGithubLink());
        $this->assertTrue($project->hasLiveLink());
    }

    public function test_admin_can_create_project_with_only_github_url(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.projects.store'), [
                'name' => 'Open Source SDK Library',
                'industry' => 'Developer Tools',
                'summary' => 'Developer tools and client library.',
                'github_url' => 'https://github.com/thetechcraft/developer-sdk',
                'live_url' => '',
                'status' => 'completed',
                'is_published' => '1',
                'order_index' => 2,
            ]);

        $response->assertRedirect(route('admin.projects.index'));

        $this->assertDatabaseHas('projects', [
            'name' => 'Open Source SDK Library',
            'github_url' => 'https://github.com/thetechcraft/developer-sdk',
            'live_url' => null,
        ]);

        $project = Project::where('slug', 'open-source-sdk-library')->firstOrFail();
        $this->assertTrue($project->hasExternalLinks());
        $this->assertTrue($project->hasGithubLink());
        $this->assertFalse($project->hasLiveLink());
    }

    public function test_admin_can_create_project_with_only_live_url(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.projects.store'), [
                'name' => 'Enterprise Proprietary ERP',
                'industry' => 'Supply Chain',
                'summary' => 'Proprietary ERP system with live dashboard.',
                'github_url' => '',
                'live_url' => 'https://erp.cliententerprise.com',
                'status' => 'completed',
                'is_published' => '1',
                'order_index' => 3,
            ]);

        $response->assertRedirect(route('admin.projects.index'));

        $this->assertDatabaseHas('projects', [
            'name' => 'Enterprise Proprietary ERP',
            'github_url' => null,
            'live_url' => 'https://erp.cliententerprise.com',
        ]);

        $project = Project::where('slug', 'enterprise-proprietary-erp')->firstOrFail();
        $this->assertTrue($project->hasExternalLinks());
        $this->assertFalse($project->hasGithubLink());
        $this->assertTrue($project->hasLiveLink());
    }

    public function test_admin_can_create_project_without_either_url(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.projects.store'), [
                'name' => 'Confidential Defense Portal',
                'industry' => 'Government',
                'summary' => 'Classified intranet system with no external presence.',
                'github_url' => '',
                'live_url' => '',
                'status' => 'in_progress',
                'is_published' => '1',
                'order_index' => 4,
            ]);

        $response->assertRedirect(route('admin.projects.index'));

        $this->assertDatabaseHas('projects', [
            'name' => 'Confidential Defense Portal',
            'github_url' => null,
            'live_url' => null,
        ]);
    }

    public function test_admin_can_edit_and_update_project_links(): void
    {
        $project = Project::create([
            'name' => 'Telemetry Hub',
            'slug' => 'telemetry-hub',
            'industry' => 'IoT',
            'summary' => 'IoT telemetry gateway.',
            'github_url' => 'https://github.com/thetechcraft/old-telemetry',
            'live_url' => 'https://old-demo.thetechcraft.com',
            'status' => 'completed',
            'is_published' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->put(route('admin.projects.update', $project), [
                'name' => 'Telemetry Hub Enterprise',
                'industry' => 'IoT & Edge',
                'summary' => 'Updated telemetry system.',
                'github_url' => 'https://github.com/thetechcraft/telemetry-v2',
                'live_url' => 'https://telemetry.thetechcraft.com',
                'status' => 'completed',
                'is_published' => '1',
            ]);

        $response->assertRedirect(route('admin.projects.index'));

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Telemetry Hub Enterprise',
            'github_url' => 'https://github.com/thetechcraft/telemetry-v2',
            'live_url' => 'https://telemetry.thetechcraft.com',
        ]);
    }

    public function test_admin_can_clear_previously_saved_links(): void
    {
        $project = Project::create([
            'name' => 'Private Banking Core',
            'slug' => 'private-banking-core',
            'industry' => 'Finance',
            'summary' => 'Core banking ledger.',
            'github_url' => 'https://github.com/thetechcraft/private-banking',
            'live_url' => 'https://demo.bank.thetechcraft.com',
            'status' => 'completed',
            'is_published' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->put(route('admin.projects.update', $project), [
                'name' => 'Private Banking Core',
                'industry' => 'Finance',
                'summary' => 'Core banking ledger with cleared links.',
                'github_url' => '',
                'live_url' => '',
                'status' => 'completed',
                'is_published' => '1',
            ]);

        $response->assertRedirect(route('admin.projects.index'));

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'github_url' => null,
            'live_url' => null,
        ]);

        $fresh = $project->fresh();
        $this->assertFalse($fresh->hasExternalLinks());
    }

    public function test_validation_rejects_non_github_urls_for_github_field(): void
    {
        $response = $this->actingAs($this->admin)
            ->from(route('admin.projects.create'))
            ->post(route('admin.projects.store'), [
                'name' => 'Invalid GitHub Test',
                'industry' => 'Testing',
                'summary' => 'Testing validation rules.',
                'github_url' => 'https://gitlab.com/username/project',
                'status' => 'planned',
            ]);

        $response->assertRedirect(route('admin.projects.create'));
        $response->assertSessionHasErrors(['github_url']);
    }

    public function test_validation_rejects_unsafe_schemes(): void
    {
        $response = $this->actingAs($this->admin)
            ->from(route('admin.projects.create'))
            ->post(route('admin.projects.store'), [
                'name' => 'XSS Attack Simulation',
                'industry' => 'Security',
                'summary' => 'Testing XSS scheme prevention.',
                'live_url' => 'javascript:alert("pwned")',
                'github_url' => 'javascript:alert("hack")',
                'status' => 'planned',
            ]);

        $response->assertRedirect(route('admin.projects.create'));
        $response->assertSessionHasErrors(['live_url', 'github_url']);
    }

    public function test_frontend_displays_both_links_when_available(): void
    {
        $project = Project::create([
            'name' => 'Smart City Surveillance System',
            'slug' => 'smart-city-surveillance-system',
            'industry' => 'Smart Cities',
            'summary' => 'Edge AI video analytics for traffic flow.',
            'github_url' => 'https://github.com/thetechcraft/smart-city-edge',
            'live_url' => 'https://traffic.smartcity.thetechcraft.com',
            'status' => 'completed',
            'is_published' => true,
        ]);

        $response = $this->get(route('projects.show', $project->slug));

        $response->assertOk()
            ->assertSee('Project Links')
            ->assertSee('View Live Project')
            ->assertSee('View Source Code')
            ->assertSee('https://traffic.smartcity.thetechcraft.com')
            ->assertSee('https://github.com/thetechcraft/smart-city-edge')
            ->assertSee('target="_blank"', false)
            ->assertSee('rel="noopener noreferrer"', false);
    }

    public function test_frontend_displays_only_github_link_when_live_is_empty(): void
    {
        $project = Project::create([
            'name' => 'Open Microservices Benchmark',
            'slug' => 'open-microservices-benchmark',
            'industry' => 'Infrastructure',
            'summary' => 'Benchmarking suite for Go and Rust services.',
            'github_url' => 'https://github.com/thetechcraft/microservice-benchmarks',
            'live_url' => null,
            'status' => 'completed',
            'is_published' => true,
        ]);

        $response = $this->get(route('projects.show', $project->slug));

        $response->assertOk()
            ->assertSee('Project Links')
            ->assertSee('View Source Code')
            ->assertSee('https://github.com/thetechcraft/microservice-benchmarks')
            ->assertDontSee('View Live Project');
    }

    public function test_frontend_displays_only_live_link_when_github_is_empty(): void
    {
        $project = Project::create([
            'name' => 'HealthCare Diagnostic Portal',
            'slug' => 'healthcare-diagnostic-portal',
            'industry' => 'HealthTech',
            'summary' => 'Clinical diagnostics and telemetry.',
            'github_url' => null,
            'live_url' => 'https://diagnostics.health.thetechcraft.com',
            'status' => 'completed',
            'is_published' => true,
        ]);

        $response = $this->get(route('projects.show', $project->slug));

        $response->assertOk()
            ->assertSee('Project Links')
            ->assertSee('View Live Project')
            ->assertSee('https://diagnostics.health.thetechcraft.com')
            ->assertDontSee('View Source Code');
    }

    public function test_frontend_displays_no_project_links_section_when_both_empty(): void
    {
        $project = Project::create([
            'name' => 'Stealth Internal Engine',
            'slug' => 'stealth-internal-engine',
            'industry' => 'Defense',
            'summary' => 'Internal research and development.',
            'github_url' => null,
            'live_url' => null,
            'status' => 'completed',
            'is_published' => true,
        ]);

        $response = $this->get(route('projects.show', $project->slug));

        $response->assertOk()
            ->assertDontSee('project-links-section', false)
            ->assertDontSee('View Live Project')
            ->assertDontSee('View Source Code');
    }
}
