<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$basePath = dirname(__DIR__);

// 1. Single Source of Environment Configuration Enforcement:
// Prohibit unauthorized environment files (.env, .env.local, .env.production, etc.)
$unauthorizedEnvFiles = ['.env', '.env.local', '.env.production', '.env.staging'];
foreach ($unauthorizedEnvFiles as $forbidden) {
    if (file_exists($basePath . '/' . $forbidden)) {
        throw new \RuntimeException("Unauthorized environment file detected: {$forbidden}. Only secrets/business.env is permitted.");
    }
}

// Enforce presence of secrets/business.env (except during PHPUnit testing if using isolated environment)
$businessEnvPath = $basePath . '/secrets/business.env';
if (!file_exists($businessEnvPath) && getenv('APP_ENV') !== 'testing') {
    throw new \RuntimeException("Mandatory environment file missing: {$businessEnvPath}. secrets/business.env is the required single source of environment configuration.");
}

$app = Application::configure(basePath: $basePath)
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureUserHasRole::class,
            'active' => \App\Http\Middleware\EnsureAccountIsActive::class,
        ]);

        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Safe database connection failure handling:
        // Prevent credential, SQL query, IP address, port, and stack trace leaks on the front end
        $exceptions->render(function (\PDOException|\Illuminate\Database\QueryException $e, $request) {
            \Illuminate\Support\Facades\Log::critical('Database connectivity or query failure', [
                'exception' => class_basename($e),
                'code' => $e->getCode(),
                'message' => 'Secure database connection error. Credentials, topology, and queries redacted.',
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'A secure database service disruption occurred. Our technical team has been notified.',
                ], 500);
            }

            return response()->view('errors.500', [
                'errorTitle' => 'Temporary Service Disruption',
                'errorMessage' => 'We are currently experiencing a temporary database connection interruption. Our engineering team has been alerted and is restoring full connectivity. Please try again shortly.',
            ], 500);
        });

        $exceptions->reportable(function (\Throwable $e): void {
            if ($e instanceof \Illuminate\Validation\ValidationException ||
                $e instanceof \Symfony\Component\HttpKernel\Exception\NotFoundHttpException ||
                $e instanceof \Illuminate\Auth\AuthenticationException) {
                return;
            }

            try {
                $message = substr($e->getMessage() ?: get_class($e), 0, 1000);
                $category = class_basename($e);

                $existing = \App\Models\ErrorReport::where('source', 'backend')
                    ->where('category', $category)
                    ->where('message', $message)
                    ->where('status', '!=', 'resolved')
                    ->first();

                if ($existing) {
                    $existing->increment('occurrence_count');
                    $existing->update(['last_seen_at' => now()]);
                    return;
                }

                \App\Models\ErrorReport::create([
                    'error_uuid' => (string) \Illuminate\Support\Str::uuid(),
                    'source' => 'backend',
                    'severity' => ($e instanceof \Error) ? 'critical' : 'error',
                    'category' => $category,
                    'message' => $message,
                    'stack_trace' => substr($e->getTraceAsString(), 0, 10000),
                    'route_or_url' => request()?->fullUrl() ?? 'cli',
                    'http_status' => method_exists($e, 'getStatusCode') ? $e->getStatusCode() : 500,
                    'user_id' => auth()->id(),
                    'occurrence_count' => 1,
                    'first_seen_at' => now(),
                    'last_seen_at' => now(),
                    'status' => 'new',
                ]);

                \App\Models\ActivityLog::record([
                    'event_type' => \App\Models\ActivityLog::EVENT_SYSTEM_ERROR,
                    'module' => \App\Models\ActivityLog::MODULE_SYSTEM,
                    'description' => "System Exception: {$category} - {$message}",
                    'status' => 'failed',
                    'metadata' => [
                        'exception' => $category,
                        'message' => $message,
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                    ],
                ]);
            } catch (\Throwable) {
                // Suppress recursive error reporting failures
            }
        });
    })->create();

$app->useEnvironmentPath($basePath . '/secrets');
$app->loadEnvironmentFrom('business.env');

return $app;
