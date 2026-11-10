<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Inquiry;
use App\Models\InquiryNote;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InquiryManagementTest extends TestCase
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

    public function test_guest_and_collaborator_are_denied_access(): void
    {
        $inquiry = Inquiry::create([
            'reference' => 'INQ-TEST001',
            'type' => 'project',
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'description' => 'Test enterprise project inquiry',
            'status' => 'new',
        ]);

        $this->get(route('admin.inquiries.index'))->assertRedirect(route('login'));
        $this->get(route('admin.inquiries.show', $inquiry))->assertRedirect(route('login'));

        $this->actingAs($this->collaborator);
        $this->get(route('admin.inquiries.index'))->assertForbidden();
        $this->get(route('admin.inquiries.show', $inquiry))->assertForbidden();
    }

    public function test_admin_can_view_inquiries_and_filter(): void
    {
        $this->actingAs($this->admin);

        Inquiry::create([
            'reference' => 'INQ-AAA111',
            'type' => 'project',
            'name' => 'Alice Tech',
            'organization' => 'Alice Corp',
            'email' => 'alice@corp.com',
            'description' => 'Cloud migration requirement',
            'status' => 'new',
        ]);

        Inquiry::create([
            'reference' => 'INQ-BBB222',
            'type' => 'project',
            'name' => 'Bob Finance',
            'organization' => 'Bob Holdings',
            'email' => 'bob@holdings.com',
            'description' => 'Payment integration project',
            'status' => 'in_discussion',
        ]);

        // All
        $resAll = $this->get(route('admin.inquiries.index'));
        $resAll->assertOk();
        $resAll->assertSee('INQ-AAA111');
        $resAll->assertSee('INQ-BBB222');

        // Filter by status
        $resFiltered = $this->get(route('admin.inquiries.index', ['status' => 'in_discussion']));
        $resFiltered->assertOk();
        $resFiltered->assertSee('INQ-BBB222');
        $resFiltered->assertDontSee('INQ-AAA111');

        // Search by keyword
        $resSearch = $this->get(route('admin.inquiries.index', ['search' => 'Alice']));
        $resSearch->assertOk();
        $resSearch->assertSee('INQ-AAA111');
        $resSearch->assertDontSee('INQ-BBB222');
    }

    public function test_admin_can_update_status_and_assign_inquiry(): void
    {
        $this->actingAs($this->admin);

        $inquiry = Inquiry::create([
            'reference' => 'INQ-STAGE01',
            'type' => 'project',
            'name' => 'Charles Maina',
            'email' => 'charles@maina.co.ke',
            'description' => 'Need architectural audit of banking core',
            'status' => 'new',
        ]);

        $response = $this->put(route('admin.inquiries.status.update', $inquiry), [
            'status' => 'under_review',
            'assigned_to' => $this->admin->id,
        ]);

        $response->assertRedirect(route('admin.inquiries.show', $inquiry));

        $inquiry->refresh();
        $this->assertEquals('under_review', $inquiry->status);
        $this->assertEquals($this->admin->id, $inquiry->assigned_to);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'inquiry.status_updated',
            'subject_id' => $inquiry->id,
        ]);
    }

    public function test_admin_can_add_internal_notes(): void
    {
        $this->actingAs($this->admin);

        $inquiry = Inquiry::create([
            'reference' => 'INQ-NOTE01',
            'type' => 'project',
            'name' => 'David Kimani',
            'email' => 'david@kimani.com',
            'description' => 'ERP implementation inquiry',
            'status' => 'contacted',
        ]);

        $response = $this->post(route('admin.inquiries.notes.store', $inquiry), [
            'note' => 'Spoke with David today. Scope covers inventory and accounting modules. Budget is KES 5M.',
        ]);

        $response->assertRedirect(route('admin.inquiries.show', $inquiry));

        $this->assertDatabaseHas('inquiry_notes', [
            'inquiry_id' => $inquiry->id,
            'user_id' => $this->admin->id,
            'note' => 'Spoke with David today. Scope covers inventory and accounting modules. Budget is KES 5M.',
        ]);
    }

    public function test_admin_can_convert_inquiry_to_client_and_project(): void
    {
        $this->actingAs($this->admin);

        $inquiry = Inquiry::create([
            'reference' => 'INQ-CONVERT01',
            'type' => 'project',
            'name' => 'Evelyn Njeri',
            'organization' => 'Savannah Logistics Group',
            'email' => 'evelyn@savannahlogistics.com',
            'phone' => '+254 722 999 888',
            'description' => 'Real-time fleet tracking and IoT sensor telemetry platform.',
            'status' => 'proposal_sent',
        ]);

        $response = $this->post(route('admin.inquiries.convert', $inquiry));

        $client = Client::where('company_name', 'Savannah Logistics Group')->first();
        $this->assertNotNull($client);
        $this->assertEquals('Evelyn Njeri', $client->contact_name);

        $project = Project::where('client_id', $client->id)->first();
        $this->assertNotNull($project);
        $this->assertStringContainsString('Savannah Logistics Group', $project->name);

        $response->assertRedirect(route('admin.projects.edit', $project));

        $inquiry->refresh();
        $this->assertEquals('converted', $inquiry->status);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'inquiry.converted_to_project',
            'subject_id' => $inquiry->id,
        ]);
    }
}
