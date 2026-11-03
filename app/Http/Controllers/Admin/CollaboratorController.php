<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CollaboratorProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CollaboratorController extends Controller
{
    public function index(): View
    {
        $collaborators = User::where('role', UserRole::COLLABORATOR)
            ->with(['collaboratorProfile', 'projectAssignments'])
            ->latest()
            ->paginate(15);

        return view('admin.collaborators.index', compact('collaborators'));
    }

    public function edit(User $collaborator): View
    {
        if ($collaborator->role !== UserRole::COLLABORATOR) {
            abort(404);
        }

        $profile = $collaborator->collaboratorProfile ?? new CollaboratorProfile();

        return view('admin.collaborators.edit', compact('collaborator', 'profile'));
    }

    public function update(Request $request, User $collaborator): RedirectResponse
    {
        if ($collaborator->role !== UserRole::COLLABORATOR) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'in:active,suspended,pending_invitation'],
            'title' => ['required', 'string', 'max:255'],
            'years_of_experience' => ['required', 'integer', 'min:0'],
            'skills' => ['nullable', 'string'],
            'portfolio_url' => ['nullable', 'url', 'max:255'],
            'github_url' => ['nullable', 'url', 'max:255'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
            'availability_status' => ['required', 'in:available,busy,not_available'],
            'bio' => ['nullable', 'string'],
            'is_published' => ['boolean'],
        ]);

        $collaborator->update([
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'status' => UserStatus::from($validated['status']),
        ]);

        $skills = ! empty($validated['skills'])
            ? array_values(array_filter(array_map('trim', explode(',', $validated['skills']))))
            : [];

        CollaboratorProfile::updateOrCreate(
            ['user_id' => $collaborator->id],
            [
                'title' => $validated['title'],
                'years_of_experience' => $validated['years_of_experience'],
                'skills' => $skills,
                'portfolio_url' => $validated['portfolio_url'] ?? null,
                'github_url' => $validated['github_url'] ?? null,
                'linkedin_url' => $validated['linkedin_url'] ?? null,
                'availability_status' => $validated['availability_status'],
                'bio' => $validated['bio'] ?? null,
                'is_published' => $request->boolean('is_published', true),
            ]
        );

        ActivityLog::log('collaborator.profile_updated', $collaborator);

        return redirect()->route('admin.collaborators.index')
            ->with('status', "Collaborator '{$collaborator->name}' profile updated successfully!");
    }
}
