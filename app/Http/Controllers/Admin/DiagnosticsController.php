<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ErrorReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DiagnosticsController extends Controller
{
    public function errors(Request $request): View
    {
        $query = ErrorReport::with('user')->latest('last_seen_at');

        if ($request->filled('source')) {
            $query->where('source', $request->query('source'));
        }

        if ($request->filled('severity')) {
            $query->where('severity', $request->query('severity'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $errorReports = $query->paginate(20)->withQueryString();

        $stats = [
            'total' => ErrorReport::count(),
            'open' => ErrorReport::where('status', 'new')->count(),
            'frontend' => ErrorReport::where('source', 'frontend')->count(),
            'backend' => ErrorReport::where('source', 'backend')->count(),
            'critical' => ErrorReport::where('severity', 'critical')->count(),
        ];

        return view('admin.diagnostics.errors', compact('errorReports', 'stats'));
    }

    public function resolve(ErrorReport $error): RedirectResponse
    {
        $error->update(['status' => 'resolved']);

        ActivityLog::log('diagnostics.error_resolved', null, [
            'error_uuid' => $error->error_uuid,
            'category' => $error->category,
        ]);

        return back()->with('status', "Error [{$error->category}] marked as resolved.");
    }

    public function destroy(ErrorReport $error): RedirectResponse
    {
        $category = $error->category;
        $error->delete();

        ActivityLog::log('diagnostics.error_deleted', null, [
            'category' => $category,
        ]);

        return back()->with('status', "Error record [{$category}] purged.");
    }

    public function clearResolved(): RedirectResponse
    {
        $count = ErrorReport::where('status', 'resolved')->delete();

        ActivityLog::log('diagnostics.resolved_errors_cleared', null, [
            'deleted_count' => $count,
        ]);

        return back()->with('status', "{$count} resolved error records cleared.");
    }

    public function database(): View
    {
        $defaultConn = \Illuminate\Support\Facades\DB::getDefaultConnection();
        $driver = \Illuminate\Support\Facades\DB::connection()->getDriverName();
        $dbName = \Illuminate\Support\Facades\DB::connection()->getDatabaseName();
        $configuredDb = config("database.connections.{$defaultConn}.database");

        $pingOk = false;
        $serverVersion = 'unknown';
        try {
            $ping = \Illuminate\Support\Facades\DB::select('SELECT 1 as ping');
            $pingOk = !empty($ping) && ($ping[0]->ping ?? null) == 1;
            $versionResult = \Illuminate\Support\Facades\DB::select('SELECT VERSION() as version');
            $serverVersion = $versionResult[0]->version ?? 'unknown';
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Admin database diagnostic failure: ' . $e->getMessage());
        }

        $migrationCount = 0;
        $hasMigrations = false;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('migrations')) {
                $hasMigrations = true;
                $migrationCount = \Illuminate\Support\Facades\DB::table('migrations')->count();
            }
        } catch (\Throwable) {
            $hasMigrations = false;
        }

        $host = config("database.connections.{$defaultConn}.host");
        $port = config("database.connections.{$defaultConn}.port");
        $socket = config("database.connections.{$defaultConn}.unix_socket");
        $endpoint = !empty($socket) ? "socket: {$socket}" : "{$host}:{$port}";

        $isHealthy = in_array($driver, ['mysql', 'mariadb']) && $pingOk && ($dbName === $configuredDb) && $hasMigrations;

        $diagnostics = [
            'defaultConnection' => $defaultConn,
            'driver' => $driver,
            'databaseName' => $dbName,
            'configuredDatabase' => $configuredDb,
            'pingOk' => $pingOk,
            'serverVersion' => $serverVersion,
            'hasMigrations' => $hasMigrations,
            'migrationCount' => $migrationCount,
            'endpoint' => $endpoint,
            'isHealthy' => $isHealthy,
        ];

        return view('admin.diagnostics.database', compact('diagnostics'));
    }
}
