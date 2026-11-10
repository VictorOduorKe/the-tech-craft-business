<?php

namespace Tests\Security;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthorizationAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_accessing_admin_dashboard(): void
    {
        $response = $this->get('/admin/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_collaborator_is_denied_access_to_admin_portal_with_403_status(): void
    {
        $collaborator = User::create([
            'name' => 'Collaborator User',
            'email' => 'collab@thetechcraft.co.ke',
            'password' => Hash::make('Secret123!'),
            'role' => UserRole::COLLABORATOR,
            'status' => UserStatus::ACTIVE,
        ]);

        $response = $this->actingAs($collaborator)->get('/admin/dashboard');

        $response->assertForbidden();
    }

    public function test_standard_admin_is_denied_access_to_super_admin_diagnostic_routes(): void
    {
        $admin = User::create([
            'name' => 'Standard Admin',
            'email' => 'admin@thetechcraft.co.ke',
            'password' => Hash::make('Secret123!'),
            'role' => UserRole::ADMIN,
            'status' => UserStatus::ACTIVE,
        ]);

        $response = $this->actingAs($admin)->get('/admin/diagnostics/errors');

        $response->assertForbidden();
    }

    public function test_super_admin_has_full_access_to_diagnostics_and_admin_portal(): void
    {
        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'super@thetechcraft.co.ke',
            'password' => Hash::make('Secret123!'),
            'role' => UserRole::SUPER_ADMIN,
            'status' => UserStatus::ACTIVE,
        ]);

        $response = $this->actingAs($superAdmin)->get('/admin/dashboard');
        $response->assertOk();

        $diagResponse = $this->actingAs($superAdmin)->get('/admin/diagnostics/errors');
        $diagResponse->assertOk();
    }

    public function test_security_headers_are_present_on_all_responses(): void
    {
        $response = $this->get('/');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $this->assertNotEmpty($response->headers->get('Content-Security-Policy'));
    }

    public function test_invitation_flow_with_valid_and_invalid_tokens(): void
    {
        $pendingUser = User::create([
            'name' => 'Invited Collaborator',
            'email' => 'invited@thetechcraft.co.ke',
            'password' => Hash::make('Temporary123!'),
            'role' => UserRole::COLLABORATOR,
            'status' => UserStatus::PENDING_INVITATION,
            'invitation_token' => 'valid-secure-token-12345',
            'invitation_expires_at' => now()->addDays(7),
        ]);

        // Valid token
        $response = $this->get('/invitation/valid-secure-token-12345');
        $response->assertOk()->assertSee('Welcome, Invited Collaborator');

        // Invalid token
        $invalidResponse = $this->get('/invitation/non-existent-token');
        $invalidResponse->assertRedirect('/login');

        // Expired token
        $pendingUser->update(['invitation_expires_at' => now()->subDay()]);
        $expiredResponse = $this->get('/invitation/valid-secure-token-12345');
        $expiredResponse->assertRedirect('/login');
    }

    public function test_csrf_token_is_rendered_in_forms(): void
    {
        $response = $this->get('/login');
        $response->assertSee('name="_token"', false);
    }

    public function test_sql_injection_attempt_is_safely_handled(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => "' OR '1'='1' --",
            'password' => "' OR '1'='1' --",
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
    }
}
