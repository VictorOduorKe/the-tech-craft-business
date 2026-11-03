<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PartnerProfile;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function dashboard(): View
    {
        $user = auth()->user();
        $profile = $user->partnerProfile ?? new PartnerProfile();
        $assignments = $user->projectAssignments()->with(['project.client'])->latest()->get();

        $stats = [
            'active_projects' => $assignments->where('status', 'active')->count(),
            'total_initiatives' => $assignments->count(),
            'profile_complete' => ! empty($profile->organization_name) && ! empty($profile->industry),
        ];

        return view('partner.dashboard', compact('user', 'profile', 'assignments', 'stats'));
    }

    public function profile(): View
    {
        $user = auth()->user();
        $profile = $user->partnerProfile ?? new PartnerProfile();

        return view('partner.profile', compact('user', 'profile'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'organization_name' => ['required', 'string', 'max:255'],
            'registration_number' => ['nullable', 'string', 'max:100'],
            'industry' => ['required', 'string', 'max:100'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:3000'],
        ]);

        PartnerProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'organization_name' => $validated['organization_name'],
                'registration_number' => $validated['registration_number'] ?? null,
                'industry' => $validated['industry'],
                'website_url' => $validated['website_url'] ?? null,
                'contact_email' => $validated['contact_email'],
                'contact_phone' => $validated['contact_phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'city' => $validated['city'] ?? null,
                'country' => $validated['country'] ?? null,
                'description' => $validated['description'] ?? null,
            ]
        );

        ActivityLog::log('partner.profile_self_updated', $user);

        return redirect()->route('partner.profile')
            ->with('status', 'Your partner organization profile has been successfully updated!');
    }

    public function projects(): View
    {
        $user = auth()->user();
        $assignments = $user->projectAssignments()->with(['project.client', 'project.services'])->latest()->get();

        return view('partner.projects', compact('assignments'));
    }

    public function projectDetail(Project $project): View
    {
        $user = auth()->user();
        $assignment = $project->assignments()->where('user_id', $user->id)->first();

        if (! $assignment) {
            abort(403, 'Unauthorized access: You are not assigned to this joint initiative.');
        }

        $project->load(['client', 'services', 'updates.user', 'attachments']);

        return view('partner.project-detail', compact('project', 'assignment'));
    }
}
