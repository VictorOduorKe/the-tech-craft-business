<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProjectAssignmentController extends Controller
{
    public function store(Request $request, Project $project): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'role_in_project' => ['required', 'string', 'max:100'],
            'status' => ['required', 'in:active,invited,completed'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $assignment = ProjectAssignment::updateOrCreate(
            [
                'project_id' => $project->id,
                'user_id' => $validated['user_id'],
            ],
            [
                'role_in_project' => $validated['role_in_project'],
                'status' => $validated['status'],
                'assigned_at' => now(),
                'notes' => $validated['notes'] ?? null,
            ]
        );

        $assignedUser = User::find($validated['user_id']);

        ActivityLog::log('project.member_assigned', $project, [
            'user_id' => $assignedUser->id,
            'role' => $validated['role_in_project'],
        ]);

        return back()->with('status', "Assigned '{$assignedUser->name}' as {$validated['role_in_project']} on {$project->name}!");
    }

    public function destroy(Project $project, ProjectAssignment $assignment): RedirectResponse
    {
        if ($assignment->project_id !== $project->id) {
            abort(404);
        }

        $userName = $assignment->user ? $assignment->user->name : 'Member';
        $assignment->delete();

        ActivityLog::log('project.member_removed', $project, [
            'user_name' => $userName,
        ]);

        return back()->with('status', "Removed {$userName} from project assignments.");
    }
}
