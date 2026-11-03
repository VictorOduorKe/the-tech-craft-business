<?php

namespace App\Http\Controllers\Collaborator;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CollaboratorProfile;
use App\Models\Project;
use App\Models\ProjectUpdate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function dashboard(): View
    {
        $user = auth()->user();
        $profile = $user->collaboratorProfile ?? new CollaboratorProfile();
        $assignments = $user->projectAssignments()->with(['project.client'])->latest()->get();

        $stats = [
            'active_assignments' => $assignments->where('status', 'active')->count(),
            'total_assignments' => $assignments->count(),
            'profile_complete' => ! empty($profile->title) && ! empty($profile->skills),
        ];

        return view('collaborator.dashboard', compact('user', 'profile', 'assignments', 'stats'));
    }

    public function profile(): View
    {
        $user = auth()->user();
        $profile = $user->collaboratorProfile ?? new CollaboratorProfile();

        return view('collaborator.profile', compact('user', 'profile'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'years_of_experience' => ['required', 'integer', 'min:0'],
            'skills' => ['required', 'string'],
            'availability_status' => ['required', 'in:available,busy,not_available'],
            'portfolio_url' => ['nullable', 'url', 'max:255'],
            'github_url' => ['nullable', 'url', 'max:255'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
            'bio' => ['nullable', 'string', 'max:2000'],
        ]);

        $skills = array_values(array_filter(array_map('trim', explode(',', $validated['skills']))));

        CollaboratorProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'title' => $validated['title'],
                'years_of_experience' => $validated['years_of_experience'],
                'skills' => $skills,
                'availability_status' => $validated['availability_status'],
                'portfolio_url' => $validated['portfolio_url'] ?? null,
                'github_url' => $validated['github_url'] ?? null,
                'linkedin_url' => $validated['linkedin_url'] ?? null,
                'bio' => $validated['bio'] ?? null,
            ]
        );

        ActivityLog::log('collaborator.profile_self_updated', $user);

        return redirect()->route('collaborator.profile')
            ->with('status', 'Your collaborator profile and skills have been updated successfully!');
    }

    public function projects(): View
    {
        $user = auth()->user();
        $assignments = $user->projectAssignments()->with(['project.client', 'project.services'])->latest()->get();

        return view('collaborator.projects', compact('assignments'));
    }

    public function projectDetail(Project $project): View
    {
        $user = auth()->user();
        $assignment = $project->assignments()->where('user_id', $user->id)->first();

        if (! $assignment) {
            abort(403, 'Unauthorized access: You are not assigned to this project.');
        }

        $project->load(['client', 'services', 'updates.user', 'attachments']);

        return view('collaborator.project-detail', compact('project', 'assignment'));
    }

    public function storeProjectUpdate(Request $request, Project $project): RedirectResponse
    {
        $user = $request->user();
        $assignment = $project->assignments()->where('user_id', $user->id)->first();

        if (! $assignment) {
            abort(403, 'Unauthorized action: You cannot submit updates for unassigned projects.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'update_text' => ['required', 'string', 'max:5000'],
        ]);

        $update = ProjectUpdate::create([
            'project_id' => $project->id,
            'user_id' => $user->id,
            'title' => $validated['title'],
            'update_text' => $validated['update_text'],
        ]);

        ActivityLog::log('project.update_posted', $project, [
            'update_id' => $update->id,
            'role' => $assignment->role_in_project,
        ]);

        return redirect()->route('collaborator.projects.show', $project)
            ->with('status', 'Progress update successfully posted to project timeline!');
    }
}
