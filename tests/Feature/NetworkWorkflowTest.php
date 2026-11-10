<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Client;
use App\Models\CollaboratorProfile;
use App\Models\PartnerProfile;
use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\ProjectUpdate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NetworkWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $collaborator;
    private User $partner;
    private Project $project;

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

        $this->partner = User::factory()->create([
            'role' => UserRole::PARTNER,
            'status' => UserStatus::ACTIVE,
            'password' => bcrypt('PartnerPass123!'),
        ]);

        $client = Client::create([
            'company_name' => 'Kenya National Tech Systems',
            'contact_name' => 'Chief Operations',
            'email' => 'ops@knts.go.ke',
        ]);

        $this->project = Project::create([
            'client_id' => $client->id,
            'name' => 'GovCloud Platform Modernization',
            'slug' => 'govcloud-platform-modernization',
            'industry' => 'Public Sector',
            'summary' => 'Modernizing legacy state cloud infrastructure.',
            'status' => 'in_progress',
            'is_published' => true,
        ]);
    }

    public function test_admin_can_approve_collaborator_application_and_issue_invite(): void
    {
        $this->actingAs($this->admin);

        $app = Application::create([
            'type' => 'collaborator',
            'name' => 'Faith Muthoni',
            'email' => 'faith.muthoni@engineer.co.ke',
            'phone' => '+254 700 123 456',
            'website_or_portfolio' => 'https://faithmuthoni.dev',
            'skills_or_services' => 'Kubernetes, Go, Distributed Systems, Terraform',
            'message' => 'Experienced cloud systems engineer with 6 years designing multi-region architectures.',
            'status' => 'pending',
        ]);

        $this->get(route('admin.applications.index'))->assertOk();
        $this->get(route('admin.applications.show', $app))->assertOk();

        // Approve application
        $response = $this->post(route('admin.applications.approve', $app), [
            'admin_notes' => 'Exceptional distributed systems background.',
        ]);

        $response->assertRedirect(route('admin.applications.show', $app));

        $app->refresh();
        $this->assertEquals('approved', $app->status);
        $this->assertEquals($this->admin->id, $app->reviewed_by);

        $user = User::where('email', 'faith.muthoni@engineer.co.ke')->first();
        $this->assertNotNull($user);
        $this->assertEquals(UserRole::COLLABORATOR, $user->role);
        $this->assertEquals(UserStatus::PENDING_INVITATION, $user->status);
        $this->assertNotNull($user->invitation_token);

        $profile = CollaboratorProfile::where('user_id', $user->id)->first();
        $this->assertNotNull($profile);
        $this->assertContains('Kubernetes', $profile->skills);

        // Verify newly invited user can accept invitation and set password
        auth()->logout();
        $this->post(route('invitation.submit', $user->invitation_token), [
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
        ])->assertRedirect(route('collaborator.dashboard'));

        $user->refresh();
        $this->assertEquals(UserStatus::ACTIVE, $user->status);
        $this->assertNull($user->invitation_token);
    }

    public function test_admin_can_approve_partner_application(): void
    {
        $this->actingAs($this->admin);

        $app = Application::create([
            'type' => 'partner',
            'name' => 'Samuel Ochieng',
            'organization_name' => 'Savannah Networks Ltd',
            'email' => 'partnerships@savannahnetworks.co.ke',
            'website_or_portfolio' => 'https://savannahnetworks.co.ke',
            'message' => 'Leading fiber and ISP infrastructure provider in Western Kenya.',
            'status' => 'pending',
        ]);

        $this->post(route('admin.applications.approve', $app))->assertRedirect(route('admin.applications.show', $app));

        $user = User::where('email', 'partnerships@savannahnetworks.co.ke')->first();
        $this->assertNotNull($user);
        $this->assertEquals(UserRole::PARTNER, $user->role);

        $partnerProfile = PartnerProfile::where('user_id', $user->id)->first();
        $this->assertNotNull($partnerProfile);
        $this->assertEquals('Savannah Networks Ltd', $partnerProfile->organization_name);
    }

    public function test_admin_can_reject_application(): void
    {
        $this->actingAs($this->admin);

        $app = Application::create([
            'type' => 'collaborator',
            'name' => 'Spam Applicant',
            'email' => 'spam@test.com',
            'message' => 'Spam message',
            'status' => 'pending',
        ]);

        $this->post(route('admin.applications.reject', $app), [
            'admin_notes' => 'Incomplete credentials',
        ])->assertRedirect(route('admin.applications.show', $app));

        $app->refresh();
        $this->assertEquals('rejected', $app->status);
        $this->assertEquals('Incomplete credentials', $app->admin_notes);
    }

    public function test_collaborator_can_manage_own_profile(): void
    {
        $this->actingAs($this->collaborator);

        $this->get(route('collaborator.dashboard'))->assertOk();
        $this->get(route('collaborator.profile'))->assertOk();

        $response = $this->put(route('collaborator.profile.update'), [
            'title' => 'Principal SRE & DevOps Engineer',
            'years_of_experience' => 7,
            'skills' => 'Kubernetes, AWS, Go, Prometheus, Helm, Envoy',
            'availability_status' => 'available',
            'portfolio_url' => 'https://myportfoliodev.co.ke',
            'github_url' => 'https://github.com/mycollab',
            'bio' => 'Specialized in multi-tenant Kubernetes and high-throughput telemetry pipelines.',
        ]);

        $response->assertRedirect(route('collaborator.profile'));

        $profile = CollaboratorProfile::where('user_id', $this->collaborator->id)->first();
        $this->assertNotNull($profile);
        $this->assertEquals('Principal SRE & DevOps Engineer', $profile->title);
        $this->assertEquals('available', $profile->availability_status);
        $this->assertContains('Prometheus', $profile->skills);
    }

    public function test_collaborator_can_submit_progress_update_on_assigned_project(): void
    {
        // Assign collaborator to project
        ProjectAssignment::create([
            'project_id' => $this->project->id,
            'user_id' => $this->collaborator->id,
            'role_in_project' => 'Lead Infrastructure Architect',
            'status' => 'active',
        ]);

        $this->actingAs($this->collaborator);

        $this->get(route('collaborator.projects'))->assertOk();
        $this->get(route('collaborator.projects.show', $this->project))->assertOk();

        $response = $this->post(route('collaborator.projects.updates.store', $this->project), [
            'title' => 'Provisioned EKS Cluster with GitOps Sync',
            'update_text' => 'Provisioned Terraform modules, verified ingress controllers, and integrated ArgoCD for automated deployments.',
        ]);

        $response->assertRedirect(route('collaborator.projects.show', $this->project));

        $this->assertDatabaseHas('project_updates', [
            'project_id' => $this->project->id,
            'user_id' => $this->collaborator->id,
            'title' => 'Provisioned EKS Cluster with GitOps Sync',
        ]);
    }

    public function test_collaborator_cannot_view_or_update_unassigned_project(): void
    {
        // Unassigned project
        $unassignedProject = Project::create([
            'name' => 'Secret Banking Core',
            'slug' => 'secret-banking-core',
            'industry' => 'Finance',
            'summary' => 'Confidential engagement',
            'status' => 'in_progress',
        ]);

        $this->actingAs($this->collaborator);

        // Attempt to view
        $this->get(route('collaborator.projects.show', $unassignedProject))->assertForbidden();

        // Attempt to post update
        $this->post(route('collaborator.projects.updates.store', $unassignedProject), [
            'title' => 'Unauthorized update',
            'update_text' => 'Should fail',
        ])->assertForbidden();
    }

    public function test_partner_portal_workflows_and_isolation(): void
    {
        $this->actingAs($this->partner);

        $this->get(route('partner.dashboard'))->assertOk();
        $this->get(route('partner.profile'))->assertOk();

        // Update profile
        $this->put(route('partner.profile.update'), [
            'organization_name' => 'Equator Cloud Solutions Ltd',
            'registration_number' => 'PVT-998877',
            'industry' => 'Managed Cloud Services',
            'contact_email' => 'enterprise@equatorcloud.co.ke',
            'contact_phone' => '+254 711 000 111',
            'address' => 'Upper Hill Financial District',
            'city' => 'Nairobi',
            'country' => 'Kenya',
            'description' => 'Enterprise hybrid cloud architects and VMware / AWS partners.',
        ])->assertRedirect(route('partner.profile'));

        $profile = PartnerProfile::where('user_id', $this->partner->id)->first();
        $this->assertEquals('Equator Cloud Solutions Ltd', $profile->organization_name);

        // Cannot view unassigned project
        $this->get(route('partner.projects.show', $this->project))->assertForbidden();

        // Assign partner to project
        ProjectAssignment::create([
            'project_id' => $this->project->id,
            'user_id' => $this->partner->id,
            'role_in_project' => 'Cloud Colocation & Data Center Partner',
            'status' => 'active',
        ]);

        // Now authorized
        $this->get(route('partner.projects.show', $this->project))->assertOk();
    }
}
