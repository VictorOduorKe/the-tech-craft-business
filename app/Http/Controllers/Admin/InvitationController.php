<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Invitation;
use App\Models\User;
use App\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvitationController extends Controller
{
    public function __construct(
        protected InvitationService $invitationService
    ) {}

    /**
     * Display approved applicants awaiting invitation and active/historical invitations.
     */
    public function index(Request $request): View
    {
        // 1. Approved applicants eligible for onboarding invitations
        $approvedAppsQuery = Application::where('status', 'approved')
            ->whereDoesntHave('invitations', function ($q) {
                $q->whereIn('status', [Invitation::STATUS_PENDING, Invitation::STATUS_ACCEPTED]);
            })
            ->latest('reviewed_at');

        if ($request->filled('app_category')) {
            $approvedAppsQuery->where('type', $request->query('app_category'));
        }

        $pendingApprovalApps = $approvedAppsQuery->get();

        // 2. Active & Historical Invitations Stream
        $invitationsQuery = Invitation::with(['application', 'user', 'sender'])
            ->latest('created_at');

        if ($request->filled('status')) {
            $invitationsQuery->where('status', $request->query('status'));
        }

        if ($request->filled('category')) {
            $invitationsQuery->where('category', $request->query('category'));
        }

        if ($request->filled('search')) {
            $invitationsQuery->search($request->query('search'));
        }

        $invitations = $invitationsQuery->paginate(20)->withQueryString();

        // 3. Stats for summary cards
        $stats = [
            'total_issued' => Invitation::count(),
            'pending' => Invitation::where('status', Invitation::STATUS_PENDING)->where('expires_at', '>', now())->count(),
            'accepted' => Invitation::where('status', Invitation::STATUS_ACCEPTED)->count(),
            'expired_revoked' => Invitation::whereIn('status', [Invitation::STATUS_EXPIRED, Invitation::STATUS_REVOKED])
                ->orWhere(function ($q) {
                    $q->where('status', Invitation::STATUS_PENDING)->where('expires_at', '<=', now());
                })->count(),
            'awaiting_onboarding' => $pendingApprovalApps->count(),
        ];

        return view('admin.invitations.index', compact(
            'pendingApprovalApps',
            'invitations',
            'stats'
        ));
    }

    /**
     * Send an account invitation to an individual approved applicant.
     */
    public function send(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'application_id' => ['required', 'exists:applications,id'],
        ]);

        $application = Application::findOrFail($validated['application_id']);

        try {
            $result = $this->invitationService->createAndSendInvitation($application, $request->user());
            return back()->with('status', $result['message']);
        } catch (\Throwable $e) {
            return back()->withErrors(['invitation' => $e->getMessage()]);
        }
    }

    /**
     * Send invitations in bulk to multiple selected approved applicants.
     */
    public function bulkSend(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'application_ids' => ['required', 'array', 'min:1'],
            'application_ids.*' => ['integer', 'exists:applications,id'],
        ]);

        $result = $this->invitationService->sendBulkInvitations($validated['application_ids'], $request->user());

        $message = "Successfully issued {$result['sent_count']} account invitations.";
        if ($result['failed_count'] > 0) {
            $message .= " ({$result['failed_count']} applications could not be processed).";
        }

        return back()->with('status', $message);
    }

    /**
     * Resend an invitation, invalidating the previous token.
     */
    public function resend(Invitation $invitation, Request $request): RedirectResponse
    {
        try {
            $this->invitationService->resendInvitation($invitation, $request->user());
            return back()->with('status', "Fresh invitation token generated and emailed to {$invitation->email}.");
        } catch (\Throwable $e) {
            return back()->withErrors(['invitation' => $e->getMessage()]);
        }
    }

    /**
     * Revoke a pending invitation.
     */
    public function revoke(Invitation $invitation, Request $request): RedirectResponse
    {
        $this->invitationService->revokeInvitation($invitation, $request->user());

        return back()->with('status', "Invitation for {$invitation->email} has been revoked.");
    }
}
