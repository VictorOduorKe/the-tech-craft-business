<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\SecurityEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SecurityMonitoringController extends Controller
{
    public function index(Request $request): View
    {
        $query = SecurityEvent::with(['reviewer', 'notifications'])->latest();

        if ($request->filled('event_type')) {
            $query->where('event_type', $request->query('event_type'));
        }

        if ($request->filled('severity')) {
            $query->where('severity', $request->query('severity'));
        }

        if ($request->filled('is_reviewed')) {
            $query->where('is_reviewed', (bool) $request->query('is_reviewed'));
        }

        if ($request->filled('ip_address')) {
            $query->where('ip_address', 'like', '%' . trim($request->query('ip_address')) . '%');
        }

        if ($request->filled('identifier')) {
            $query->where('account_identifier', 'like', '%' . trim($request->query('identifier')) . '%');
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->query('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->query('date_to'));
        }

        $events = $query->paginate(20)->withQueryString();

        $stats = [
            'total' => SecurityEvent::count(),
            'unreviewed' => SecurityEvent::where('is_reviewed', false)->count(),
            'high_critical' => SecurityEvent::whereIn('severity', ['high', 'critical'])->count(),
            'threshold_exceeded' => SecurityEvent::where('event_type', 'login_threshold_exceeded')->count(),
            'last_24h' => SecurityEvent::where('created_at', '>=', now()->subHours(24))->count(),
        ];

        // Group suspicious IPs with 3+ occurrences
        $suspiciousIps = SecurityEvent::select('ip_address', DB::raw('count(*) as incident_count'), DB::raw('max(created_at) as last_seen'))
            ->groupBy('ip_address')
            ->having('incident_count', '>=', 3)
            ->orderByDesc('incident_count')
            ->take(10)
            ->get();

        return view('admin.security.index', compact('events', 'stats', 'suspiciousIps'));
    }

    public function show(SecurityEvent $event): View
    {
        $event->load(['reviewer', 'notifications']);

        return view('admin.security.show', compact('event'));
    }

    public function review(Request $request, SecurityEvent $event): RedirectResponse
    {
        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $event->update([
            'is_reviewed' => true,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'admin_notes' => $validated['admin_notes'] ?? $event->admin_notes ?? 'Reviewed and verified by operations.',
        ]);

        ActivityLog::log('security_event.reviewed', $event, [
            'event_type' => $event->event_type,
            'severity' => $event->severity,
        ]);

        return redirect()->route('admin.security.show', $event)
            ->with('status', 'Security event marked as reviewed.');
    }
}

