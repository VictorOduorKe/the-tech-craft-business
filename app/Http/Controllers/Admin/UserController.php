<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::latest();

        if ($request->filled('role')) {
            $query->where('role', $request->query('role'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(20)->withQueryString();

        $roles = UserRole::cases();
        $statuses = UserStatus::cases();

        return view('admin.users.index', compact('users', 'roles', 'statuses'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'in:super_admin,admin'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => bcrypt(Str::random(32)),
            'role' => UserRole::from($validated['role']),
            'status' => UserStatus::PENDING_INVITATION,
        ]);

        $token = $user->generateInvitationToken(7);

        ActivityLog::log('user.staff_invited', $user, [
            'role' => $validated['role'],
        ]);

        $inviteUrl = route('invitation.accept', $token);

        return redirect()->route('admin.users.index')
            ->with('status', "Staff member '{$user->name}' invited! Single-use activation link: {$inviteUrl}");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $currentUser = $request->user();

        // Prevent self-lockout
        if ($user->id === $currentUser->id && $request->input('status') === 'suspended') {
            return back()->withErrors(['status' => 'You cannot suspend your own administrative account.']);
        }

        $validated = $request->validate([
            'role' => ['required', 'in:super_admin,admin,collaborator,partner'],
            'status' => ['required', 'in:active,suspended,pending_invitation'],
        ]);

        $oldRole = $user->role->value;
        $oldStatus = $user->status->value;

        $user->update([
            'role' => UserRole::from($validated['role']),
            'status' => UserStatus::from($validated['status']),
        ]);

        ActivityLog::log('user.role_status_updated', $user, [
            'old_role' => $oldRole,
            'new_role' => $validated['role'],
            'old_status' => $oldStatus,
            'new_status' => $validated['status'],
        ]);

        return redirect()->route('admin.users.index')
            ->with('status', "User '{$user->name}' role and status updated successfully.");
    }
}
