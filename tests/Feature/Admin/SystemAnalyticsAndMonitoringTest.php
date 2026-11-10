<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\ActivityLog;
use App\Models\ErrorReport;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\TestCase;

class SystemAnalyticsAndMonitoringTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private User $collaborator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => UserRole::SUPER_ADMIN,
            'status' => UserStatus::ACTIVE,
            'password' => bcrypt('AdminPass123!'),
        ]);

        $this->collaborator = User::factory()->create([
            'role' => UserRole::COLLABORATOR,
            'status' => UserStatus::ACTIVE,
            'password' => bcrypt('CollabPass123!'),
        ]);
    }

    public function test_guests_are_redirected_to_login_from_all_monitoring_routes(): void
    {
        $routes = [
            route('admin.monitoring.analytics'),
            route('admin.monitoring.analytics.data'),
            route('admin.monitoring.user-activities'),
            route('admin.monitoring.operations'),
            route('admin.monitoring.authentication'),
            route('admin.monitoring.errors'),
            route('admin.monitoring.health'),
        ];

        foreach ($routes as $url) {
            $response = $this->get($url);
            $response->assertRedirect(route('login'));
        }
    }

    public function test_collaborators_cannot_access_monitoring_routes(): void
    {
        $routes = [
            route('admin.monitoring.analytics'),
            route('admin.monitoring.user-activities'),
            route('admin.monitoring.operations'),
            route('admin.monitoring.authentication'),
            route('admin.monitoring.errors'),
            route('admin.monitoring.health'),
        ];

        foreach ($routes as $url) {
            $response = $this->actingAs($this->collaborator)->get($url);
            $response->assertStatus(403);
        }
    }

    public function test_admin_can_view_analytics_dashboard_with_all_metrics(): void
    {
        ActivityLog::record([
            'user_id' => $this->admin->id,
            'event_type' => ActivityLog::EVENT_CREATE,
            'module' => ActivityLog::MODULE_PROJECTS,
            'description' => 'Test project creation activity',
            'status' => 'success',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.monitoring.analytics'));

        $response->assertStatus(200);
        $response->assertSee('System Analytics & Monitoring Dashboard', false);
        $response->assertSee('Recorded Activities');
        $response->assertSee('Successful Ops');
        $response->assertSee('Failed Operations');
        $response->assertSee('chart-total-activities');
        $response->assertSee('chart-ops-by-module');
        $response->assertSee('chart-pie-crud');
    }

    public function test_admin_can_fetch_analytics_json_data(): void
    {
        $response = $this->actingAs($this->admin)->getJson(route('admin.monitoring.analytics.data', ['period' => '7_days']));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'data' => [
                'summary_cards' => [
                    'total_users' => ['current', 'label'],
                    'active_users' => ['current', 'previous', 'change', 'label'],
                    'total_activities' => ['current', 'previous', 'change', 'label'],
                    'successful_operations',
                    'failed_operations',
                ],
                'line_charts' => [
                    'labels',
                    'total_activities',
                    'operations_trend',
                    'login_trend',
                    'user_registrations',
                    'content_operations',
                    'submissions',
                ],
                'bar_charts' => [
                    'modules',
                    'top_admins',
                    'project_operations',
                    'content_breakdown',
                ],
                'pie_charts' => [
                    'crud',
                    'auth',
                    'submissions',
                    'modules',
                    'outcomes',
                ],
                'recent_activities',
                'health_preview',
            ],
        ]);
    }

    public function test_admin_can_search_and_filter_user_activities(): void
    {
        $uniqueDescription = 'Unique Activity ' . Str::random(8);

        $activity = ActivityLog::record([
            'user_id' => $this->admin->id,
            'event_type' => ActivityLog::EVENT_UPDATE,
            'module' => ActivityLog::MODULE_SETTINGS,
            'description' => $uniqueDescription,
            'status' => 'success',
            'metadata' => ['key' => 'branding_color', 'value' => '#141a70'],
        ]);

        // Filter by keyword
        $response = $this->actingAs($this->admin)->get(route('admin.monitoring.user-activities', ['search' => $uniqueDescription]));
        $response->assertStatus(200);
        $response->assertSee($uniqueDescription);

        // Filter by module
        $responseModule = $this->actingAs($this->admin)->get(route('admin.monitoring.user-activities', ['module' => ActivityLog::MODULE_SETTINGS]));
        $responseModule->assertStatus(200);
        $responseModule->assertSee($uniqueDescription);

        // Fetch detail modal JSON
        $detailResponse = $this->actingAs($this->admin)->getJson(route('admin.monitoring.activity.detail', $activity));
        $detailResponse->assertStatus(200);
        $detailResponse->assertJsonFragment([
            'id' => $activity->id,
            'module' => ActivityLog::MODULE_SETTINGS,
            'description' => $uniqueDescription,
            'status' => 'success',
        ]);
    }

    public function test_activity_metadata_sanitization_redacts_sensitive_keys(): void
    {
        $rawPayload = [
            'username' => 'testuser',
            'password' => 'SuperSecret123!',
            'nested' => [
                'token' => 'bearer-token-12345',
                'api_key' => 'secret-api-key',
                'safe_field' => 'visible-value',
            ],
        ];

        $sanitized = ActivityLog::sanitizeMetadata($rawPayload);

        $this->assertEquals('testuser', $sanitized['username']);
        $this->assertEquals('[REDACTED]', $sanitized['password']);
        $this->assertEquals('[REDACTED]', $sanitized['nested']['token']);
        $this->assertEquals('[REDACTED]', $sanitized['nested']['api_key']);
        $this->assertEquals('visible-value', $sanitized['nested']['safe_field']);
    }

    public function test_admin_can_view_operations_monitoring_and_failure_classification(): void
    {
        ActivityLog::record([
            'user_id' => $this->admin->id,
            'event_type' => ActivityLog::EVENT_LOGIN_FAILED,
            'module' => ActivityLog::MODULE_AUTH,
            'description' => 'Failed login simulation',
            'status' => 'failed',
        ]);

        ActivityLog::record([
            'user_id' => null,
            'event_type' => ActivityLog::EVENT_SYSTEM_ERROR,
            'module' => ActivityLog::MODULE_SYSTEM,
            'description' => 'Fatal exception simulation',
            'status' => 'failed',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.monitoring.operations'));

        $response->assertStatus(200);
        $response->assertSee('System Operations & Execution Monitoring', false);
        $response->assertSee('Failure Classification Breakdown');
        $response->assertSee('Authentication Blocks');
        $response->assertSee('Application Exceptions');
    }

    public function test_admin_can_view_authentication_monitoring_and_failed_logins(): void
    {
        ActivityLog::record([
            'user_id' => null,
            'event_type' => ActivityLog::EVENT_LOGIN_FAILED,
            'module' => ActivityLog::MODULE_AUTH,
            'description' => 'Failed admin login attempt: attacker@example.com',
            'status' => 'failed',
            'metadata' => ['attempted_email' => 'attacker@example.com'],
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.monitoring.authentication'));

        $response->assertStatus(200);
        $response->assertSee('Authentication & Access Telemetry Monitoring', false);
        $response->assertSee('Failed Authentication Investigation Stream');
        $response->assertSee('attacker@example.com');
    }

    public function test_admin_can_resolve_and_purge_error_reports(): void
    {
        $error = ErrorReport::create([
            'error_uuid' => (string) Str::uuid(),
            'source' => 'backend',
            'severity' => 'error',
            'category' => 'TestSimulationException',
            'message' => 'Simulated error for automated testing',
            'stack_trace' => '#0 /test/path.php(10): sample_function()',
            'route_or_url' => '/admin/test',
            'http_status' => 500,
            'user_id' => $this->admin->id,
            'occurrence_count' => 3,
            'first_seen_at' => now()->subHour(),
            'last_seen_at' => now(),
            'status' => 'new',
        ]);

        $responseView = $this->actingAs($this->admin)->get(route('admin.monitoring.errors'));
        $responseView->assertStatus(200);
        $responseView->assertSee('TestSimulationException');

        // Resolve error
        $resolveResponse = $this->actingAs($this->admin)->post(route('admin.monitoring.errors.resolve', $error));
        $resolveResponse->assertRedirect();
        $this->assertEquals('resolved', $error->fresh()->status);

        // Clear resolved errors
        $clearResponse = $this->actingAs($this->admin)->post(route('admin.monitoring.errors.clear-resolved'));
        $clearResponse->assertRedirect();
        $this->assertNull(ErrorReport::find($error->id));
    }

    public function test_system_health_diagnostics_reports_subsystem_telemetry(): void
    {
        Cache::put('scheduler_last_heartbeat', now()->toIso8601String());

        $response = $this->actingAs($this->admin)->get(route('admin.monitoring.health'));

        $response->assertStatus(200);
        $response->assertSee('System Health & Infrastructure Diagnostics', false);
        $response->assertSee('Primary Database');
        $response->assertSee('Background Queue');
        $response->assertSee('Storage & Disks', false);
        $response->assertSee('Cache Subsystem');
        $response->assertSee('Task Scheduler');
        $response->assertSee('Mail Delivery');

        // Test refresh endpoint
        $refreshResponse = $this->actingAs($this->admin)->post(route('admin.monitoring.health.refresh'));
        $refreshResponse->assertRedirect();
        $refreshResponse->assertSessionHas('status', 'System diagnostic telemetry refreshed.');
    }

    public function test_artisan_heartbeat_and_prune_commands_execute(): void
    {
        $exitCodeHeartbeat = Artisan::call('monitoring:heartbeat');
        $this->assertEquals(0, $exitCodeHeartbeat);
        $this->assertNotNull(Cache::get('scheduler_last_heartbeat'));

        $exitCodePrune = Artisan::call('monitoring:prune-logs', ['--days' => 90]);
        $this->assertEquals(0, $exitCodePrune);
    }
}
