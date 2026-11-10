<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Client;
use App\Models\ErrorReport;
use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\ProjectAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DiagnosticsAndAttachmentTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;
    private User $admin;
    private User $collaborator;
    private User $unassignedCollaborator;
    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->superAdmin = User::factory()->create([
            'role' => UserRole::SUPER_ADMIN,
            'status' => UserStatus::ACTIVE,
            'password' => bcrypt('SuperAdminPass123!'),
        ]);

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

        $this->unassignedCollaborator = User::factory()->create([
            'role' => UserRole::COLLABORATOR,
            'status' => UserStatus::ACTIVE,
            'password' => bcrypt('UnassignedPass123!'),
        ]);

        $client = Client::create([
            'company_name' => 'Kenya Telecommunications Corp',
            'contact_name' => 'Systems Director',
            'email' => 'director@ktc.co.ke',
        ]);

        $this->project = Project::create([
            'client_id' => $client->id,
            'name' => '5G Edge Core Gateway',
            'slug' => '5g-edge-core-gateway',
            'industry' => 'Telecommunications',
            'summary' => 'High throughput edge network switching.',
            'status' => 'in_progress',
        ]);

        ProjectAssignment::create([
            'project_id' => $this->project->id,
            'user_id' => $this->collaborator->id,
            'role_in_project' => 'Lead Telemetry Engineer',
            'status' => 'active',
        ]);
    }

    public function test_telemetry_client_error_ingestion_and_deduplication(): void
    {
        $payload = [
            'message' => 'Uncaught TypeError: Cannot read properties of undefined (reading "map")',
            'stack_trace' => "TypeError: Cannot read properties of undefined\n    at renderList (app.js:42:15)",
            'url' => 'https://business.thetechcraft.co.ke/solutions/cloud-engineering',
            'category' => 'javascript.type_error',
            'severity' => 'error',
        ];

        // 1st report
        $res1 = $this->postJson(route('telemetry.report'), $payload);
        $res1->assertStatus(201);
        $res1->assertJson(['success' => true, 'deduplicated' => false]);

        $this->assertDatabaseHas('error_reports', [
            'source' => 'frontend',
            'category' => 'javascript.type_error',
            'occurrence_count' => 1,
            'status' => 'new',
        ]);

        // 2nd report identical
        $res2 = $this->postJson(route('telemetry.report'), $payload);
        $res2->assertStatus(200);
        $res2->assertJson(['success' => true, 'deduplicated' => true]);

        $this->assertDatabaseHas('error_reports', [
            'category' => 'javascript.type_error',
            'occurrence_count' => 2,
        ]);
    }

    public function test_super_admin_diagnostics_and_error_resolution(): void
    {
        // Standard admin cannot view diagnostics
        $this->actingAs($this->admin);
        $this->get(route('admin.diagnostics.errors'))->assertForbidden();

        // Super admin has access
        $this->actingAs($this->superAdmin);
        $this->get(route('admin.diagnostics.errors'))->assertOk();

        $error = ErrorReport::create([
            'error_uuid' => 'test-uuid-999',
            'source' => 'backend',
            'severity' => 'critical',
            'category' => 'DatabaseException',
            'message' => 'Connection timeout to replica',
            'status' => 'new',
        ]);

        // Resolve error
        $this->put(route('admin.diagnostics.errors.resolve', $error))->assertRedirect();
        $error->refresh();
        $this->assertEquals('resolved', $error->status);

        // Clear resolved
        $this->post(route('admin.diagnostics.errors.clear_resolved'))->assertRedirect();
        $this->assertDatabaseMissing('error_reports', ['id' => $error->id]);
    }

    public function test_super_admin_user_management(): void
    {
        $this->actingAs($this->superAdmin);

        $this->get(route('admin.users.index'))->assertOk();

        // Invite new staff member
        $this->post(route('admin.users.store'), [
            'name' => 'Brian Kiprop',
            'email' => 'brian@thetechcraft.co.ke',
            'role' => 'admin',
        ])->assertRedirect(route('admin.users.index'));

        $newUser = User::where('email', 'brian@thetechcraft.co.ke')->first();
        $this->assertNotNull($newUser);
        $this->assertEquals(UserRole::ADMIN, $newUser->role);
        $this->assertEquals(UserStatus::PENDING_INVITATION, $newUser->status);

        // Update role and status
        $this->put(route('admin.users.update', $newUser), [
            'role' => 'super_admin',
            'status' => 'active',
        ])->assertRedirect(route('admin.users.index'));

        $newUser->refresh();
        $this->assertEquals(UserRole::SUPER_ADMIN, $newUser->role);
        $this->assertEquals(UserStatus::ACTIVE, $newUser->status);

        // Self-suspension safeguard
        $res = $this->put(route('admin.users.update', $this->superAdmin), [
            'role' => 'super_admin',
            'status' => 'suspended',
        ]);
        $res->assertSessionHasErrors('status');
    }

    public function test_project_attachment_upload_and_tenant_isolated_download(): void
    {
        $this->actingAs($this->admin);

        $file = UploadedFile::fake()->create('architecture_spec.pdf', 1024, 'application/pdf');

        $this->post(route('admin.projects.attachments.store', $this->project), [
            'attachment' => $file,
            'is_private' => '1',
        ])->assertRedirect();

        $attachment = ProjectAttachment::where('project_id', $this->project->id)->first();
        $this->assertNotNull($attachment);
        $this->assertEquals('architecture_spec.pdf', $attachment->file_name);

        // Assigned collaborator can download
        $this->actingAs($this->collaborator);
        $downloadRes = $this->get(route('projects.attachments.download', [$this->project, $attachment]));
        $downloadRes->assertOk();

        // Unassigned collaborator gets 403 Forbidden
        $this->actingAs($this->unassignedCollaborator);
        $this->get(route('projects.attachments.download', [$this->project, $attachment]))->assertForbidden();

        // Admin can delete attachment
        $this->actingAs($this->admin);
        $this->delete(route('admin.projects.attachments.destroy', [$this->project, $attachment]))->assertRedirect();
        $this->assertDatabaseMissing('project_attachments', ['id' => $attachment->id]);
    }

    public function test_project_assignment_management(): void
    {
        $this->actingAs($this->admin);

        // Assign unassigned collaborator
        $this->post(route('admin.projects.assignments.store', $this->project), [
            'user_id' => $this->unassignedCollaborator->id,
            'role_in_project' => 'Cloud Security Auditor',
            'status' => 'active',
            'notes' => 'Perform CIS benchmark review',
        ])->assertRedirect();

        $assignment = ProjectAssignment::where('project_id', $this->project->id)
            ->where('user_id', $this->unassignedCollaborator->id)
            ->first();
        $this->assertNotNull($assignment);
        $this->assertEquals('Cloud Security Auditor', $assignment->role_in_project);

        // Remove assignment
        $this->delete(route('admin.projects.assignments.destroy', [$this->project, $assignment]))->assertRedirect();
        $this->assertDatabaseMissing('project_assignments', ['id' => $assignment->id]);
    }
}
