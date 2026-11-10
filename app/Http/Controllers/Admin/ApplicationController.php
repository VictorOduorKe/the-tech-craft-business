<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\CollaboratorProfile;
use App\Models\PartnerProfile;
use App\Models\User;
use App\Services\CollaborationManager;
use App\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    public function __construct(
        protected CollaborationManager $collaborationManager,
        protected InvitationService $invitationService
    ) {}

    public function index(Request $request): View
    {
        $query = Application::with('reviewer')->latest();

        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('organization_name', 'like', "%{$search}%");
            });
        }

        $applications = $query->paginate(15)->withQueryString();

        $counts = [
            'all' => Application::count(),
            'pending' => Application::where('status', 'pending')->count(),
            'under_review' => Application::where('status', 'under_review')->count(),
            'collaborators' => Application::where('type', 'collaborator')->where('status', 'pending')->count(),
            'partners' => Application::where('type', 'partner')->where('status', 'pending')->count(),
            'approved' => Application::where('status', 'approved')->count(),
            'rejected' => Application::where('status', 'rejected')->count(),
            'withdrawn' => Application::where('status', 'withdrawn')->count(),
        ];

        return view('admin.applications.index', compact('applications', 'counts'));
    }

    public function show(Application $application): View
    {
        $application->load('reviewer');

        $history = ActivityLog::where('subject_type', Application::class)
            ->where('subject_id', $application->id)
            ->latest()
            ->get();

        return view('admin.applications.show', compact('application', 'history'));
    }

    public function approve(Request $request, Application $application): RedirectResponse
    {
        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $inviteUrl = null;
        $capacityClosed = false;

        DB::transaction(function () use ($request, $application, $validated, &$inviteUrl, &$capacityClosed) {
            // Concurrency-safe lock on the application record
            $appRecord = Application::where('id', $application->id)->lockForUpdate()->first();

            if (! $appRecord || $appRecord->status === 'approved') {
                return;
            }

            $role = $appRecord->type === 'partner' ? UserRole::PARTNER : UserRole::COLLABORATOR;

            // Check if user already exists
            $user = User::where('email', $appRecord->email)->first();

            if (! $user) {
                $user = User::create([
                    'name' => $appRecord->name,
                    'email' => $appRecord->email,
                    'phone' => $appRecord->phone,
                    'password' => bcrypt(Str::random(32)),
                    'role' => $role,
                    'status' => UserStatus::PENDING_INVITATION,
                ]);
            }

            $invitationToken = $user->generateInvitationToken(7);

            // Ensure profile exists
            if ($role === UserRole::COLLABORATOR) {
                $skills = ! empty($appRecord->skills_or_services)
                    ? array_values(array_filter(array_map('trim', explode(',', $appRecord->skills_or_services))))
                    : ['Software Engineering'];

                CollaboratorProfile::firstOrCreate(
                    ['user_id' => $user->id],
                    [
                        'title' => 'Technical Collaborator',
                        'bio' => $appRecord->message,
                        'years_of_experience' => 3,
                        'skills' => $skills,
                        'portfolio_url' => $appRecord->website_or_portfolio,
                        'availability_status' => 'available',
                        'is_published' => true,
                    ]
                );
            } else {
                PartnerProfile::firstOrCreate(
                    ['user_id' => $user->id],
                    [
                        'organization_name' => $appRecord->organization_name ?: $appRecord->name,
                        'industry' => 'Technology & Professional Services',
                        'contact_email' => $appRecord->email,
                        'contact_phone' => $appRecord->phone,
                        'website_url' => $appRecord->website_or_portfolio,
                        'description' => $appRecord->message,
                        'is_published' => true,
                    ]
                );
            }

            $appRecord->update([
                'status' => 'approved',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'admin_notes' => $validated['admin_notes'] ?? $appRecord->admin_notes ?? 'Application approved and onboarding invitation token generated.',
            ]);

            $inviteResult = $this->invitationService->createAndSendInvitation($appRecord, $request->user());
            $inviteUrl = route('invitation.accept', ['token' => $inviteResult['plain_token']]);

            // Enforce collaboration capacity if application is collaborator
            if ($appRecord->type === 'collaborator') {
                $capacityClosed = $this->collaborationManager->checkAndEnforceCapacity($request->user()->id);
            }
        });

        if ($application->fresh()->status !== 'approved') {
            return back()->with('status', 'Application is already approved.');
        }

        $message = "Application approved! Invitation link generated: {$inviteUrl}";
        if ($capacityClosed) {
            $message .= " | Capacity reached: collaboration applications have been automatically closed.";
        }

        return redirect()->route('admin.applications.show', $application)
            ->with('status', $message);
    }

    public function underReview(Request $request, Application $application): RedirectResponse
    {
        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $application->update([
            'status' => 'under_review',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'admin_notes' => $validated['admin_notes'] ?? $application->admin_notes ?? 'Application marked under review.',
        ]);

        ActivityLog::log('application.under_review', $application);

        return redirect()->route('admin.applications.show', $application)
            ->with('status', 'Application marked as under review.');
    }

    public function reject(Request $request, Application $application): RedirectResponse
    {
        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $application->update([
            'status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'admin_notes' => $validated['admin_notes'] ?? 'Application declined after review.',
        ]);

        ActivityLog::log('application.rejected', $application);

        return redirect()->route('admin.applications.show', $application)
            ->with('status', 'Application marked as rejected.');
    }

    public function withdraw(Request $request, Application $application): RedirectResponse
    {
        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $application->update([
            'status' => 'withdrawn',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'admin_notes' => $validated['admin_notes'] ?? 'Application withdrawn.',
        ]);

        ActivityLog::log('application.withdrawn', $application);

        return redirect()->route('admin.applications.show', $application)
            ->with('status', 'Application marked as withdrawn.');
    }

    public function updateNotes(Request $request, Application $application): RedirectResponse
    {
        $validated = $request->validate([
            'admin_notes' => ['required', 'string', 'max:3000'],
        ]);

        $application->update([
            'admin_notes' => $validated['admin_notes'],
        ]);

        ActivityLog::log('application.notes_updated', $application);

        return redirect()->route('admin.applications.show', $application)
            ->with('status', 'Internal notes updated successfully.');
    }
}
