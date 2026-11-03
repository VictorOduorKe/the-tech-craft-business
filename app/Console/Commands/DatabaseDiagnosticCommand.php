<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseDiagnosticCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:diagnostic';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Protected diagnostic procedure to verify active database driver, connection, and integrity';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('====================================================');
        $this->info(' TheTechCraft Protected Database Diagnostic Suite');
        $this->info('====================================================');

        $hasError = false;

        // 1. Connection Name
        $defaultConnName = DB::getDefaultConnection();
        $this->line("• Default Connection: <comment>{$defaultConnName}</comment>");

        // 2. Active Driver Name
        try {
            $driverName = DB::connection()->getDriverName();
            if (in_array($driverName, ['mysql', 'mariadb'])) {
                $this->line("• Active Driver: <info>{$driverName}</info> (COMPLIANT)");
            } else {
                $this->error("• Active Driver: [{$driverName}] (VIOLATION - Must be MySQL/MariaDB)");
                $hasError = true;
            }
        } catch (\Throwable $e) {
            $this->error("• Active Driver Error: Could not resolve driver. {$e->getMessage()}");
            $hasError = true;
            $driverName = 'unknown';
        }

        // 3. Database Connection & Server Response
        try {
            $ping = DB::select('SELECT 1 as ping');
            if (!empty($ping) && ($ping[0]->ping ?? null) == 1) {
                $this->line('• Database Ping (SELECT 1): <info>SUCCESS</info>');
            } else {
                $this->error('• Database Ping: Failed (unexpected response)');
                $hasError = true;
            }
        } catch (\Throwable $e) {
            $this->error("• Database Connectivity: FAILED - {$e->getMessage()}");
            $hasError = true;
        }

        // 4. Selected Database Name
        try {
            $activeDatabase = DB::connection()->getDatabaseName();
            $configuredDatabase = config("database.connections.{$defaultConnName}.database");

            if ($activeDatabase === $configuredDatabase && !empty($activeDatabase)) {
                $this->line("• Active Database Name: <info>{$activeDatabase}</info> (Matches configuration)");
            } else {
                $this->error("• Active Database Mismatch: Active [{$activeDatabase}] != Configured [{$configuredDatabase}]");
                $hasError = true;
            }
        } catch (\Throwable $e) {
            $this->error("• Database Name Inspection Error: {$e->getMessage()}");
            $hasError = true;
        }

        // 5. Database Server Version
        try {
            $versionResult = DB::select('SELECT VERSION() as version');
            $serverVersion = $versionResult[0]->version ?? 'unknown';
            $this->line("• Server Engine Version: <info>{$serverVersion}</info>");
        } catch (\Throwable $e) {
            $this->error("• Server Version Check Failed: {$e->getMessage()}");
            $hasError = true;
        }

        // 6. Migrations Target and History Verification
        try {
            if (Schema::hasTable('migrations')) {
                $migrationCount = DB::table('migrations')->count();
                $this->line("• Migration Target: <info>VALID</info> (Found 'migrations' table with {$migrationCount} executed migrations)");
            } else {
                $this->error("• Migration Target: FAILED - 'migrations' table not found in active database.");
                $hasError = true;
            }
        } catch (\Throwable $e) {
            $this->error("• Migrations Inspection Error: {$e->getMessage()}");
            $hasError = true;
        }

        // 7. Security & Redacted Endpoint Info
        $configHost = config("database.connections.{$defaultConnName}.host");
        $configPort = config("database.connections.{$defaultConnName}.port");
        $configSocket = config("database.connections.{$defaultConnName}.unix_socket");
        $endpoint = !empty($configSocket) ? "socket: {$configSocket}" : "{$configHost}:{$configPort}";
        $this->line("• Connection Endpoint: <comment>{$endpoint}</comment> (Credentials redacted)");

        $this->info('----------------------------------------------------');

        if ($hasError) {
            $this->error('DIAGNOSTIC STATUS: FAILED - Security or connectivity violation detected.');
            return Command::FAILURE;
        }

        $this->info('DIAGNOSTIC STATUS: HEALTHY - Database is fully compliant with architecture requirements.');
        return Command::SUCCESS;
    }
}

