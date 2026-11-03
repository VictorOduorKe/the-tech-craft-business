<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Services\CollaborationManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CollaborationManagementController extends Controller
{
    public function __construct(
        protected CollaborationManager $collaborationManager
    ) {}

    public function index(): View
    {
        $setting = $this->collaborationManager->getSetting();
        $status = $setting->getStatusString();
        $approvedCount = $this->collaborationManager->getApprovedCount();
        $remainingPositions = $setting->remainingPositions();

        $recentApplications = Application::where('type', 'collaborator')
            ->with('reviewer')
            ->latest()
            ->take(10)
            ->get();

        $approvedCollaborators = Application::where('type', 'collaborator')
            ->where('status', 'approved')
            ->with('reviewer')
            ->latest()
            ->get();

        $auditLogs = ActivityLog::where('action', 'like', 'collaboration.%')
            ->latest()
            ->take(20)
            ->get();

        return view('admin.collaboration.index', compact(
            'setting',
            'status',
            'approvedCount',
            'remainingPositions',
            'recentApplications',
            'approvedCollaborators',
            'auditLogs'
        ));
    }

    public function open(Request $request): RedirectResponse
    {
        $result = $this->collaborationManager->open($request->user()->id);

        if (! $result['success']) {
            return back()->withErrors([
                'capacity' => $result['message'],
            ]);
        }

        return redirect()->route('admin.collaboration.index')
            ->with('status', $result['message']);
    }

    public function close(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->collaborationManager->close(
            $validated['reason'] ?? null,
            $request->user()->id
        );

        return redirect()->route('admin.collaboration.index')
            ->with('status', $result['message']);
    }

    public function updateCapacity(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'required_collaborators' => ['required', 'integer', 'min:1'],
        ]);

        $result = $this->collaborationManager->updateCapacity(
            (int) $validated['required_collaborators'],
            $request->user()->id
        );

        if (! $result['success']) {
            return back()->withErrors([
                'capacity' => $result['message'],
            ]);
        }

        return redirect()->route('admin.collaboration.index')
            ->with('status', $result['message']);
    }
}

