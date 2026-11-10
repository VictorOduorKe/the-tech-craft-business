<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_renders_successfully(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertSee('Sign In to TheTechCraft')
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false);
    }

    public function test_administrator_can_authenticate_and_redirects_to_admin_dashboard(): void
    {
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@thetechcraft.co.ke',
            'password' => Hash::make('SecretPassword123!'),
            'role' => UserRole::ADMIN,
            'status' => UserStatus::ACTIVE,
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@thetechcraft.co.ke',
            'password' => 'SecretPassword123!',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect('/admin/dashboard');
    }

    public function test_collaborator_can_authenticate_and_redirects_to_collaborator_dashboard(): void
    {
        $collaborator = User::create([
            'name' => 'Dev User',
            'email' => 'dev@thetechcraft.co.ke',
            'password' => Hash::make('SecretPassword123!'),
            'role' => UserRole::COLLABORATOR,
            'status' => UserStatus::ACTIVE,
        ]);

        $response = $this->post('/login', [
            'email' => 'dev@thetechcraft.co.ke',
            'password' => 'SecretPassword123!',
        ]);

        $this->assertAuthenticatedAs($collaborator);
        $response->assertRedirect('/collaborator/dashboard');
    }

    public function test_partner_can_authenticate_and_redirects_to_partner_dashboard(): void
    {
        $partner = User::create([
            'name' => 'Partner Org',
            'email' => 'partner@thetechcraft.co.ke',
            'password' => Hash::make('SecretPassword123!'),
            'role' => UserRole::PARTNER,
            'status' => UserStatus::ACTIVE,
        ]);

        $response = $this->post('/login', [
            'email' => 'partner@thetechcraft.co.ke',
            'password' => 'SecretPassword123!',
        ]);

        $this->assertAuthenticatedAs($partner);
        $response->assertRedirect('/partner/dashboard');
    }

    public function test_authentication_fails_with_invalid_password(): void
    {
        User::create([
            'name' => 'Regular User',
            'email' => 'user@thetechcraft.co.ke',
            'password' => Hash::make('CorrectPassword123!'),
            'role' => UserRole::COLLABORATOR,
            'status' => UserStatus::ACTIVE,
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'user@thetechcraft.co.ke',
            'password' => 'WrongPassword',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
    }

    public function test_suspended_user_cannot_authenticate(): void
    {
        User::create([
            'name' => 'Suspended User',
            'email' => 'suspended@thetechcraft.co.ke',
            'password' => Hash::make('CorrectPassword123!'),
            'role' => UserRole::COLLABORATOR,
            'status' => UserStatus::SUSPENDED,
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'suspended@thetechcraft.co.ke',
            'password' => 'CorrectPassword123!',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
    }

    public function test_authenticated_user_can_logout_and_session_is_invalidated(): void
    {
        $user = User::create([
            'name' => 'Active User',
            'email' => 'active@thetechcraft.co.ke',
            'password' => Hash::make('SecretPassword123!'),
            'role' => UserRole::COLLABORATOR,
            'status' => UserStatus::ACTIVE,
        ]);

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_failed_login_with_stale_session_does_not_trigger_foreign_key_violation(): void
    {
        $guardName = auth()->guard()->getName();

        // Simulate stale or non-existent user ID in session
        $response = $this->withSession([$guardName => 999999])
            ->from('/login')
            ->post('/login', [
                'email' => 'nonexistent@thetechcraft.co.ke',
                'password' => 'WrongPassword123!',
            ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
    }
}
