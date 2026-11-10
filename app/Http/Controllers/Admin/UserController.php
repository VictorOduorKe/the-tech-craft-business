<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Mail\AccountBlockedMail;
use App\Mail\AccountUnblockedMail;
use App\Mail\AdminPasswordResetMail;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Centralized User Directory with Server-Side Search, Filters, and Statistics.
     */
    public function index(Request $request): View
    {
        $query = User::withTrashed()->latest('created_at');

        // Role filter
        if ($request->filled('role')) {
            $query->where('role', $request->query('role'));
        }

        // Account status filter
        if ($request->filled('status')) {
            if ($request->query('status') === 'deleted') {
                $query->onlyTrashed();
            } elseif ($request->query('status') === 'blocked') {
                $query->where(function ($q) {
                    $q->where('status', UserStatus::BLOCKED)
                        ->orWhere('status', UserStatus::SUSPENDED);
                });
            } else {
                $query->where('status', $request->query('status'));
            }
        }

        // Email verification filter
        if ($request->filled('verified')) {
            if ($request->query('verified') === 'verified') {
                $query->whereNotNull('email_verified_at');
            } elseif ($request->query('verified') === 'unverified') {
                $query->whereNull('email_verified_at');
            }
        }

        // Search by name or email
        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(20)->withQueryString();

        // Account statistics
        $stats = [
            'total_users' => User::count(),
            'active_users' => User::where('status', UserStatus::ACTIVE)->count(),
            'blocked_users' => User::whereIn('status', [UserStatus::BLOCKED, UserStatus::SUSPENDED])->count(),
            'pending_invitation' => User::where('status', UserStatus::PENDING_INVITATION)->count(),
            'administrators' => User::whereIn('role', [UserRole::SUPER_ADMIN, UserRole::ADMIN])->count(),
            'collaborators' => User::where('role', UserRole::COLLABORATOR)->count(),
            'partners' => User::where('role', UserRole::PARTNER)->count(),
            'volunteers' => User::where('role', UserRole::VOLUNTEER)->count(),
        ];

        $roles = UserRole::cases();
        $statuses = UserStatus::cases();

        return view('admin.users.index', compact('users', 'stats', 'roles', 'statuses'));
    }

    /**
     * Dedicated User Detail Page.
     */
    public function show(User $user): View
    {
        $user->load([
            'collaboratorProfile',
            'partnerProfile',
            'blockedByAdmin',
        ]);

        // Related applications submitted with this email
        $applications = Application::where('email', $user->email)->latest()->get();

        // Historical invitations for this user's email
        $invitations = Invitation::where('email', $user->email)->latest('created_at')->get();

        // Recent activity stream for this specific user
        $activities = ActivityLog::where('user_id', $user->id)
            ->latest('created_at')
            ->limit(15)
            ->get();

        return view('admin.users.show', compact('user', 'applications', 'invitations', 'activities'));
    }

    /**
     * Dedicated Edit User Role & Permissions Page.
     */
    public function edit(User $user): View
    {
        $roles = UserRole::cases();
        $statuses = UserStatus::cases();

        return view('admin.users.edit', compact('user', 'roles', 'statuses'));
    }

    /**
     * Create / Invite a Staff Member.
     */
    public function store(Request $request): RedirectResponse
    {
        $currentUser = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'in:super_admin,admin'],
        ]);

        // Prevent non-super-admins from issuing Super Admin invitations
        if ($validated['role'] === 'super_admin' && ! $currentUser->isSuperAdmin()) {
            return back()->withErrors(['role' => 'Only Super Administrators can create Super Administrator accounts.']);
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make(Str::random(32)),
            'role' => UserRole::from($validated['role']),
            'status' => UserStatus::PENDING_INVITATION,
        ]);

        $plainToken = Invitation::generatePlainToken();
        $tokenHash = Invitation::hashToken($plainToken);

        $invitation = Invitation::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'category' => Invitation::CATEGORY_STAFF,
            'token_hash' => $tokenHash,
            'status' => Invitation::STATUS_PENDING,
            'invited_by' => $currentUser->id,
            'expires_at' => now()->addHours(72),
        ]);

        try {
            Mail::to($user->email)->send(new \App\Mail\AccountInvitationMail($invitation, $plainToken));
        } catch (\Throwable $e) {
            // Log mail delivery failure
        }

        ActivityLog::record([
            'user_id' => $currentUser->id,
            'event_type' => ActivityLog::EVENT_CREATE,
            'module' => ActivityLog::MODULE_USERS,
            'description' => "Platform staff invitation issued for '{$user->name}' <{$user->email}> [{$user->role->label()}]",
            'status' => 'success',
            'metadata' => [
                'target_user_id' => $user->id,
                'role' => $user->role->value,
            ],
        ]);

        $inviteUrl = route('invitation.accept', ['token' => $plainToken]);

        return redirect()->route('admin.users.index')
            ->with('status', "Staff member '{$user->name}' invited successfully! Activation link: {$inviteUrl}");
    }

    /**
     * Update User Role and Status.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $currentUser = $request->user();

        // 1. Protection: Ordinary operators/admins cannot manage Super Admin accounts
        if ($user->isSuperAdmin() && ! $currentUser->isSuperAdmin()) {
            return back()->withErrors(['role' => 'Only Super Administrators can manage Super Administrator accounts.']);
        }

        // 2. Protection: Ordinary admins cannot elevate anyone to Super Admin
        if ($request->input('role') === 'super_admin' && ! $currentUser->isSuperAdmin()) {
            return back()->withErrors(['role' => 'Only Super Administrators can elevate accounts to Super Administrator.']);
        }

        // 3. Protection: Users cannot change their own role
        if ($user->id === $currentUser->id && $request->input('role') !== $user->role->value) {
            return back()->withErrors(['role' => 'You cannot change your own administrative role.']);
        }

        // 4. Protection: Prevent demoting the final Super Admin
        if ($user->isSuperAdmin() && $request->input('role') !== 'super_admin' && $this->isFinalSuperAdmin($user)) {
            return back()->withErrors(['role' => 'Cannot demote the final active Super Administrator. Promote another administrator first.']);
        }

        // 5. Protection: Prevent self-lockout / suspension
        if ($user->id === $currentUser->id && in_array($request->input('status'), ['suspended', 'blocked'], true)) {
            return back()->withErrors(['status' => 'You cannot block or suspend your own account.']);
        }

        $validated = $request->validate([
            'role' => ['required', 'in:super_admin,admin,collaborator,partner,volunteer'],
            'status' => ['required', 'in:active,suspended,blocked,pending_invitation'],
        ]);

        $oldRole = $user->role->value;
        $oldStatus = $user->status->value;

        $user->update([
            'role' => UserRole::from($validated['role']),
            'status' => UserStatus::from($validated['status']),
        ]);

        ActivityLog::record([
            'user_id' => $currentUser->id,
            'event_type' => ActivityLog::EVENT_UPDATE,
            'module' => ActivityLog::MODULE_USERS,
            'description' => "Updated role/status for user '{$user->name}' [{$oldRole} -> {$validated['role']}, {$oldStatus} -> {$validated['status']}]",
            'status' => 'success',
            'metadata' => [
                'target_user_id' => $user->id,
                'old_role' => $oldRole,
                'new_role' => $validated['role'],
                'old_status' => $oldStatus,
                'new_status' => $validated['status'],
            ],
        ]);

        return redirect()->route('admin.users.show', $user)
            ->with('status', "User '{$user->name}' role and status updated successfully.");
    }

    /**
     * Activate an inactive or pending user account.
     */
    public function activate(User $user, Request $request): RedirectResponse
    {
        $currentUser = $request->user();

        if (! $currentUser->isSuperAdmin()) {
            abort(403, 'Only Super Administrators can activate accounts.');
        }

        $user->update([
            'status' => UserStatus::ACTIVE,
            'blocked_at' => null,
            'blocked_by' => null,
            'blocked_reason' => null,
        ]);

        ActivityLog::record([
            'user_id' => $currentUser->id,
            'event_type' => ActivityLog::EVENT_UPDATE,
            'module' => ActivityLog::MODULE_USERS,
            'description' => "Super Admin manually activated user account '{$user->name}' <{$user->email}>",
            'status' => 'success',
            'metadata' => ['target_user_id' => $user->id],
        ]);

        return back()->with('status', "Account for '{$user->name}' has been activated.");
    }

    /**
     * Block an account with reason and session invalidation.
     */
    public function block(User $user, Request $request): RedirectResponse
    {
        $currentUser = $request->user();

        if (! $currentUser->isSuperAdmin()) {
            abort(403, 'Only Super Administrators can block user accounts.');
        }

        // Protection: Cannot block yourself
        if ($user->id === $currentUser->id) {
            return back()->withErrors(['block' => 'You cannot block your own administrative account.']);
        }

        // Protection: Cannot block the final active Super Admin
        if ($this->isFinalSuperAdmin($user)) {
            return back()->withErrors(['block' => 'Cannot block the final active Super Administrator on the platform.']);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $user->block($currentUser, $validated['reason']);

        // Send email notice to the user
        try {
            Mail::to($user->email)->send(new AccountBlockedMail($user, $validated['reason']));
        } catch (\Throwable $e) {
            // Log delivery failure
        }

        ActivityLog::record([
            'user_id' => $currentUser->id,
            'event_type' => ActivityLog::EVENT_UPDATE,
            'module' => ActivityLog::MODULE_USERS,
            'description' => "Blocked user account '{$user->name}' <{$user->email}>. Reason: {$validated['reason']}",
            'status' => 'success',
            'metadata' => [
                'target_user_id' => $user->id,
                'reason' => $validated['reason'],
            ],
        ]);

        return back()->with('status', "Account '{$user->name}' has been blocked and active sessions revoked.");
    }

    /**
     * Unblock an account.
     */
    public function unblock(User $user, Request $request): RedirectResponse
    {
        $currentUser = $request->user();

        if (! $currentUser->isSuperAdmin()) {
            abort(403, 'Only Super Administrators can unblock user accounts.');
        }

        $user->unblock();

        // Send confirmation email to user
        try {
            Mail::to($user->email)->send(new AccountUnblockedMail($user));
        } catch (\Throwable $e) {
            // Log delivery failure
        }

        ActivityLog::record([
            'user_id' => $currentUser->id,
            'event_type' => ActivityLog::EVENT_UPDATE,
            'module' => ActivityLog::MODULE_USERS,
            'description' => "Unblocked user account '{$user->name}' <{$user->email}>",
            'status' => 'success',
            'metadata' => ['target_user_id' => $user->id],
        ]);

        return back()->with('status', "Account '{$user->name}' has been restored and unblocked.");
    }

    /**
     * Super Admin initiated password reset.
     */
    public function resetPassword(User $user, Request $request): RedirectResponse
    {
        $currentUser = $request->user();

        if (! $currentUser->isSuperAdmin()) {
            abort(403, 'Only Super Administrators can initiate password resets for other accounts.');
        }

        // Cannot reset blocked accounts until unblocked
        if ($user->isBlocked()) {
            return back()->withErrors(['reset' => 'Cannot initiate a password reset for a blocked account. Unblock the account first.']);
        }

        // Generate token and email reset link
        $token = Password::broker()->createToken($user);

        try {
            Mail::to($user->email)->send(new AdminPasswordResetMail($user, $token, config('auth.passwords.users.expire', 60)));
        } catch (\Throwable $e) {
            return back()->withErrors(['reset' => 'Failed to dispatch password reset email: ' . $e->getMessage()]);
        }

        ActivityLog::record([
            'user_id' => $currentUser->id,
            'event_type' => ActivityLog::EVENT_PASSWORD_RESET,
            'module' => ActivityLog::MODULE_USERS,
            'description' => "Super Admin initiated password reset for '{$user->name}' <{$user->email}>",
            'status' => 'success',
            'metadata' => ['target_user_id' => $user->id],
        ]);

        return back()->with('status', "Secure password reset link has been dispatched to {$user->email}.");
    }

    /**
     * Soft delete an account.
     */
    public function destroy(User $user, Request $request): RedirectResponse
    {
        $currentUser = $request->user();

        if (! $currentUser->isSuperAdmin()) {
            abort(403, 'Only Super Administrators can delete user accounts.');
        }

        // Protection: Cannot delete yourself
        if ($user->id === $currentUser->id) {
            return back()->withErrors(['delete' => 'You cannot delete your own administrative account.']);
        }

        // Protection: Cannot delete the final active Super Admin
        if ($this->isFinalSuperAdmin($user)) {
            return back()->withErrors(['delete' => 'Cannot delete the final active Super Administrator on the platform.']);
        }

        $userName = $user->name;
        $userEmail = $user->email;

        $user->delete();

        ActivityLog::record([
            'user_id' => $currentUser->id,
            'event_type' => ActivityLog::EVENT_DELETE,
            'module' => ActivityLog::MODULE_USERS,
            'description' => "Soft-deleted user account '{$userName}' <{$userEmail}>",
            'status' => 'success',
            'metadata' => ['target_user_id' => $user->id],
        ]);

        return redirect()->route('admin.users.index')
            ->with('status', "User '{$userName}' has been deleted.");
    }

    /**
     * Restore a soft-deleted account.
     */
    public function restore(int $id, Request $request): RedirectResponse
    {
        $currentUser = $request->user();

        if (! $currentUser->isSuperAdmin()) {
            abort(403, 'Only Super Administrators can restore deleted accounts.');
        }

        $user = User::withTrashed()->findOrFail($id);
        $user->restore();

        ActivityLog::record([
            'user_id' => $currentUser->id,
            'event_type' => ActivityLog::EVENT_UPDATE,
            'module' => ActivityLog::MODULE_USERS,
            'description' => "Restored soft-deleted user account '{$user->name}' <{$user->email}>",
            'status' => 'success',
            'metadata' => ['target_user_id' => $user->id],
        ]);

        return back()->with('status', "User '{$user->name}' has been restored successfully.");
    }

    /**
     * Determine if a user is the final remaining active Super Admin.
     */
    protected function isFinalSuperAdmin(User $user): bool
    {
        if ($user->role !== UserRole::SUPER_ADMIN) {
            return false;
        }

        $activeSuperAdmins = User::where('role', UserRole::SUPER_ADMIN)
            ->where('status', UserStatus::ACTIVE)
            ->whereNull('deleted_at')
            ->where('id', '!=', $user->id)
            ->count();

        return $activeSuperAdmins === 0;
    }
}
