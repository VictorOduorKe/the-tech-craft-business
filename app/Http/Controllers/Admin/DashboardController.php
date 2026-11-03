<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'new_inquiries' => Schema::hasTable('inquiries') ? \Illuminate\Support\Facades\DB::table('inquiries')->where('status', 'new')->count() : 0,
            'active_projects' => Schema::hasTable('projects') ? \Illuminate\Support\Facades\DB::table('projects')->where('status', 'in_progress')->count() : 0,
            'collaborators' => User::where('role', UserRole::COLLABORATOR)->count(),
            'partners' => User::where('role', UserRole::PARTNER)->count(),
        ];

        $recentInquiries = Schema::hasTable('inquiries')
            ? \Illuminate\Support\Facades\DB::table('inquiries')->latest()->take(5)->get()
            : [];

        $recentLogs = ActivityLog::with('user')->latest()->take(7)->get();

        return view('admin.dashboard', [
            'stats' => $stats,
            'recentInquiries' => $recentInquiries,
            'recentLogs' => $recentLogs,
        ]);
    }
}
