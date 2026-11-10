<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ErrorReport;
use App\Models\User;
use App\Services\AnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MonitoringController extends Controller
{
    public function __construct(
        protected AnalyticsService $analyticsService
    ) {}

    /**
     * 1. Analytics Dashboard View
     */
    public function analytics(Request $request): View
    {
        $filters = $request->only([
            'period',
            'start_date',
            'end_date',
            'user_id',
            'module',
            'event_type',
            'status',
        ]);

        $dashboard = $this->analyticsService->getDashboardData($filters);

        $users = User::orderBy('name')->get(['id', 'name', 'email']);
        $modules = [
            ActivityLog::MODULE_PROJECTS,
            ActivityLog::MODULE_SERVICES,
            ActivityLog::MODULE_ARTICLES,
            ActivityLog::MODULE_TESTIMONIALS,
            ActivityLog::MODULE_FOUNDERS,
            ActivityLog::MODULE_USERS,
            ActivityLog::MODULE_AUTH,
            ActivityLog::MODULE_NETWORK,
            ActivityLog::MODULE_INQUIRIES,
            ActivityLog::MODULE_SETTINGS,
            ActivityLog::MODULE_SYSTEM,
        ];
        $eventTypes = [
            ActivityLog::EVENT_CREATE,
            ActivityLog::EVENT_UPDATE,
            ActivityLog::EVENT_DELETE,
            ActivityLog::EVENT_LOGIN,
            ActivityLog::EVENT_LOGOUT,
            ActivityLog::EVENT_LOGIN_FAILED,
            ActivityLog::EVENT_PUBLISH,
            ActivityLog::EVENT_UNPUBLISH,
            ActivityLog::EVENT_FILE_UPLOAD,
            ActivityLog::EVENT_FILE_DELETE,
            ActivityLog::EVENT_APPROVAL,
            ActivityLog::EVENT_REJECTION,
            ActivityLog::EVENT_SYSTEM_ERROR,
        ];

        return view('admin.monitoring.analytics', compact('dashboard', 'users', 'modules', 'eventTypes', 'filters'));
    }

    /**
     * JSON Endpoint for Dynamic Filter Refresh
     */
    public function analyticsData(Request $request): JsonResponse
    {
        $filters = $request->only([
            'period',
            'start_date',
            'end_date',
            'user_id',
            'module',
            'event_type',
            'status',
        ]);

        $dashboard = $this->analyticsService->getDashboardData($filters);

        return response()->json([
            'status' => 'success',
            'data' => $dashboard,
        ]);
    }

    /**
     * 2. User Activities Monitoring View
     */
    public function userActivities(Request $request): View
    {
        $query = ActivityLog::with('user:id,name,email,role')->latest('created_at');

        if ($request->filled('search')) {
            $query->search($request->query('search'));
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->query('user_id'));
        }

        if ($request->filled('module')) {
            $query->where('module', $request->query('module'));
        }

        if ($request->filled('event_type')) {
            $query->where('event_type', $request->query('event_type'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('start_date')) {
            $query->where('created_at', '>=', $request->query('start_date') . ' 00:00:00');
        }

        if ($request->filled('end_date')) {
            $query->where('created_at', '<=', $request->query('end_date') . ' 23:59:59');
        }

        $activities = $query->paginate(20)->withQueryString();

        $users = User::orderBy('name')->get(['id', 'name', 'email']);
        $modules = [
            ActivityLog::MODULE_PROJECTS,
            ActivityLog::MODULE_SERVICES,
            ActivityLog::MODULE_ARTICLES,
            ActivityLog::MODULE_TESTIMONIALS,
            ActivityLog::MODULE_FOUNDERS,
            ActivityLog::MODULE_USERS,
            ActivityLog::MODULE_AUTH,
            ActivityLog::MODULE_NETWORK,
            ActivityLog::MODULE_INQUIRIES,
            ActivityLog::MODULE_SETTINGS,
            ActivityLog::MODULE_SYSTEM,
        ];
        $eventTypes = [
            ActivityLog::EVENT_CREATE,
            ActivityLog::EVENT_UPDATE,
            ActivityLog::EVENT_DELETE,
            ActivityLog::EVENT_LOGIN,
            ActivityLog::EVENT_LOGOUT,
            ActivityLog::EVENT_LOGIN_FAILED,
            ActivityLog::EVENT_PUBLISH,
            ActivityLog::EVENT_UNPUBLISH,
            ActivityLog::EVENT_FILE_UPLOAD,
            ActivityLog::EVENT_FILE_DELETE,
            ActivityLog::EVENT_APPROVAL,
            ActivityLog::EVENT_REJECTION,
            ActivityLog::EVENT_SYSTEM_ERROR,
        ];

        return view('admin.monitoring.user-activities', compact('activities', 'users', 'modules', 'eventTypes'));
    }

    /**
     * Inspect Single Activity Record Detail (JSON)
     */
    public function activityDetail(ActivityLog $activity): JsonResponse
    {
        $activity->load('user:id,name,email,role');

        return response()->json([
            'id' => $activity->id,
            'event_type' => $activity->event_type,
            'action' => $activity->action,
            'module' => $activity->module,
            'description' => $activity->description,
            'status' => $activity->status,
            'correlation_id' => $activity->correlation_id,
            'subject_type' => $activity->subject_type,
            'subject_id' => $activity->subject_id,
            'ip_address' => $activity->ip_address,
            'user_agent' => $activity->user_agent,
            'created_at' => $activity->created_at?->toIso8601String(),
            'formatted_date' => $activity->created_at?->format('M d, Y H:i:s'),
            'user' => $activity->user ? [
                'id' => $activity->user->id,
                'name' => $activity->user->name,
                'email' => $activity->user->email,
                'role' => $activity->user->role?->label(),
            ] : null,
            'metadata' => ActivityLog::sanitizeMetadata($activity->metadata ?? $activity->payload),
        ]);
    }

    /**
     * 3. System Operations Monitoring View
     */
    public function operations(Request $request): View
    {
        $query = ActivityLog::with('user:id,name,email,role')
            ->whereIn('module', [ActivityLog::MODULE_SYSTEM, ActivityLog::MODULE_SETTINGS, ActivityLog::MODULE_USERS, ActivityLog::MODULE_PROJECTS])
            ->latest('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('event_type')) {
            $query->where('event_type', $request->query('event_type'));
        }

        $operations = $query->paginate(20)->withQueryString();

        // Operational stats
        $totalOps = ActivityLog::count();
        $successfulOps = ActivityLog::where('status', 'success')->count();
        $failedOps = ActivityLog::where('status', 'failed')->count();
        $successRate = $totalOps > 0 ? round(($successfulOps / $totalOps) * 100, 1) : 100.0;

        // Categorized failure breakdown
        $authFailures = ActivityLog::where('event_type', ActivityLog::EVENT_LOGIN_FAILED)->count();
        $systemExceptions = ActivityLog::where('event_type', ActivityLog::EVENT_SYSTEM_ERROR)->count();
        $businessFailures = max(0, $failedOps - $authFailures - $systemExceptions);

        // Queue status
        $failedJobs = [];
        $failedJobsCount = 0;
        try {
            if (DB::getSchemaBuilder()->hasTable('failed_jobs')) {
                $failedJobsCount = DB::table('failed_jobs')->count();
                $failedJobs = DB::table('failed_jobs')->latest('failed_at')->limit(10)->get();
            }
        } catch (\Throwable) {
            // failed jobs table check failed
        }

        $schedulerHeartbeat = Cache::get('scheduler_last_heartbeat');

        return view('admin.monitoring.operations', compact(
            'operations',
            'totalOps',
            'successfulOps',
            'failedOps',
            'successRate',
            'authFailures',
            'systemExceptions',
            'businessFailures',
            'failedJobsCount',
            'failedJobs',
            'schedulerHeartbeat'
        ));
    }

    /**
     * 4. Authentication Monitoring View
     */
    public function authentication(Request $request): View
    {
        $query = ActivityLog::with('user:id,name,email,role')
            ->where('module', ActivityLog::MODULE_AUTH)
            ->latest('created_at');

        if ($request->filled('event_type')) {
            $query->where('event_type', $request->query('event_type'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $authLogs = $query->paginate(25)->withQueryString();

        // Metrics
        $totalLogins = ActivityLog::where('event_type', ActivityLog::EVENT_LOGIN)->count();
        $totalLogouts = ActivityLog::where('event_type', ActivityLog::EVENT_LOGOUT)->count();
        $totalFailed = ActivityLog::where('event_type', ActivityLog::EVENT_LOGIN_FAILED)->count();
        $passwordResets = ActivityLog::where('event_type', ActivityLog::EVENT_PASSWORD_RESET)->count();

        // Recent failed logins table
        $recentFailed = ActivityLog::where('event_type', ActivityLog::EVENT_LOGIN_FAILED)
            ->latest('created_at')
            ->limit(10)
            ->get();

        return view('admin.monitoring.authentication', compact(
            'authLogs',
            'totalLogins',
            'totalLogouts',
            'totalFailed',
            'passwordResets',
            'recentFailed'
        ));
    }

    /**
     * 5. Error Monitoring View
     */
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

        if ($request->filled('category')) {
            $query->where('category', 'LIKE', '%' . $request->query('category') . '%');
        }

        $errorReports = $query->paginate(20)->withQueryString();

        $stats = [
            'total' => ErrorReport::count(),
            'open' => ErrorReport::where('status', 'new')->count(),
            'frontend' => ErrorReport::where('source', 'frontend')->count(),
            'backend' => ErrorReport::where('source', 'backend')->count(),
            'critical' => ErrorReport::where('severity', 'critical')->count(),
        ];

        return view('admin.monitoring.errors', compact('errorReports', 'stats'));
    }

    public function resolveError(ErrorReport $error): RedirectResponse
    {
        $error->update(['status' => 'resolved']);

        ActivityLog::record([
            'event_type' => ActivityLog::EVENT_UPDATE,
            'module' => ActivityLog::MODULE_SYSTEM,
            'description' => "Resolved operational error: [{$error->category}]",
            'metadata' => [
                'error_uuid' => $error->error_uuid,
                'category' => $error->category,
            ],
        ]);

        return back()->with('status', "Error [{$error->category}] marked as resolved.");
    }

    public function destroyError(ErrorReport $error): RedirectResponse
    {
        $category = $error->category;
        $error->delete();

        ActivityLog::record([
            'event_type' => ActivityLog::EVENT_DELETE,
            'module' => ActivityLog::MODULE_SYSTEM,
            'description' => "Purged operational error record: [{$category}]",
            'metadata' => ['category' => $category],
        ]);

        return back()->with('status', "Error record [{$category}] purged.");
    }

    public function clearResolvedErrors(): RedirectResponse
    {
        $count = ErrorReport::where('status', 'resolved')->delete();

        ActivityLog::record([
            'event_type' => ActivityLog::EVENT_DELETE,
            'module' => ActivityLog::MODULE_SYSTEM,
            'description' => "Cleared {$count} resolved error records from registry",
            'metadata' => ['deleted_count' => $count],
        ]);

        return back()->with('status', "{$count} resolved error records cleared.");
    }

    /**
     * 6. System Health Monitoring View
     */
    public function health(): View
    {
        $health = $this->analyticsService->getFullSystemHealth();

        return view('admin.monitoring.health', compact('health'));
    }

    public function refreshHealth(): RedirectResponse
    {
        Cache::forget('health_status_cache');

        ActivityLog::record([
            'event_type' => ActivityLog::EVENT_VIEW,
            'module' => ActivityLog::MODULE_SYSTEM,
            'description' => 'Manual system health diagnostic refresh requested',
        ]);

        return back()->with('status', 'System diagnostic telemetry refreshed.');
    }
}
