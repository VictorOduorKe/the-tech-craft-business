<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseConfigurationTest extends TestCase
{
    use DatabaseTransactions;

    private User $superAdmin;
    private User $collaborator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->create([
            'role' => UserRole::SUPER_ADMIN,
            'status' => UserStatus::ACTIVE,
        ]);

        $this->collaborator = User::factory()->create([
            'role' => UserRole::COLLABORATOR,
            'status' => UserStatus::ACTIVE,
        ]);
    }

    /**
     * 1. Runtime database driver is strictly MySQL/MariaDB.
     */
    public function test_runtime_database_driver_is_mysql(): void
    {
        $driver = DB::connection()->getDriverName();
        $this->assertContains($driver, ['mysql', 'mariadb'], "Runtime driver must be mysql or mariadb, got: {$driver}");

        $defaultConn = config('database.default');
        $this->assertContains($defaultConn, ['mysql', 'mariadb', 'mysql_testing']);
    }

    /**
     * 2. Active connection database name matches configured database.
     */
    public function test_active_connection_database_name_matches_configured_database(): void
    {
        $activeDatabase = DB::connection()->getDatabaseName();
        $configuredDatabase = config('database.connections.' . config('database.default') . '.database');

        $this->assertNotEmpty($activeDatabase);
        $this->assertEquals($configuredDatabase, $activeDatabase);
        $this->assertNotEquals('database.sqlite', $activeDatabase);
        $this->assertNotEquals(':memory:', $activeDatabase);
    }

    /**
     * 3. Database queries execute successfully against the configured database.
     */
    public function test_database_queries_execute_successfully_against_configured_database(): void
    {
        $ping = DB::select('SELECT 1 as ping');
        $this->assertNotEmpty($ping);
        $this->assertEquals(1, $ping[0]->ping);

        $usersCount = DB::table('users')->count();
        $this->assertGreaterThanOrEqual(2, $usersCount);
    }

    /**
     * 4. Database migrations target the expected database and tables exist.
     */
    public function test_database_migrations_target_the_expected_database(): void
    {
        $this->assertTrue(Schema::hasTable('migrations'));
        $this->assertTrue(Schema::hasTable('users'));
        $this->assertTrue(Schema::hasTable('services'));
        $this->assertTrue(Schema::hasTable('projects'));
        $this->assertTrue(Schema::hasTable('inquiries'));
        $this->assertTrue(Schema::hasTable('applications'));
        $this->assertTrue(Schema::hasTable('site_settings'));
        $this->assertTrue(Schema::hasTable('error_reports'));

        $migrationCount = DB::table('migrations')->count();
        $this->assertGreaterThanOrEqual(15, $migrationCount);
    }

    /**
     * 5. Missing MySQL configuration triggers controlled failure.
     */
    public function test_missing_mysql_configuration_triggers_controlled_failure(): void
    {
        $defaultConn = config('database.default');
        $originalDb = config("database.connections.{$defaultConn}.database");
        config(["database.connections.{$defaultConn}.database" => '']);

        $provider = new AppServiceProvider($this->app);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Database configuration incomplete: DB_DATABASE and DB_USERNAME must be defined in secrets/business.env.');

        try {
            $provider->boot();
        } finally {
            config(["database.connections.{$defaultConn}.database" => $originalDb]);
        }
    }

    /**
     * 6. Prohibited database driver triggers controlled failure and does not fall back to SQLite.
     */
    public function test_prohibited_driver_triggers_controlled_failure_and_does_not_fallback_to_sqlite(): void
    {
        $originalDefault = config('database.default');
        config(['database.default' => 'sqlite']);

        $provider = new AppServiceProvider($this->app);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Database configuration failure: The application must use MySQL.');

        try {
            $provider->boot();
        } finally {
            config(['database.default' => $originalDefault]);
        }
    }

    /**
     * 7. Unauthorized environment files trigger fatal bootstrap failure.
     */
    public function test_unauthorized_env_file_triggers_fatal_bootstrap_failure(): void
    {
        $fakeEnvPath = base_path('.env');
        
        // Ensure no leftover file exists
        if (file_exists($fakeEnvPath)) {
            unlink($fakeEnvPath);
        }

        file_put_contents($fakeEnvPath, 'APP_ENV=malicious');

        try {
            $output = [];
            $exitCode = 0;
            exec('php artisan --version 2>&1', $output, $exitCode);
            
            $joinedOutput = implode(' ', $output);
            $this->assertNotEquals(0, $exitCode, 'Artisan must fail when unauthorized .env is present');
            $this->assertStringContainsString('Unauthorized environment file detected', $joinedOutput);
        } finally {
            if (file_exists($fakeEnvPath)) {
                unlink($fakeEnvPath);
            }
        }
    }

    /**
     * 8. CLI diagnostic command succeeds and verifies MySQL.
     */
    public function test_cli_diagnostic_command_succeeds_and_verifies_mysql(): void
    {
        $this->artisan('db:diagnostic')
            ->expectsOutputToContain('Active Driver: mysql (COMPLIANT)')
            ->expectsOutputToContain('Database Ping (SELECT 1): SUCCESS')
            ->expectsOutputToContain('Credentials redacted')
            ->expectsOutputToContain('HEALTHY')
            ->assertExitCode(Command::SUCCESS);
    }

    /**
     * 9. Super admin can access protected database diagnostic panel.
     */
    public function test_super_admin_can_access_database_diagnostic_panel(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.diagnostics.database'));

        $response->assertOk();
        $response->assertSee('Database Health & Environment Diagnostics');
        $response->assertSee('secrets/business.env');
        $response->assertSee('COMPLIANT');
        $response->assertSee('PROTECTED');
    }

    /**
     * 10. Non-super admin cannot access protected database diagnostic panel.
     */
    public function test_non_super_admin_cannot_access_database_diagnostic_panel(): void
    {
        // Guest is redirected to login
        $guestResponse = $this->get(route('admin.diagnostics.database'));
        $guestResponse->assertRedirect(route('login'));

        // Collaborator is forbidden
        $collaboratorResponse = $this->actingAs($this->collaborator)
            ->get(route('admin.diagnostics.database'));
        $collaboratorResponse->assertForbidden();
    }

    /**
     * 11. Configuration caching preserves MySQL driver and settings.
     */
    public function test_configuration_caching_preserves_mysql_driver_and_settings(): void
    {
        $cachedConfigPath = base_path('bootstrap/cache/config.php');
        if (file_exists($cachedConfigPath)) {
            unlink($cachedConfigPath);
        }

        try {
            $output = [];
            $exitCode = 0;
            exec('php artisan config:cache 2>&1', $output, $exitCode);
            $this->assertEquals(0, $exitCode, 'config:cache must succeed');

            $this->assertFileExists($cachedConfigPath);

            $cachedConfig = require $cachedConfigPath;
            $this->assertContains($cachedConfig['database']['default'], ['mysql', 'mysql_testing']);
            $this->assertEquals('mysql', $cachedConfig['database']['connections']['mysql']['driver']);
            $this->assertContains($cachedConfig['database']['connections']['mysql']['database'], ['business_db', 'business_db_test', 'thetechcraft', 'thetechcraft_test']);
        } finally {
            $clearOutput = [];
            $clearExit = 0;
            exec('php artisan config:clear 2>&1', $clearOutput, $clearExit);
            if (file_exists($cachedConfigPath)) {
                unlink($cachedConfigPath);
            }
        }
    }

    /**
     * 12. Database failure renders generic 500 without exposing credentials or SQL.
     */
    public function test_database_failure_renders_generic_500_without_exposing_credentials_or_sql(): void
    {
        Route::get('/test-db-failure-simulation', function () {
            throw new \Illuminate\Database\QueryException(
                'mysql',
                'SELECT * FROM secret_table WHERE password = "super_secret_credentials"',
                [],
                new \PDOException('SQLSTATE[HY000] [2002] Connection refused to 192.168.1.99:3306')
            );
        });

        $response = $this->get('/test-db-failure-simulation');

        $response->assertStatus(500);
        $response->assertSee('Temporary Service Disruption');
        $response->assertSee('We are currently experiencing a temporary database connection interruption');
        $response->assertDontSee('192.168.1.99');
        $response->assertDontSee('3306');
        $response->assertDontSee('super_secret_credentials');
        $response->assertDontSee('secret_table');
        $response->assertDontSee('SQLSTATE[HY000]');
    }

    /**
     * 13. Test suite strictly executes against dedicated MySQL test database.
     */
    public function test_test_suite_executes_against_dedicated_test_database(): void
    {
        $activeDatabase = DB::connection()->getDatabaseName();
        $expectedTestDb = env('DB_DATABASE_TEST', 'business_db_test');

        $this->assertEquals($expectedTestDb, $activeDatabase, "Automated tests must run against dedicated test database [{$expectedTestDb}], got [{$activeDatabase}]");
        $this->assertNotEquals(env('DB_DATABASE', 'business_db'), $activeDatabase, "Automated tests must never target the production database.");
    }

    /**
     * 14. Database safety guard rejects destructive operations if active database equals production database.
     */
    public function test_database_safety_guard_prevents_destructive_operations_on_production(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('CRITICAL DATABASE SAFETY VIOLATION: Test suite attempted to run against production database');

        // Simulate misconfiguration where test database is configured to production DB name
        \App\Services\DatabaseSafetyGuard::enforceTestingSafety(env('DB_DATABASE', 'business_db'));
    }
}
