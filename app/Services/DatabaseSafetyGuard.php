<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DatabaseSafetyGuard
{
    /**
     * Enforce strict testing safety rules before running test suites or migrations.
     *
     * Rules:
     * 1. Active driver is MySQL/MariaDB.
     * 2. DB_DATABASE_TEST is defined in secrets/business.env.
     * 3. Active database exactly matches DB_DATABASE_TEST.
     * 4. Active database is NOT the production database (DB_DATABASE).
     * 5. Connection ping succeeds.
     *
     * @throws \RuntimeException
     */
    public static function enforceTestingSafety(?string $overrideActiveDb = null): void
    {
        $defaultConn = config('database.default');
        $connConfig = config("database.connections.{$defaultConn}", []);
        $driver = $connConfig['driver'] ?? null;

        if ($driver !== 'mysql' && $driver !== 'mariadb') {
            Log::critical("Test safety guard triggered: Invalid database driver [{$driver}]. Automated testing must use MySQL.");
            throw new \RuntimeException("Test safety failure: Automated testing must use MySQL driver. Detected: [{$driver}]");
        }

        $testDbName = env('DB_DATABASE_TEST');
        if (empty($testDbName)) {
            Log::critical('Test safety guard triggered: DB_DATABASE_TEST is not configured in secrets/business.env.');
            throw new \RuntimeException('Test safety failure: DB_DATABASE_TEST must be defined in secrets/business.env for automated testing.');
        }

        $activeDbName = $overrideActiveDb ?? ($connConfig['database'] ?? null);
        $prodDbName = env('DB_DATABASE');

        if (!empty($prodDbName) && $activeDbName === $prodDbName) {
            Log::critical("Test safety guard triggered: Active test database is the production database [{$prodDbName}]. Destructive operations aborted.");
            throw new \RuntimeException("CRITICAL DATABASE SAFETY VIOLATION: Test suite attempted to run against production database [{$prodDbName}]. Automated tests are strictly prohibited from targeting production.");
        }

        if (empty($activeDbName) || $activeDbName !== $testDbName) {
            Log::critical("Test safety guard triggered: Active database [{$activeDbName}] does not match DB_DATABASE_TEST [{$testDbName}].");
            throw new \RuntimeException("Test safety failure: Automated tests must run exclusively against the dedicated test database [{$testDbName}]. Detected: [{$activeDbName}]");
        }

        try {
            DB::select('SELECT 1 as ping');
        } catch (\Throwable $e) {
            Log::critical('Test safety guard triggered: Database connection check failed.', [
                'exception' => class_basename($e),
            ]);
            throw new \RuntimeException('Test safety failure: Unable to establish connection to the test database. Verify credentials in secrets/business.env.');
        }
    }

    /**
     * Verify that an administrative or console action is not targeting production improperly.
     */
    public static function isProductionIsolated(): bool
    {
        $activeDb = DB::connection()->getDatabaseName();
        $testDb = env('DB_DATABASE_TEST');

        return !empty($testDb) && $activeDb === $testDb;
    }
}
