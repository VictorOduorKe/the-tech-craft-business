<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Mail\AccountBlockedMail;
use App\Mail\AccountInvitationMail;
use App\Mail\AccountUnblockedMail;
use App\Mail\AdminPasswordResetMail;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Invitation;
use App\Models\User;
use App\Services\InvitationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\TestCase;

class InvitationAndUserManagementTest extends TestCase
{
    use DatabaseTransactions;

    private User $superAdmin;
    private User $admin;
    private User $collaborator;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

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
    }

    /*
    |--------------------------------------------------------------------------
    | Invitation Management Tests
    |--------------------------------------------------------------------------
    */

    public function test_approved_partner_collaborator_and_volunteer_can_receive_invitation(): void
    {
        $partnerApp = Application::create([
            'type' => 'partner',
            'name' => 'Acme Partner Ltd',
            'email' => 'partner@acme.example.com',
            'phone' => '+254711000111',
            'organization_name' => 'Acme Corp',
            'message' => 'Partner application statement',
            'status' => 'approved',
            'reviewed_by' => $this->admin->id,
            'reviewed_at' => now(),
        ]);

        $volunteerApp = Application::create([
            'type' => 'volunteer',
            'name' => 'Jane Volunteer',
            'email' => 'jane@volunteer.example.com',
            'phone' => '+254722000222',
            'message' => 'Community volunteer application',
            'status' => 'approved',
            'reviewed_by' => $this->admin->id,
            'reviewed_at' => now(),
        ]);

        $service = app(InvitationService::class);

        // Issue partner invitation
        $partnerRes = $service->createAndSendInvitation($partnerApp, $this->admin);
        $this->assertNotNull($partnerRes['invitation']);
        $this->assertEquals(Invitation::CATEGORY_PARTNER, $partnerRes['invitation']->category);
        $this->assertEquals('pending', $partnerRes['invitation']->status);
        // Verify raw token is NOT stored in the database
        $this->assertDatabaseMissing('invitations', ['token_hash' => $partnerRes['plain_token']]);
        $this->assertDatabaseHas('invitations', ['token_hash' => hash('sha256', $partnerRes['plain_token'])]);

        // Issue volunteer invitation
        $volunteerRes = $service->createAndSendInvitation($volunteerApp, $this->admin);
        $this->assertEquals(Invitation::CATEGORY_VOLUNTEER, $volunteerRes['invitation']->category);

        Mail::assertSent(AccountInvitationMail::class, 2);
    }

    public function test_unapproved_applications_cannot_receive_invitations(): void
    {
        $pendingApp = Application::create([
            'type' => 'collaborator',
            'name' => 'Pending Applicant',
            'email' => 'pending@example.com',
            'message' => 'Pending review',
            'status' => 'pending',
        ]);

        $service = app(InvitationService::class);

        $this->expectException(\InvalidArgumentException::class);
        $service->createAndSendInvitation($pendingApp, $this->admin);
    }

    public function test_bulk_invitations_issue_successfully(): void
    {
        $app1 = Application::create([
            'type' => 'collaborator',
            'name' => 'Dev One',
            'email' => 'dev1@example.com',
            'message' => 'Dev one message',
            'status' => 'approved',
            'reviewed_by' => $this->admin->id,
            'reviewed_at' => now(),
        ]);

        $app2 = Application::create([
            'type' => 'partner',
            'name' => 'Partner Two',
            'email' => 'partner2@example.com',
            'message' => 'Partner two message',
            'status' => 'approved',
            'reviewed_by' => $this->admin->id,
            'reviewed_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.invitations.bulk_send'), [
            'application_ids' => [$app1->id, $app2->id],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('invitations', ['email' => 'dev1@example.com', 'status' => 'pending']);
        $this->assertDatabaseHas('invitations', ['email' => 'partner2@example.com', 'status' => 'pending']);
        Mail::assertSent(AccountInvitationMail::class, 2);
    }

    public function test_resending_invitation_invalidates_previous_token(): void
    {
        $app = Application::create([
            'type' => 'collaborator',
            'name' => 'Resend Target',
            'email' => 'resend@example.com',
            'message' => 'Needs resend',
            'status' => 'approved',
            'reviewed_by' => $this->admin->id,
            'reviewed_at' => now(),
        ]);

        $service = app(InvitationService::class);
        $first = $service->createAndSendInvitation($app, $this->admin);

        // Resend invitation
        $second = $service->resendInvitation($first['invitation'], $this->admin);

        $this->assertEquals('revoked', $first['invitation']->fresh()->status);
        $this->assertEquals('pending', $second['invitation']->status);
        $this->assertNotEquals($first['plain_token'], $second['plain_token']);
    }

    public function test_revoking_invitation_prevents_activation(): void
    {
        $app = Application::create([
            'type' => 'partner',
            'name' => 'Revoke Target',
            'email' => 'revoke@example.com',
            'message' => 'To be revoked',
            'status' => 'approved',
            'reviewed_by' => $this->admin->id,
            'reviewed_at' => now(),
        ]);

        $service = app(InvitationService::class);
        $res = $service->createAndSendInvitation($app, $this->admin);

        // Revoke
        $this->actingAs($this->admin)->post(route('admin.invitations.revoke', $res['invitation']));
        $this->assertEquals('revoked', $res['invitation']->fresh()->status);

        // Attempt activation should fail
        $this->expectException(\InvalidArgumentException::class);
        $service->acceptInvitation($res['plain_token'], 'StrongPassword123!');
    }

    public function test_expired_invitation_cannot_be_activated(): void
    {
        $app = Application::create([
            'type' => 'collaborator',
            'name' => 'Expired Target',
            'email' => 'expired@example.com',
            'message' => 'Expired test',
            'status' => 'approved',
            'reviewed_by' => $this->admin->id,
            'reviewed_at' => now(),
        ]);

        $service = app(InvitationService::class);
        $res = $service->createAndSendInvitation($app, $this->admin, hoursValid: -1); // expired in the past

        $this->expectException(\InvalidArgumentException::class);
        $service->acceptInvitation($res['plain_token'], 'ValidPassword123!');
    }

    /*
    |--------------------------------------------------------------------------
    | Account Activation Tests
    |--------------------------------------------------------------------------
    */

    public function test_applicant_can_activate_account_and_set_password(): void
    {
        $app = Application::create([
            'type' => 'collaborator',
            'name' => 'Onboarding Engineer',
            'email' => 'engineer@example.com',
            'phone' => '+254700112233',
            'skills_or_services' => 'PHP, Laravel, Security',
            'message' => 'Senior developer ready to collaborate.',
            'status' => 'approved',
            'reviewed_by' => $this->admin->id,
            'reviewed_at' => now(),
        ]);

        $service = app(InvitationService::class);
        $res = $service->createAndSendInvitation($app, $this->admin);

        // View activation page
        $viewResponse = $this->get(route('invitation.accept', ['token' => $res['plain_token']]));
        $viewResponse->assertStatus(200);
        $viewResponse->assertSee('engineer@example.com');
        $viewResponse->assertSee('Onboarding Engineer');

        // Submit password form
        $submitResponse = $this->post(route('invitation.submit', ['token' => $res['plain_token']]), [
            'password' => 'SecurePass2026!',
            'password_confirmation' => 'SecurePass2026!',
        ]);

        $submitResponse->assertRedirect(route('collaborator.dashboard'));

        // Verify account state
        $user = User::where('email', 'engineer@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals(UserStatus::ACTIVE, $user->status);
        $this->assertEquals(UserRole::COLLABORATOR, $user->role);
        $this->assertTrue(Hash::check('SecurePass2026!', $user->password));
        $this->assertEquals('accepted', $res['invitation']->fresh()->status);
        $this->assertNotNull($res['invitation']->fresh()->accepted_at);

        // Verify collaborator profile created
        $this->assertDatabaseHas('collaborator_profiles', ['user_id' => $user->id]);

        // Attempting to reuse the same invitation token must fail
        $this->expectException(\InvalidArgumentException::class);
        $service->acceptInvitation($res['plain_token'], 'AnotherPassword123!');
    }

    public function test_existing_verified_account_password_is_not_overwritten_on_invitation_acceptance(): void
    {
        // Pre-existing user with an established password
        $existingUser = User::factory()->create([
            'email' => 'existing@example.com',
            'password' => Hash::make('OriginalUntouchedPassword!'),
            'status' => UserStatus::ACTIVE,
            'role' => UserRole::PARTNER,
        ]);

        $app = Application::create([
            'type' => 'partner',
            'name' => 'Existing Partner Entity',
            'email' => 'existing@example.com',
            'message' => 'Existing partner message',
            'status' => 'approved',
            'reviewed_by' => $this->admin->id,
            'reviewed_at' => now(),
        ]);

        $service = app(InvitationService::class);
        $res = $service->createAndSendInvitation($app, $this->admin);

        // Accept invitation with a different password
        $activatedUser = $service->acceptInvitation($res['plain_token'], 'NewDifferentPassword123!');

        // Original password must NOT be changed!
        $this->assertTrue(Hash::check('OriginalUntouchedPassword!', $existingUser->fresh()->password));
        $this->assertEquals($existingUser->id, $activatedUser->id);
    }

    /*
    |--------------------------------------------------------------------------
    | Super Admin User Management Tests
    |--------------------------------------------------------------------------
    */

    public function test_super_admin_can_view_user_directory_and_details(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.users.index'));
        $response->assertStatus(200);
        $response->assertSee('Centralized User Management');
        $response->assertSee($this->superAdmin->email);

        $detailResponse = $this->actingAs($this->superAdmin)->get(route('admin.users.show', $this->collaborator));
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee($this->collaborator->name);
        $detailResponse->assertSee('Technical Collaborator');
    }

    public function test_super_admin_can_block_and_unblock_user(): void
    {
        // Block user
        $blockResponse = $this->actingAs($this->superAdmin)->post(route('admin.users.block', $this->collaborator), [
            'reason' => 'Suspected unauthorized access violation',
        ]);

        $blockResponse->assertRedirect();
        $this->collaborator->refresh();
        $this->assertTrue($this->collaborator->isBlocked());
        $this->assertEquals(UserStatus::BLOCKED, $this->collaborator->status);
        $this->assertEquals('Suspected unauthorized access violation', $this->collaborator->blocked_reason);
        $this->assertNull($this->collaborator->remember_token);
        Mail::assertSent(AccountBlockedMail::class);

        // Blocked user cannot authenticate
        auth()->logout();
        $loginResponse = $this->post(route('login.submit'), [
            'email' => $this->collaborator->email,
            'password' => 'CollabPass123!',
        ]);
        $loginResponse->assertSessionHasErrors('email');
        $this->assertFalse($this->isAuthenticated());

        // Unblock user
        $unblockResponse = $this->actingAs($this->superAdmin)->post(route('admin.users.unblock', $this->collaborator));
        $unblockResponse->assertRedirect();
        $this->collaborator->refresh();
        $this->assertFalse($this->collaborator->isBlocked());
        $this->assertEquals(UserStatus::ACTIVE, $this->collaborator->status);
        Mail::assertSent(AccountUnblockedMail::class);
    }

    public function test_super_admin_can_initiate_password_reset(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('admin.users.reset_password', $this->collaborator));

        $response->assertRedirect();
        $response->assertSessionHas('status');

        Mail::assertSent(AdminPasswordResetMail::class, function ($mail) {
            return $mail->user->id === $this->collaborator->id;
        });

        // Verify password reset was audited
        $this->assertDatabaseHas('activity_logs', [
            'event_type' => ActivityLog::EVENT_PASSWORD_RESET,
            'user_id' => $this->superAdmin->id,
        ]);
    }

    public function test_super_admin_can_soft_delete_and_restore_user(): void
    {
        $targetUser = User::factory()->create([
            'role' => UserRole::COLLABORATOR,
            'status' => UserStatus::ACTIVE,
        ]);

        // Delete
        $deleteResponse = $this->actingAs($this->superAdmin)->delete(route('admin.users.destroy', $targetUser));
        $deleteResponse->assertRedirect(route('admin.users.index'));
        $this->assertSoftDeleted('users', ['id' => $targetUser->id]);

        // Restore
        $restoreResponse = $this->actingAs($this->superAdmin)->post(route('admin.users.restore', $targetUser->id));
        $restoreResponse->assertRedirect();
        $this->assertNull($targetUser->fresh()->deleted_at);
    }

    /*
    |--------------------------------------------------------------------------
    | Super Admin Security Protections
    |--------------------------------------------------------------------------
    */

    public function test_final_super_admin_cannot_be_blocked_or_deleted(): void
    {
        // Only one super admin in setUp
        $this->assertEquals(1, User::where('role', UserRole::SUPER_ADMIN)->count());

        // Attempting to block self or final super admin
        $blockResponse = $this->actingAs($this->superAdmin)->post(route('admin.users.block', $this->superAdmin), [
            'reason' => 'Test invalid block',
        ]);
        $blockResponse->assertSessionHasErrors();
        $this->assertEquals(UserStatus::ACTIVE, $this->superAdmin->fresh()->status);

        // Attempting to delete final super admin
        $deleteResponse = $this->actingAs($this->superAdmin)->delete(route('admin.users.destroy', $this->superAdmin));
        $deleteResponse->assertSessionHasErrors();
        $this->assertNull($this->superAdmin->fresh()->deleted_at);
    }

    public function test_ordinary_admins_and_collaborators_cannot_manage_super_admins(): void
    {
        // Ordinary admin attempts to access user management show or block
        $blockResponse = $this->actingAs($this->admin)->post(route('admin.users.block', $this->superAdmin), [
            'reason' => 'Unauthorized block attempt',
        ]);
        $blockResponse->assertStatus(403);

        // Collaborators forbidden from admin user management routes
        $collabResponse = $this->actingAs($this->collaborator)->get(route('admin.users.index'));
        $collabResponse->assertStatus(403);
    }

    public function test_administrators_cannot_elevate_own_role(): void
    {
        // Ordinary admin gets 403 trying to access user management update
        $adminResponse = $this->actingAs($this->admin)->put(route('admin.users.update', $this->admin), [
            'role' => 'super_admin',
            'status' => 'active',
        ]);
        $adminResponse->assertStatus(403);
        $this->assertEquals(UserRole::ADMIN, $this->admin->fresh()->role);

        // Super Admin cannot change their own role away from Super Admin
        $superAdminSelfResponse = $this->actingAs($this->superAdmin)->put(route('admin.users.update', $this->superAdmin), [
            'role' => 'admin',
            'status' => 'active',
        ]);
        $superAdminSelfResponse->assertSessionHasErrors('role');
        $this->assertEquals(UserRole::SUPER_ADMIN, $this->superAdmin->fresh()->role);
    }

    public function test_blocked_user_in_active_session_is_immediately_logged_out(): void
    {
        // Simulate authenticated collaborator making request
        $response = $this->actingAs($this->collaborator)->get(route('collaborator.dashboard'));
        $response->assertStatus(200);

        // Super Admin blocks the user
        $this->collaborator->update([
            'status' => UserStatus::BLOCKED,
            'blocked_at' => now(),
            'blocked_reason' => 'Immediate termination test',
        ]);

        // Next request by collaborator should be blocked and redirected to login
        $blockedReqResponse = $this->actingAs($this->collaborator)->get(route('collaborator.dashboard'));
        $blockedReqResponse->assertRedirect(route('login'));
        $this->assertFalse($this->isAuthenticated());
    }

    public function test_sensitive_tokens_and_passwords_are_redacted_from_activity_logs(): void
    {
        $app = Application::create([
            'type' => 'collaborator',
            'name' => 'Security Audit Test',
            'email' => 'audit@example.com',
            'message' => 'Security audit statement',
            'status' => 'approved',
            'reviewed_by' => $this->admin->id,
            'reviewed_at' => now(),
        ]);

        $service = app(InvitationService::class);
        $res = $service->createAndSendInvitation($app, $this->admin);

        // Verify plain token is not logged anywhere in activity_logs
        $logs = ActivityLog::where('description', 'like', '%audit@example.com%')->get();
        foreach ($logs as $l) {
            $this->assertStringNotContainsString($res['plain_token'], json_encode($l->metadata ?? []));
            $this->assertStringNotContainsString($res['plain_token'], $l->description);
        }
    }
}
