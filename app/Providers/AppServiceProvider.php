<?php

namespace App\Providers;

use App\Services\BusinessAddressService;
use App\Services\BusinessSettingsService;
use App\Services\BusinessSocialLinksService;
use App\Services\CollaborationManager;
use App\Services\ManagedLinkService;
use App\Services\SecurityMonitor;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(BusinessSettingsService::class);
        $this->app->singleton(BusinessSocialLinksService::class);
        $this->app->singleton(ManagedLinkService::class);
        $this->app->singleton(BusinessAddressService::class);
        $this->app->singleton(CollaborationManager::class);
        $this->app->singleton(SecurityMonitor::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Enforce MySQL as the mandatory database driver and verify configuration
        $defaultConnection = config('database.default');

        if (!in_array($defaultConnection, ['mysql', 'mariadb', 'mysql_testing'], true)) {
            Log::critical('Database configuration failure: Default connection must be MySQL/MariaDB. Prohibited driver/connection: ' . $defaultConnection);
            throw new \RuntimeException("Database configuration failure: The application must use MySQL. Configured default: [{$defaultConnection}]");
        }

        $activeConfig = config("database.connections.{$defaultConnection}");
        $driver = $activeConfig['driver'] ?? null;

        if ($driver !== 'mysql' && $driver !== 'mariadb') {
            Log::critical('Database driver enforcement failure: Prohibited driver detected: ' . $driver);
            throw new \RuntimeException("Database driver enforcement failure: Only MySQL/MariaDB driver is permitted. Detected: [{$driver}]");
        }

        if (empty($activeConfig['database']) || empty($activeConfig['username'])) {
            Log::critical('Database configuration incomplete: DB_DATABASE and DB_USERNAME are mandatory in secrets/business.env');
            throw new \RuntimeException("Database configuration incomplete: DB_DATABASE and DB_USERNAME must be defined in secrets/business.env.");
        }

        // When running in testing environment, verify test database configuration
        if ($this->app->environment('testing')) {
            $testDb = env('DB_DATABASE_TEST');
            if (empty($testDb)) {
                Log::critical('Test database configuration failure: DB_DATABASE_TEST must be defined in secrets/business.env.');
                throw new \RuntimeException("Test database configuration failure: DB_DATABASE_TEST must be defined in secrets/business.env for testing.");
            }
        }

        // Configure application-wide form rate limiters
        RateLimiter::for('login', function (Request $request) {
            $email = Str::lower($request->input('email', ''));
            return [
                Limit::perMinutes(15, 5)->by($email . '|' . $request->ip())->response(function () {
                    return response()->json([
                        'message' => 'Too many login attempts. Please try again in 15 minutes.',
                    ], 429);
                }),
                Limit::perMinutes(15, 20)->by('login_ip:' . $request->ip()),
            ];
        });

        RateLimiter::for('inquiries', function (Request $request) {
            return Limit::perMinutes(15, 5)->by($request->ip())->response(function () {
                return response()->json([
                    'message' => 'Too many inquiry submissions. Please wait a few minutes before trying again.',
                ], 429);
            });
        });

        RateLimiter::for('collaborator_application', function (Request $request) {
            return Limit::perMinutes(60, 3)->by($request->ip())->response(function () {
                return response()->json([
                    'message' => 'Too many collaborator applications submitted from this network. Please try again in an hour.',
                ], 429);
            });
        });

        RateLimiter::for('partner_application', function (Request $request) {
            return Limit::perMinutes(60, 3)->by($request->ip())->response(function () {
                return response()->json([
                    'message' => 'Too many partner applications submitted from this network. Please try again in an hour.',
                ], 429);
            });
        });

        RateLimiter::for('invitations', function (Request $request) {
            return Limit::perMinutes(15, 5)->by($request->ip())->response(function () {
                return response()->json([
                    'message' => 'Too many invitation attempts. Please wait 15 minutes before trying again.',
                ], 429);
            });
        });

        RateLimiter::for('registration', function (Request $request) {
            return Limit::perMinutes(15, 5)->by($request->ip());
        });

        RateLimiter::for('newsletter', function (Request $request) {
            return Limit::perMinutes(60, 5)->by($request->ip());
        });

        RateLimiter::for('password_reset', function (Request $request) {
            return Limit::perMinutes(15, 3)->by($request->ip());
        });

        // Share dynamic database-driven business settings and managed links across layouts and page views (skipping leaf components for speed)
        View::composer(['layouts.*', 'pages.*'], function ($view) {
            try {
                $settingsService = app(BusinessSettingsService::class);
                $socialService = app(BusinessSocialLinksService::class);
                $addressService = app(BusinessAddressService::class);
                $managedLinkService = app(ManagedLinkService::class);

                $managedSocial = $managedLinkService->getSocialLinks();
                $legacySocial = $socialService->getActive();

                $view->with('businessSettings', $settingsService->getAll());
                $view->with('businessSocialLinks', $managedSocial->isNotEmpty() ? $managedSocial : $legacySocial);
                $view->with('managedLinks', $managedLinkService->getActive());
                $view->with('managedSocialLinks', $managedSocial);
                $view->with('businessAddresses', $addressService->getActive());
                $view->with('primaryAddress', $addressService->getPrimary());
            } catch (\Throwable $e) {
                $view->with('businessSettings', []);
                $view->with('businessSocialLinks', collect());
                $view->with('managedLinks', collect());
                $view->with('managedSocialLinks', collect());
                $view->with('businessAddresses', collect());
                $view->with('primaryAddress', null);
            }
        });
    }
}
