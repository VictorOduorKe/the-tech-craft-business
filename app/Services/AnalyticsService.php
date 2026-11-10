<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Article;
use App\Models\ErrorReport;
use App\Models\Inquiry;
use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class AnalyticsService
{
    /**
     * Resolve date range window and previous comparison period.
     *
     * @return array{
     *   period: string,
     *   current_start: Carbon,
     *   current_end: Carbon,
     *   previous_start: Carbon,
     *   previous_end: Carbon,
     *   label: string,
     *   group_by: string
     * }
     */
    public function resolveDateRanges(array $filters): array
    {
        $period = $filters['period'] ?? '7_days';
        $now = Carbon::now();

        switch ($period) {
            case 'today':
                $currentStart = $now->copy()->startOfDay();
                $currentEnd = $now->copy()->endOfDay();
                $previousStart = $currentStart->copy()->subDay();
                $previousEnd = $currentEnd->copy()->subDay();
                $label = 'Today';
                $groupBy = 'hour';
                break;

            case 'yesterday':
                $currentStart = $now->copy()->subDay()->startOfDay();
                $currentEnd = $now->copy()->subDay()->endOfDay();
                $previousStart = $currentStart->copy()->subDay();
                $previousEnd = $currentEnd->copy()->subDay();
                $label = 'Yesterday';
                $groupBy = 'hour';
                break;

            case '30_days':
                $currentStart = $now->copy()->subDays(29)->startOfDay();
                $currentEnd = $now->copy()->endOfDay();
                $previousStart = $currentStart->copy()->subDays(30);
                $previousEnd = $currentStart->copy()->subSecond();
                $label = 'Last 30 Days';
                $groupBy = 'day';
                break;

            case '90_days':
                $currentStart = $now->copy()->subDays(89)->startOfDay();
                $currentEnd = $now->copy()->endOfDay();
                $previousStart = $currentStart->copy()->subDays(90);
                $previousEnd = $currentStart->copy()->subSecond();
                $label = 'Last 90 Days';
                $groupBy = 'week';
                break;

            case 'this_month':
                $currentStart = $now->copy()->startOfMonth();
                $currentEnd = $now->copy()->endOfMonth();
                $previousStart = $currentStart->copy()->subMonth();
                $previousEnd = $currentStart->copy()->subMonth()->endOfMonth();
                $label = 'This Month';
                $groupBy = 'day';
                break;

            case 'last_month':
                $currentStart = $now->copy()->subMonth()->startOfMonth();
                $currentEnd = $now->copy()->subMonth()->endOfMonth();
                $previousStart = $currentStart->copy()->subMonth();
                $previousEnd = $currentStart->copy()->subMonth()->endOfMonth();
                $label = 'Previous Month';
                $groupBy = 'day';
                break;

            case 'this_year':
                $currentStart = $now->copy()->startOfYear();
                $currentEnd = $now->copy()->endOfYear();
                $previousStart = $currentStart->copy()->subYear();
                $previousEnd = $currentStart->copy()->subYear()->endOfYear();
                $label = 'This Year';
                $groupBy = 'month';
                break;

            case 'custom':
                if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
                    $currentStart = Carbon::parse($filters['start_date'])->startOfDay();
                    $currentEnd = Carbon::parse($filters['end_date'])->endOfDay();
                } else {
                    $currentStart = $now->copy()->subDays(6)->startOfDay();
                    $currentEnd = $now->copy()->endOfDay();
                }
                $days = max(1, $currentStart->diffInDays($currentEnd));
                $previousStart = $currentStart->copy()->subDays($days + 1);
                $previousEnd = $currentStart->copy()->subSecond();
                $label = $currentStart->format('M d, Y') . ' - ' . $currentEnd->format('M d, Y');
                $groupBy = $days > 120 ? 'month' : ($days > 35 ? 'week' : 'day');
                break;

            case '7_days':
            default:
                $period = '7_days';
                $currentStart = $now->copy()->subDays(6)->startOfDay();
                $currentEnd = $now->copy()->endOfDay();
                $previousStart = $currentStart->copy()->subDays(7);
                $previousEnd = $currentStart->copy()->subSecond();
                $label = 'Last 7 Days';
                $groupBy = 'day';
                break;
        }

        return [
            'period' => $period,
            'current_start' => $currentStart,
            'current_end' => $currentEnd,
            'previous_start' => $previousStart,
            'previous_end' => $previousEnd,
            'label' => $label,
            'group_by' => $groupBy,
        ];
    }

    /**
     * Compute delta percentage safely.
     */
    public function computePercentageChange(int|float $current, int|float $previous): array
    {
        if ($previous == 0) {
            $change = $current > 0 ? 100.0 : 0.0;
        } else {
            $change = round((($current - $previous) / $previous) * 100, 1);
        }

        return [
            'value' => abs($change),
            'direction' => $change > 0 ? 'up' : ($change < 0 ? 'down' : 'neutral'),
            'formatted' => ($change > 0 ? '+' : '') . $change . '%',
        ];
    }

    /**
     * Build base query scoped with user filters.
     */
    protected function baseActivityQuery(array $filters, Carbon $start, Carbon $end)
    {
        $query = ActivityLog::query()
            ->whereBetween('created_at', [$start, $end]);

        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }
        if (!empty($filters['module'])) {
            $query->where('module', $filters['module']);
        }
        if (!empty($filters['event_type'])) {
            $query->where('event_type', $filters['event_type']);
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query;
    }

    /**
     * Retrieve aggregated summary statistics comparing current vs previous period.
     */
    public function getSummaryCards(array $filters, array $range): array
    {
        $start = $range['current_start'];
        $end = $range['current_end'];
        $prevStart = $range['previous_start'];
        $prevEnd = $range['previous_end'];

        // 1. Total Registered Users (Overall system capacity)
        $totalUsers = User::count();

        // 2. Active Users in Period
        $activeUsersCur = $this->baseActivityQuery($filters, $start, $end)
            ->whereNotNull('user_id')
            ->distinct('user_id')
            ->count('user_id');

        $activeUsersPrev = $this->baseActivityQuery($filters, $prevStart, $prevEnd)
            ->whereNotNull('user_id')
            ->distinct('user_id')
            ->count('user_id');

        // 3. Total Recorded Activities
        $totalActivitiesCur = $this->baseActivityQuery($filters, $start, $end)->count();
        $totalActivitiesPrev = $this->baseActivityQuery($filters, $prevStart, $prevEnd)->count();

        // 4. Successful Operations
        $successfulCur = $this->baseActivityQuery($filters, $start, $end)->where('status', 'success')->count();
        $successfulPrev = $this->baseActivityQuery($filters, $prevStart, $prevEnd)->where('status', 'success')->count();

        // 5. Failed Operations
        $failedCur = $this->baseActivityQuery($filters, $start, $end)->where('status', 'failed')->count();
        $failedPrev = $this->baseActivityQuery($filters, $prevStart, $prevEnd)->where('status', 'failed')->count();

        // 6. Total Content Records (Projects, Services, Articles, Testimonials)
        $totalContent = Project::count() + Service::count() + Article::count() + Testimonial::count();

        // 7. New Submissions (Inquiries + Applications) in period
        $inquiriesCur = Inquiry::whereBetween('created_at', [$start, $end])->count();
        $inquiriesPrev = Inquiry::whereBetween('created_at', [$prevStart, $prevEnd])->count();
        $applicationsCur = Application::whereBetween('created_at', [$start, $end])->count();
        $applicationsPrev = Application::whereBetween('created_at', [$prevStart, $prevEnd])->count();

        $submissionsCur = $inquiriesCur + $applicationsCur;
        $submissionsPrev = $inquiriesPrev + $applicationsPrev;

        // 8. Authentication Events
        $authEventsCur = $this->baseActivityQuery($filters, $start, $end)->where('module', ActivityLog::MODULE_AUTH)->count();
        $authEventsPrev = $this->baseActivityQuery($filters, $prevStart, $prevEnd)->where('module', ActivityLog::MODULE_AUTH)->count();

        return [
            'total_users' => [
                'current' => $totalUsers,
                'label' => 'Total Registered Users',
            ],
            'active_users' => [
                'current' => $activeUsersCur,
                'previous' => $activeUsersPrev,
                'change' => $this->computePercentageChange($activeUsersCur, $activeUsersPrev),
                'label' => 'Active Users in Period',
            ],
            'total_activities' => [
                'current' => $totalActivitiesCur,
                'previous' => $totalActivitiesPrev,
                'change' => $this->computePercentageChange($totalActivitiesCur, $totalActivitiesPrev),
                'label' => 'Recorded Activities',
            ],
            'successful_operations' => [
                'current' => $successfulCur,
                'previous' => $successfulPrev,
                'change' => $this->computePercentageChange($successfulCur, $successfulPrev),
                'label' => 'Successful Operations',
            ],
            'failed_operations' => [
                'current' => $failedCur,
                'previous' => $failedPrev,
                'change' => $this->computePercentageChange($failedCur, $failedPrev),
                'label' => 'Failed Operations',
            ],
            'total_content' => [
                'current' => $totalContent,
                'label' => 'Managed Content Assets',
            ],
            'new_submissions' => [
                'current' => $submissionsCur,
                'previous' => $submissionsPrev,
                'change' => $this->computePercentageChange($submissionsCur, $submissionsPrev),
                'label' => 'New Inquiries & Applications',
            ],
            'auth_events' => [
                'current' => $authEventsCur,
                'previous' => $authEventsPrev,
                'change' => $this->computePercentageChange($authEventsCur, $authEventsPrev),
                'label' => 'Authentication Events',
            ],
        ];
    }

    /**
     * Build continuous time series buckets (dates/intervals) to ensure 0-count dates are preserved.
     */
    protected function generateTimeBuckets(Carbon $start, Carbon $end, string $groupBy): array
    {
        $buckets = [];

        if ($groupBy === 'hour') {
            $cursor = $start->copy();
            while ($cursor->lte($end)) {
                $buckets[$cursor->format('Y-m-d H:00')] = [
                    'label' => $cursor->format('H:00'),
                    'key' => $cursor->format('Y-m-d H'),
                ];
                $cursor->addHour();
            }
        } elseif ($groupBy === 'month') {
            $cursor = $start->copy()->startOfMonth();
            while ($cursor->lte($end)) {
                $buckets[$cursor->format('Y-m')] = [
                    'label' => $cursor->format('M Y'),
                    'key' => $cursor->format('Y-m'),
                ];
                $cursor->addMonth();
            }
        } elseif ($groupBy === 'week') {
            $cursor = $start->copy()->startOfWeek();
            while ($cursor->lte($end)) {
                $buckets[$cursor->format('o-W')] = [
                    'label' => 'Wk ' . $cursor->format('W M d'),
                    'key' => $cursor->format('o-W'),
                ];
                $cursor->addWeek();
            }
        } else { // default 'day'
            $period = CarbonPeriod::create($start->copy()->startOfDay(), $end->copy()->startOfDay());
            foreach ($period as $date) {
                $buckets[$date->format('Y-m-d')] = [
                    'label' => $date->format('M d'),
                    'key' => $date->format('Y-m-d'),
                ];
            }
        }

        return $buckets;
    }

    /**
     * Line Charts Datasets (Trends over time).
     */
    public function getLineChartTrends(array $filters, array $range): array
    {
        $start = $range['current_start'];
        $end = $range['current_end'];
        $groupBy = $range['group_by'];
        $buckets = $this->generateTimeBuckets($start, $end, $groupBy);

        $labels = array_column($buckets, 'label');
        $keys = array_keys($buckets);

        // SQL format based on groupBy
        $driver = DB::connection()->getDriverName();
        $dateSql = match ($groupBy) {
            'hour' => "DATE_FORMAT(created_at, '%Y-%m-%d %H:00')",
            'month' => "DATE_FORMAT(created_at, '%Y-%m')",
            'week' => "DATE_FORMAT(created_at, '%X-%V')",
            default => "DATE_FORMAT(created_at, '%Y-%m-%d')",
        };

        // 1. Total Activities Over Time
        $totalActivitiesMap = $this->baseActivityQuery($filters, $start, $end)
            ->selectRaw("{$dateSql} as bucket, COUNT(*) as aggregate")
            ->groupBy('bucket')
            ->pluck('aggregate', 'bucket')
            ->toArray();

        // 2. Successful vs Failed Operations Over Time
        $successfulMap = $this->baseActivityQuery($filters, $start, $end)
            ->where('status', 'success')
            ->selectRaw("{$dateSql} as bucket, COUNT(*) as aggregate")
            ->groupBy('bucket')
            ->pluck('aggregate', 'bucket')
            ->toArray();

        $failedMap = $this->baseActivityQuery($filters, $start, $end)
            ->where('status', 'failed')
            ->selectRaw("{$dateSql} as bucket, COUNT(*) as aggregate")
            ->groupBy('bucket')
            ->pluck('aggregate', 'bucket')
            ->toArray();

        // 3. Login Activity Over Time (Successful Logins vs Failed Logins)
        $loginsMap = ActivityLog::whereBetween('created_at', [$start, $end])
            ->where('event_type', ActivityLog::EVENT_LOGIN)
            ->selectRaw("{$dateSql} as bucket, COUNT(*) as aggregate")
            ->groupBy('bucket')
            ->pluck('aggregate', 'bucket')
            ->toArray();

        $loginFailedMap = ActivityLog::whereBetween('created_at', [$start, $end])
            ->where('event_type', ActivityLog::EVENT_LOGIN_FAILED)
            ->selectRaw("{$dateSql} as bucket, COUNT(*) as aggregate")
            ->groupBy('bucket')
            ->pluck('aggregate', 'bucket')
            ->toArray();

        // 4. User Registrations Over Time
        $userRegMap = User::whereBetween('created_at', [$start, $end])
            ->selectRaw("{$dateSql} as bucket, COUNT(*) as aggregate")
            ->groupBy('bucket')
            ->pluck('aggregate', 'bucket')
            ->toArray();

        // 5. Content Operations (Projects, Articles, Services)
        $contentMap = $this->baseActivityQuery($filters, $start, $end)
            ->whereIn('module', [ActivityLog::MODULE_PROJECTS, ActivityLog::MODULE_ARTICLES, ActivityLog::MODULE_SERVICES])
            ->selectRaw("{$dateSql} as bucket, COUNT(*) as aggregate")
            ->groupBy('bucket')
            ->pluck('aggregate', 'bucket')
            ->toArray();

        // 6. Submissions Over Time (Inquiries + Applications)
        $inquiriesMap = Inquiry::whereBetween('created_at', [$start, $end])
            ->selectRaw("{$dateSql} as bucket, COUNT(*) as aggregate")
            ->groupBy('bucket')
            ->pluck('aggregate', 'bucket')
            ->toArray();

        $applicationsMap = Application::whereBetween('created_at', [$start, $end])
            ->selectRaw("{$dateSql} as bucket, COUNT(*) as aggregate")
            ->groupBy('bucket')
            ->pluck('aggregate', 'bucket')
            ->toArray();

        // Populate datasets aligned with time buckets
        $totalActivitiesSeries = [];
        $successfulSeries = [];
        $failedSeries = [];
        $loginsSeries = [];
        $loginFailedSeries = [];
        $userRegSeries = [];
        $contentSeries = [];
        $submissionsSeries = [];

        foreach ($keys as $k) {
            $totalActivitiesSeries[] = (int) ($totalActivitiesMap[$k] ?? 0);
            $successfulSeries[] = (int) ($successfulMap[$k] ?? 0);
            $failedSeries[] = (int) ($failedMap[$k] ?? 0);
            $loginsSeries[] = (int) ($loginsMap[$k] ?? 0);
            $loginFailedSeries[] = (int) ($loginFailedMap[$k] ?? 0);
            $userRegSeries[] = (int) ($userRegMap[$k] ?? 0);
            $contentSeries[] = (int) ($contentMap[$k] ?? 0);
            $submissionsSeries[] = (int) (($inquiriesMap[$k] ?? 0) + ($applicationsMap[$k] ?? 0));
        }

        return [
            'labels' => $labels,
            'total_activities' => $totalActivitiesSeries,
            'operations_trend' => [
                'successful' => $successfulSeries,
                'failed' => $failedSeries,
            ],
            'login_trend' => [
                'logins' => $loginsSeries,
                'failed_logins' => $loginFailedSeries,
            ],
            'user_registrations' => $userRegSeries,
            'content_operations' => $contentSeries,
            'submissions' => $submissionsSeries,
        ];
    }

    /**
     * Bar Charts Datasets (Operations & Actions Breakdowns).
     */
    public function getBarChartBreakdowns(array $filters, array $range): array
    {
        $start = $range['current_start'];
        $end = $range['current_end'];

        // 1. Operations by Module
        $modulesRaw = $this->baseActivityQuery($filters, $start, $end)
            ->select('module', DB::raw('COUNT(*) as total'))
            ->whereNotNull('module')
            ->groupBy('module')
            ->orderByDesc('total')
            ->get();

        $modules = [
            'labels' => $modulesRaw->pluck('module')->map(fn($m) => ucfirst($m))->toArray(),
            'data' => $modulesRaw->pluck('total')->map(fn($t) => (int) $t)->toArray(),
        ];

        // 2. Most Active Administrators
        $topAdminsRaw = $this->baseActivityQuery($filters, $start, $end)
            ->whereNotNull('user_id')
            ->select('user_id', DB::raw('COUNT(*) as total'))
            ->groupBy('user_id')
            ->orderByDesc('total')
            ->limit(7)
            ->with('user:id,name,email')
            ->get();

        $topAdmins = [
            'labels' => $topAdminsRaw->map(fn($r) => $r->user?->name ?? 'User #' . $r->user_id)->toArray(),
            'data' => $topAdminsRaw->pluck('total')->map(fn($t) => (int) $t)->toArray(),
        ];

        // 3. Project Operations (Created, Updated, Deleted, Images)
        $projectOpsRaw = $this->baseActivityQuery($filters, $start, $end)
            ->where('module', ActivityLog::MODULE_PROJECTS)
            ->select('event_type', DB::raw('COUNT(*) as total'))
            ->groupBy('event_type')
            ->orderByDesc('total')
            ->get();

        $projectOps = [
            'labels' => $projectOpsRaw->pluck('event_type')->map(fn($e) => ucwords(strtolower(str_replace('_', ' ', $e))))->toArray(),
            'data' => $projectOpsRaw->pluck('total')->map(fn($t) => (int) $t)->toArray(),
        ];

        // 4. Content Operations (Projects, Articles, Services, Testimonials)
        $contentBreakdownRaw = $this->baseActivityQuery($filters, $start, $end)
            ->whereIn('module', [ActivityLog::MODULE_PROJECTS, ActivityLog::MODULE_ARTICLES, ActivityLog::MODULE_SERVICES, ActivityLog::MODULE_TESTIMONIALS])
            ->select('module', DB::raw('COUNT(*) as total'))
            ->groupBy('module')
            ->get();

        $contentBreakdown = [
            'labels' => $contentBreakdownRaw->pluck('module')->map(fn($m) => ucfirst($m))->toArray(),
            'data' => $contentBreakdownRaw->pluck('total')->map(fn($t) => (int) $t)->toArray(),
        ];

        // 5. Inquiries & Network Applications Submissions
        $inquiriesCount = Inquiry::whereBetween('created_at', [$start, $end])->count();
        $collaboratorsCount = Application::where('type', 'collaborator')->whereBetween('created_at', [$start, $end])->count();
        $partnersCount = Application::where('type', 'partner')->whereBetween('created_at', [$start, $end])->count();

        $submissionsBreakdown = [
            'labels' => ['Client Inquiries', 'Technical Collaborators', 'Business Partners'],
            'data' => [$inquiriesCount, $collaboratorsCount, $partnersCount],
        ];

        // 6. Operations by Outcome (Success, Failed, Warning)
        $outcomesRaw = $this->baseActivityQuery($filters, $start, $end)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->get();

        $outcomes = [
            'labels' => $outcomesRaw->pluck('status')->map(fn($s) => ucfirst($s))->toArray(),
            'data' => $outcomesRaw->pluck('total')->map(fn($t) => (int) $t)->toArray(),
        ];

        return [
            'modules' => $modules,
            'top_admins' => $topAdmins,
            'project_operations' => $projectOps,
            'content_breakdown' => $contentBreakdown,
            'submissions_breakdown' => $submissionsBreakdown,
            'outcomes' => $outcomes,
        ];
    }

    /**
     * Pie / Doughnut Charts Datasets (Distribution).
     */
    public function getPieChartDistributions(array $filters, array $range): array
    {
        $start = $range['current_start'];
        $end = $range['current_end'];

        // 1. Create, Update, Delete Distribution
        $cudRaw = $this->baseActivityQuery($filters, $start, $end)
            ->whereIn('event_type', [ActivityLog::EVENT_CREATE, ActivityLog::EVENT_UPDATE, ActivityLog::EVENT_DELETE])
            ->select('event_type', DB::raw('COUNT(*) as total'))
            ->groupBy('event_type')
            ->get()
            ->keyBy('event_type');

        $crud = [
            'labels' => ['Create', 'Update', 'Delete'],
            'data' => [
                (int) ($cudRaw[ActivityLog::EVENT_CREATE]->total ?? 0),
                (int) ($cudRaw[ActivityLog::EVENT_UPDATE]->total ?? 0),
                (int) ($cudRaw[ActivityLog::EVENT_DELETE]->total ?? 0),
            ],
            'colors' => ['#22c55e', '#3b82f6', '#ef4444'],
        ];

        // 2. Authentication Event Distribution (Login, Logout, Failed)
        $authRaw = $this->baseActivityQuery($filters, $start, $end)
            ->where('module', ActivityLog::MODULE_AUTH)
            ->select('event_type', DB::raw('COUNT(*) as total'))
            ->groupBy('event_type')
            ->get();

        $authDist = [
            'labels' => $authRaw->pluck('event_type')->map(fn($e) => ucwords(strtolower(str_replace('_', ' ', $e))))->toArray(),
            'data' => $authRaw->pluck('total')->map(fn($t) => (int) $t)->toArray(),
            'colors' => ['#141a70', '#e97926', '#ef4444', '#a855f7'],
        ];

        // 3. Submission Status Distribution (Applications + Inquiries)
        $inquiryStatuses = Inquiry::whereBetween('created_at', [$start, $end])
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $appStatuses = Application::whereBetween('created_at', [$start, $end])
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $mergedStatuses = [];
        foreach (array_merge(array_keys($inquiryStatuses), array_keys($appStatuses)) as $st) {
            $mergedStatuses[$st] = (int) (($inquiryStatuses[$st] ?? 0) + ($appStatuses[$st] ?? 0));
        }

        $submissionStatus = [
            'labels' => array_map(fn($s) => ucwords(str_replace('_', ' ', $s)), array_keys($mergedStatuses)),
            'data' => array_values($mergedStatuses),
            'colors' => ['#3b82f6', '#f59e0b', '#22c55e', '#ef4444', '#64748b', '#a855f7'],
        ];

        // 4. Operations by Top Modules Share
        $topModulesRaw = $this->baseActivityQuery($filters, $start, $end)
            ->select('module', DB::raw('COUNT(*) as total'))
            ->groupBy('module')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $moduleShare = [
            'labels' => $topModulesRaw->pluck('module')->map(fn($m) => ucfirst($m))->toArray(),
            'data' => $topModulesRaw->pluck('total')->map(fn($t) => (int) $t)->toArray(),
            'colors' => ['#141a70', '#e97926', '#3b82f6', '#10b981', '#f59e0b'],
        ];

        // 5. Successful vs Failed Operations Share
        $outcomesRaw = $this->baseActivityQuery($filters, $start, $end)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $outcomeShare = [
            'labels' => ['Success', 'Failed'],
            'data' => [
                (int) ($outcomesRaw['success'] ?? 0),
                (int) ($outcomesRaw['failed'] ?? 0),
            ],
            'colors' => ['#22c55e', '#ef4444'],
        ];

        return [
            'crud' => $crud,
            'auth' => $authDist,
            'submissions' => $submissionStatus,
            'modules' => $moduleShare,
            'outcomes' => $outcomeShare,
        ];
    }

    /**
     * Retrieve recent activities preview for the dashboard.
     */
    public function getRecentActivities(array $filters, int $limit = 12): array
    {
        return ActivityLog::with('user:id,name,email,role')
            ->latest('created_at')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /**
     * Full analytics dataset bundled with caching support.
     */
    public function getDashboardData(array $filters): array
    {
        $ranges = $this->resolveDateRanges($filters);

        return [
            'filters' => $filters,
            'range' => $ranges,
            'summary_cards' => $this->getSummaryCards($filters, $ranges),
            'line_charts' => $this->getLineChartTrends($filters, $ranges),
            'bar_charts' => $this->getBarChartBreakdowns($filters, $ranges),
            'pie_charts' => $this->getPieChartDistributions($filters, $ranges),
            'recent_activities' => $this->getRecentActivities($filters),
            'health_preview' => $this->getQuickHealthStatus(),
        ];
    }

    /**
     * Lightweight system health check summary for the dashboard header.
     */
    public function getQuickHealthStatus(): array
    {
        $dbOk = false;
        try {
            $ping = DB::select('SELECT 1 as ping');
            $dbOk = !empty($ping) && ($ping[0]->ping ?? null) == 1;
        } catch (\Throwable) {
            $dbOk = false;
        }

        $failedJobs = 0;
        try {
            if (DB::getSchemaBuilder()->hasTable('failed_jobs')) {
                $failedJobs = DB::table('failed_jobs')->count();
            }
        } catch (\Throwable) {
            // failed jobs table check failed
        }

        $unresolvedErrors = ErrorReport::where('status', 'new')->count();

        return [
            'database_ok' => $dbOk,
            'failed_jobs' => $failedJobs,
            'unresolved_errors' => $unresolvedErrors,
            'overall_status' => ($dbOk && $failedJobs === 0 && $unresolvedErrors === 0) ? 'healthy' : ($dbOk ? 'warning' : 'critical'),
        ];
    }

    /**
     * Comprehensive System Health Diagnostics.
     */
    public function getFullSystemHealth(): array
    {
        // 1. Database Health
        $dbStatus = 'healthy';
        $dbLatency = 0;
        $dbDriver = config('database.default');
        $dbName = config("database.connections.{$dbDriver}.database");
        $serverVersion = 'unknown';
        $tableCount = 0;

        try {
            $start = microtime(true);
            $ping = DB::select('SELECT 1 as ping');
            $dbLatency = round((microtime(true) - $start) * 1000, 2);

            $versionRes = DB::select('SELECT VERSION() as version');
            $serverVersion = $versionRes[0]->version ?? 'unknown';

            $tables = DB::select('SHOW TABLES');
            $tableCount = count($tables);
        } catch (\Throwable $e) {
            $dbStatus = 'critical';
            Log::error('Health check database failure: ' . $e->getMessage());
        }

        // 2. Queue Health
        $queueStatus = 'healthy';
        $failedJobsCount = 0;
        $pendingJobsCount = 0;
        try {
            if (DB::getSchemaBuilder()->hasTable('failed_jobs')) {
                $failedJobsCount = DB::table('failed_jobs')->count();
            }
            if (DB::getSchemaBuilder()->hasTable('jobs')) {
                $pendingJobsCount = DB::table('jobs')->count();
            }
            if ($failedJobsCount > 0) {
                $queueStatus = 'warning';
            }
        } catch (\Throwable) {
            $queueStatus = 'warning';
        }

        // 3. Storage Health
        $storageStatus = 'healthy';
        $storageWritable = is_writable(storage_path());
        $appStorageWritable = is_writable(storage_path('app'));
        $publicDiskLinked = File::exists(public_path('storage'));

        if (!$storageWritable || !$appStorageWritable) {
            $storageStatus = 'critical';
        }

        // 4. Cache Health
        $cacheStatus = 'healthy';
        $cacheLatency = 0;
        $cacheDriver = config('cache.default');
        try {
            $start = microtime(true);
            $testKey = 'health_ping_' . uniqid();
            Cache::put($testKey, 'ok', 10);
            $val = Cache::get($testKey);
            Cache::forget($testKey);
            $cacheLatency = round((microtime(true) - $start) * 1000, 2);

            if ($val !== 'ok') {
                $cacheStatus = 'warning';
            }
        } catch (\Throwable) {
            $cacheStatus = 'critical';
        }

        // 5. Scheduler Heartbeat
        $schedulerLastRun = Cache::get('scheduler_last_heartbeat');
        $schedulerStatus = 'healthy';
        if ($schedulerLastRun) {
            $lastRunTime = Carbon::parse($schedulerLastRun);
            if ($lastRunTime->diffInMinutes(now()) > 30) {
                $schedulerStatus = 'warning';
            }
        } else {
            $schedulerStatus = 'neutral';
        }

        // 6. Mail Transport
        $mailMailer = config('mail.default');
        $mailFrom = config('mail.from.address');

        // 7. Security & Errors
        $unresolvedErrorsCount = ErrorReport::where('status', 'new')->count();
        $criticalErrorsCount = ErrorReport::where('severity', 'critical')->where('status', 'new')->count();

        return [
            'database' => [
                'status' => $dbStatus,
                'latency_ms' => $dbLatency,
                'driver' => $dbDriver,
                'database' => $dbName,
                'version' => $serverVersion,
                'tables' => $tableCount,
            ],
            'queue' => [
                'status' => $queueStatus,
                'driver' => config('queue.default'),
                'pending_jobs' => $pendingJobsCount,
                'failed_jobs' => $failedJobsCount,
            ],
            'storage' => [
                'status' => $storageStatus,
                'storage_writable' => $storageWritable,
                'app_storage_writable' => $appStorageWritable,
                'public_symlink' => $publicDiskLinked,
            ],
            'cache' => [
                'status' => $cacheStatus,
                'driver' => $cacheDriver,
                'latency_ms' => $cacheLatency,
            ],
            'scheduler' => [
                'status' => $schedulerStatus,
                'last_heartbeat' => $schedulerLastRun,
            ],
            'mail' => [
                'status' => 'healthy',
                'mailer' => $mailMailer,
                'from_address' => $mailFrom,
            ],
            'errors' => [
                'status' => $criticalErrorsCount > 0 ? 'critical' : ($unresolvedErrorsCount > 0 ? 'warning' : 'healthy'),
                'unresolved' => $unresolvedErrorsCount,
                'critical' => $criticalErrorsCount,
            ],
            'environment' => [
                'app_env' => config('app.env'),
                'debug_mode' => (bool) config('app.debug'),
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'server_time' => now()->toIso8601String(),
            ],
        ];
    }
}
