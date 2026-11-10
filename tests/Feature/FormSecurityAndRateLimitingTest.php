<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Mail\SecurityAlertMail;
use App\Models\CollaborationSetting;
use App\Models\SecurityAlertNotification;
use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class FormSecurityAndRateLimitingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $targetUser;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('test');

        $this->admin = User::factory()->create([
            'email' => 'admin@thetechcraft.co.ke',
            'role' => UserRole::SUPER_ADMIN,
            'status' => UserStatus::ACTIVE,
            'password' => bcrypt('AdminSecret2026!'),
        ]);

        $this->targetUser = User::factory()->create([
            'email' => 'victim@thetechcraft.co.ke',
            'role' => UserRole::COLLABORATOR,
            'status' => UserStatus::ACTIVE,
            'password' => bcrypt('VictimSecret2026!'),
        ]);
    }

    public function test_first_four_incorrect_login_attempts_record_events_without_locking_out(): void
    {
        Mail::fake();

        $email = 'victim@thetechcraft.co.ke';

        for ($i = 1; $i <= 4; $i++) {
            $response = $this->post('/login', [
                'email' => $email,
                'password' => 'WrongPassword!',
            ]);

            $response->assertSessionHasErrors(['email']);
            $this->assertGuest();
        }

        // 4 failed attempts recorded as low severity events
        $this->assertEquals(4, SecurityEvent::where('event_type', 'login_failed')->count());

        // Lockout must not yet be triggered
        $this->assertEquals(0, SecurityEvent::where('event_type', 'login_threshold_exceeded')->count());
        Mail::assertNothingSent();
    }

    public function test_fifth_incorrect_login_attempt_triggers_15_minute_lockout_and_admin_alert(): void
    {
        Mail::fake();

        $email = 'victim@thetechcraft.co.ke';

        // 5 consecutive wrong password submissions
        for ($i = 1; $i <= 5; $i++) {
            $this->post('/login', [
                'email' => $email,
                'password' => 'WrongPassword!',
            ]);
        }

        // 5th attempt triggers login_threshold_exceeded
        $thresholdEvent = SecurityEvent::where('event_type', 'login_threshold_exceeded')->first();
        $this->assertNotNull($thresholdEvent);
        $this->assertEquals('high', $thresholdEvent->severity);
        $this->assertStringContainsString('vi***', $thresholdEvent->account_identifier);

        // Administrator alert email was dispatched
        Mail::assertSent(SecurityAlertMail::class, function ($mail) {
            return $mail->hasTo('admin@thetechcraft.co.ke');
        });

        // Verify alert notification recorded in MySQL
        $this->assertDatabaseHas('security_alert_notifications', [
            'security_event_id' => $thresholdEvent->id,
            'recipient_email' => 'admin@thetechcraft.co.ke',
            'delivery_status' => 'sent',
        ]);

        // 6th attempt is blocked by lockout
        $sixthAttempt = $this->post('/login', [
            'email' => $email,
            'password' => 'VictimSecret2026!',
        ]);

        $sixthAttempt->assertSessionHasErrors(['email']);
        $errors = session('errors')->get('email');
        $this->assertStringContainsString('Too many login attempts', $errors[0]);
        $this->assertGuest();
    }

    public function test_successful_authentication_clears_failed_attempt_counter(): void
    {
        $email = 'victim@thetechcraft.co.ke';

        // 3 failed attempts
        for ($i = 1; $i <= 3; $i++) {
            $this->post('/login', [
                'email' => $email,
                'password' => 'WrongPassword!',
            ]);
        }

        // Valid login
        $success = $this->post('/login', [
            'email' => $email,
            'password' => 'VictimSecret2026!',
        ]);

        $success->assertRedirect('/collaborator/dashboard');
        $this->assertAuthenticatedAs($this->targetUser);

        // Counter is reset
        $throttleKey = 'victim@thetechcraft.co.ke|127.0.0.1';
        $this->assertEquals(0, RateLimiter::attempts($throttleKey));
    }

    public function test_security_events_never_store_passwords_or_tokens(): void
    {
        $sensitivePassword = 'SuperSecretPlainPassword999!';

        $this->post('/login', [
            'email' => 'victim@thetechcraft.co.ke',
            'password' => $sensitivePassword,
        ]);

        $events = SecurityEvent::all();
        foreach ($events as $event) {
            $this->assertStringNotContainsString($sensitivePassword, $event->account_identifier ?? '');
            $this->assertStringNotContainsString($sensitivePassword, json_encode($event->metadata));
            $this->assertStringNotContainsString($sensitivePassword, $event->user_agent ?? '');
        }
    }

    public function test_public_responses_do_not_disclose_account_existence(): void
    {
        // Non-existent user
        $nonExistent = $this->post('/login', [
            'email' => 'doesnotexist@thetechcraft.co.ke',
            'password' => 'SomePassword!',
        ]);

        // Existing user
        $existing = $this->post('/login', [
            'email' => 'victim@thetechcraft.co.ke',
            'password' => 'SomePassword!',
        ]);

        $nonExistentErrors = session('errors')->get('email');
        $existingErrors = session('errors')->get('email');

        $this->assertEquals($nonExistentErrors[0], $existingErrors[0]);
        $this->assertEquals('The provided credentials do not match our records.', $nonExistentErrors[0]);
    }

    public function test_alert_failures_do_not_prevent_security_event_recording(): void
    {
        // Cause Mail to throw an exception
        Mail::shouldReceive('to->send')->andThrow(new \RuntimeException('SMTP Connection Timeout'));

        for ($i = 1; $i <= 5; $i++) {
            $this->post('/login', [
                'email' => 'victim@thetechcraft.co.ke',
                'password' => 'WrongPassword!',
            ]);
        }

        // Security event must still be recorded in MySQL
        $this->assertDatabaseHas('security_events', [
            'event_type' => 'login_threshold_exceeded',
        ]);

        // Notification logged with status 'failed'
        $this->assertDatabaseHas('security_alert_notifications', [
            'delivery_status' => 'failed',
        ]);
    }

    public function test_administrator_can_review_security_events_in_dashboard(): void
    {
        $this->actingAs($this->admin);

        $event = SecurityEvent::create([
            'event_type' => 'login_threshold_exceeded',
            'severity' => 'high',
            'account_identifier' => 'vi***@thetechcraft.co.ke',
            'ip_address' => '192.168.1.100',
            'is_reviewed' => false,
        ]);

        // Security dashboard lists the event
        $index = $this->get('/admin/security');
        $index->assertOk();
        $index->assertSee('login_threshold_exceeded');
        $index->assertSee('192.168.1.100');

        // Event detail view
        $show = $this->get("/admin/security/{$event->id}");
        $show->assertOk();
        $show->assertSee('Unreviewed Incident');

        // Review the event
        $review = $this->post("/admin/security/{$event->id}/review", [
            'admin_notes' => 'IP originated from known proxy. Alert checked.',
        ]);

        $review->assertRedirect("/admin/security/{$event->id}");
        $event->refresh();
        $this->assertTrue($event->is_reviewed);
        $this->assertEquals($this->admin->id, $event->reviewed_by);
        $this->assertEquals('IP originated from known proxy. Alert checked.', $event->admin_notes);
    }

    public function test_admin_alerts_are_deduplicated_within_15_minute_window(): void
    {
        Mail::fake();

        $email = 'victim@thetechcraft.co.ke';

        // Trigger first 5 failed attempts -> triggers alert
        for ($i = 1; $i <= 5; $i++) {
            $this->post('/login', [
                'email' => $email,
                'password' => 'WrongPassword!',
            ]);
        }

        Mail::assertSent(SecurityAlertMail::class, 1);

        // Immediate subsequent lockout hits within 15 minutes should not dispatch another email
        RateLimiter::clear('victim@thetechcraft.co.ke|127.0.0.1'); // clear limiter to simulate another burst from same IP
        for ($i = 1; $i <= 5; $i++) {
            $this->post('/login', [
                'email' => $email,
                'password' => 'WrongPassword!',
            ]);
        }

        // Still only 1 email sent because of 15m deduplication window
        Mail::assertSent(SecurityAlertMail::class, 1);
    }

    public function test_form_rate_limiting_on_inquiries_and_network_applications(): void
    {
        // 1. Inquiries endpoint rate limit: 5 per 15 minutes
        for ($i = 1; $i <= 5; $i++) {
            $this->post('/inquiries', [
                'name' => "Inquirer {$i}",
                'email' => "inq{$i}@example.com",
                'subject' => 'Service Inquiry',
                'message' => 'Testing rate limits on inquiries pipeline.',
            ]);
        }

        // 6th inquiry submission receives HTTP 429
        $sixthInquiry = $this->post('/inquiries', [
            'name' => 'Inquirer 6',
            'email' => 'inq6@example.com',
            'subject' => 'Exceeded Inquiry',
            'message' => 'Should be rate limited.',
        ]);
        $sixthInquiry->assertStatus(429);

        // 2. Partner applications rate limit: 3 per 60 minutes
        for ($i = 1; $i <= 3; $i++) {
            $this->post('/network/apply/partner', [
                'name' => "Partner {$i}",
                'email' => "partner{$i}@example.com",
                'organization_name' => "Org {$i}",
                'message' => 'Testing rate limits on partner pipeline.',
            ]);
        }

        // 4th partner application receives HTTP 429
        $fourthPartner = $this->post('/network/apply/partner', [
            'name' => 'Partner 4',
            'email' => 'partner4@example.com',
            'organization_name' => 'Org 4',
            'message' => 'Should be rate limited.',
        ]);
        $fourthPartner->assertStatus(429);
    }
}
