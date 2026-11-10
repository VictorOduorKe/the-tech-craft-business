<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\CollaborationSetting;
use App\Models\User;
use App\Services\CollaborationManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CollaborationLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $standardUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => UserRole::SUPER_ADMIN,
            'status' => UserStatus::ACTIVE,
            'password' => bcrypt('AdminPass123!'),
        ]);

        $this->standardUser = User::factory()->create([
            'role' => UserRole::COLLABORATOR,
            'status' => UserStatus::ACTIVE,
            'password' => bcrypt('CollabPass123!'),
        ]);
    }

    public function test_collaboration_applications_are_closed_by_default_without_configuration(): void
    {
        // Zero records in collaboration_settings
        $this->assertEquals(0, CollaborationSetting::count());
        $this->assertFalse(CollaborationSetting::isOpen());
        $this->assertEquals('CLOSED', CollaborationSetting::current()->getStatusString());

        // Public page shows closed state
        $response = $this->get('/network/apply/collaborator');
        $response->assertOk();
        $response->assertSee('Applications Currently Closed');
        $response->assertSee('Collaboration applications are currently closed.');
        $response->assertDontSee('Submit Application');
    }

    public function test_closed_form_rejects_direct_http_submissions(): void
    {
        $this->assertFalse(CollaborationSetting::isOpen());

        $payload = [
            'name' => 'Intruder Candidate',
            'email' => 'intruder@example.com',
            'skills_or_services' => 'DevOps',
            'message' => 'Attempting submission during closed window.',
        ];

        $response = $this->post('/network/apply/collaborator', $payload);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('applications', [
            'email' => 'intruder@example.com',
        ]);
    }

    public function test_unauthorized_users_cannot_access_or_modify_collaboration_lifecycle(): void
    {
        // Guest
        $this->get('/admin/collaboration')->assertRedirect('/login');
        $this->post('/admin/collaboration/open')->assertRedirect('/login');
        $this->post('/admin/collaboration/close')->assertRedirect('/login');
        $this->post('/admin/collaboration/capacity', ['required_collaborators' => 10])->assertRedirect('/login');

        // Non-admin (Collaborator)
        $this->actingAs($this->standardUser);
        $this->get('/admin/collaboration')->assertForbidden();
        $this->post('/admin/collaboration/open')->assertForbidden();
        $this->post('/admin/collaboration/close')->assertForbidden();
        $this->post('/admin/collaboration/capacity', ['required_collaborators' => 10])->assertForbidden();
    }

    public function test_authorized_administrator_can_explicitly_open_and_close_applications(): void
    {
        $this->actingAs($this->admin);

        // Open applications
        $response = $this->post('/admin/collaboration/open');
        $response->assertRedirect('/admin/collaboration');
        $this->assertTrue(CollaborationSetting::isOpen());
        $this->assertEquals('OPEN', CollaborationSetting::current()->getStatusString());

        // Check public page is now open
        $public = $this->get('/network/apply/collaborator');
        $public->assertOk();
        $public->assertSee('Submit Application');

        // Close applications manually with custom reason
        $response = $this->post('/admin/collaboration/close', [
            'reason' => 'Reviewing existing applications',
        ]);
        $response->assertRedirect('/admin/collaboration');
        $this->assertFalse(CollaborationSetting::isOpen());
        $this->assertEquals('Reviewing existing applications', CollaborationSetting::current()->closure_reason);

        // Check audit log
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'collaboration.closed',
        ]);
    }

    public function test_administrator_can_configure_collaborator_capacity(): void
    {
        $this->actingAs($this->admin);

        // Positive integer capacity update
        $response = $this->post('/admin/collaboration/capacity', [
            'required_collaborators' => 7,
        ]);
        $response->assertRedirect('/admin/collaboration');

        $setting = CollaborationSetting::current();
        $this->assertEquals(7, $setting->required_collaborators);

        // Reject invalid capacity <= 0
        $invalid = $this->post('/admin/collaboration/capacity', [
            'required_collaborators' => 0,
        ]);
        $invalid->assertSessionHasErrors(['required_collaborators']);
    }

    public function test_only_approved_collaborators_count_toward_capacity(): void
    {
        // Open applications with capacity 3
        CollaborationSetting::create([
            'is_open' => true,
            'required_collaborators' => 3,
        ]);

        // Create 2 pending collaborator applications
        Application::create([
            'type' => 'collaborator',
            'name' => 'Pending 1',
            'email' => 'p1@example.com',
            'message' => 'Pending 1',
            'skills_or_services' => 'PHP',
            'status' => 'pending',
        ]);
        Application::create([
            'type' => 'collaborator',
            'name' => 'Pending 2',
            'email' => 'p2@example.com',
            'message' => 'Pending 2',
            'skills_or_services' => 'Python',
            'status' => 'pending',
        ]);

        // Create 1 under review application
        Application::create([
            'type' => 'collaborator',
            'name' => 'Under Review 1',
            'email' => 'ur1@example.com',
            'message' => 'Under Review',
            'skills_or_services' => 'AWS',
            'status' => 'under_review',
        ]);

        // Create 1 rejected application
        Application::create([
            'type' => 'collaborator',
            'name' => 'Rejected 1',
            'email' => 'rej@example.com',
            'message' => 'Rejected',
            'skills_or_services' => 'C++',
            'status' => 'rejected',
        ]);

        // Create 1 withdrawn application
        Application::create([
            'type' => 'collaborator',
            'name' => 'Withdrawn 1',
            'email' => 'withdrawn@example.com',
            'message' => 'Withdrawn',
            'skills_or_services' => 'Go',
            'status' => 'withdrawn',
        ]);

        // Create 1 partner application (should NOT count toward collaborator capacity)
        Application::create([
            'type' => 'partner',
            'name' => 'Partner Approved',
            'email' => 'partner@example.com',
            'message' => 'Partner',
            'status' => 'approved',
        ]);

        // Approved count should still be 0
        $this->assertEquals(0, CollaborationSetting::approvedCount());
        $this->assertEquals(3, CollaborationSetting::current()->remainingPositions());

        // Create 1 approved collaborator
        Application::create([
            'type' => 'collaborator',
            'name' => 'Approved 1',
            'email' => 'app1@example.com',
            'message' => 'Approved',
            'skills_or_services' => 'Laravel',
            'status' => 'approved',
        ]);

        $this->assertEquals(1, CollaborationSetting::approvedCount());
        $this->assertEquals(2, CollaborationSetting::current()->remainingPositions());
    }

    public function test_automatic_closure_when_capacity_is_reached(): void
    {
        $this->actingAs($this->admin);

        // Configure capacity = 2 and open
        $setting = CollaborationSetting::create([
            'is_open' => true,
            'required_collaborators' => 2,
        ]);

        $app1 = Application::create([
            'type' => 'collaborator',
            'name' => 'Candidate One',
            'email' => 'cand1@example.com',
            'skills_or_services' => 'Laravel',
            'message' => 'First applicant',
            'status' => 'pending',
        ]);

        $app2 = Application::create([
            'type' => 'collaborator',
            'name' => 'Candidate Two',
            'email' => 'cand2@example.com',
            'skills_or_services' => 'Docker',
            'message' => 'Second applicant',
            'status' => 'pending',
        ]);

        // Approve 1st applicant -> still open
        $this->post("/admin/applications/{$app1->id}/approve");
        $this->assertTrue(CollaborationSetting::isOpen());
        $this->assertEquals(1, CollaborationSetting::approvedCount());

        // Approve 2nd applicant -> reaches capacity (2 of 2) -> automatically closed
        $this->post("/admin/applications/{$app2->id}/approve");

        $setting->refresh();
        $this->assertFalse($setting->is_open);
        $this->assertFalse(CollaborationSetting::isOpen());
        $this->assertEquals('CAPACITY REACHED', $setting->getStatusString());
        $this->assertEquals('capacity_reached', $setting->closure_reason);

        // Verify public form now returns capacity message and 403 on submission
        $public = $this->get('/network/apply/collaborator');
        $public->assertOk();
        $public->assertSee('Collaboration Capacity Reached');
        $public->assertSee('We have currently reached our collaboration capacity and are no longer accepting applications.');

        $rejectedPost = $this->post('/network/apply/collaborator', [
            'name' => 'Too Late Candidate',
            'email' => 'late@example.com',
            'skills_or_services' => 'Rust',
            'message' => 'Applying after capacity reached',
        ]);
        $rejectedPost->assertStatus(403);
    }

    public function test_reopening_refused_when_capacity_has_been_reached_until_capacity_is_increased(): void
    {
        $this->actingAs($this->admin);

        // 2 approved collaborators, capacity 2, closed
        CollaborationSetting::create([
            'is_open' => false,
            'required_collaborators' => 2,
            'closure_reason' => 'capacity_reached',
        ]);

        Application::create([
            'type' => 'collaborator',
            'name' => 'Collab 1',
            'email' => 'c1@example.com',
            'message' => 'M1',
            'skills_or_services' => 'S1',
            'status' => 'approved',
        ]);
        Application::create([
            'type' => 'collaborator',
            'name' => 'Collab 2',
            'email' => 'c2@example.com',
            'message' => 'M2',
            'skills_or_services' => 'S2',
            'status' => 'approved',
        ]);

        // Attempting to reopen without increasing capacity must be rejected
        $attempt = $this->post('/admin/collaboration/open');
        $attempt->assertSessionHasErrors(['capacity']);
        $this->assertFalse(CollaborationSetting::isOpen());

        // Increase capacity to 5 -> must NOT automatically reopen
        $this->post('/admin/collaboration/capacity', ['required_collaborators' => 5]);
        $this->assertFalse(CollaborationSetting::isOpen());

        // Now explicit reopening succeeds
        $reopen = $this->post('/admin/collaboration/open');
        $reopen->assertRedirect('/admin/collaboration');
        $this->assertTrue(CollaborationSetting::isOpen());
        $this->assertEquals(3, CollaborationSetting::current()->remainingPositions());
    }

    public function test_existing_applications_are_preserved_across_status_changes(): void
    {
        $this->actingAs($this->admin);

        CollaborationSetting::create([
            'is_open' => true,
            'required_collaborators' => 5,
        ]);

        $app = Application::create([
            'type' => 'collaborator',
            'name' => 'Preserved Applicant',
            'email' => 'preserved@example.com',
            'skills_or_services' => 'Linux / MySQL',
            'message' => 'Historical record test',
            'status' => 'pending',
        ]);

        // Move to under review
        $this->post("/admin/applications/{$app->id}/under-review");
        $this->assertEquals('under_review', $app->fresh()->status);

        // Close applications
        $this->post('/admin/collaboration/close', ['reason' => 'Temporarily unavailable']);

        // Application record is intact and uncorrupted
        $this->assertDatabaseHas('applications', [
            'id' => $app->id,
            'status' => 'under_review',
            'email' => 'preserved@example.com',
        ]);

        // Withdraw application
        $this->post("/admin/applications/{$app->id}/withdraw");
        $this->assertEquals('withdrawn', $app->fresh()->status);
    }
}

