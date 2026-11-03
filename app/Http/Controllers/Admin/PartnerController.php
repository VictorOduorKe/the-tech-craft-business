<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PartnerProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartnerController extends Controller
{
    public function index(): View
    {
        $partners = User::where('role', UserRole::PARTNER)
            ->with(['partnerProfile', 'projectAssignments'])
            ->latest()
            ->paginate(15);

        return view('admin.partners.index', compact('partners'));
    }

    public function edit(User $partner): View
    {
        if ($partner->role !== UserRole::PARTNER) {
            abort(404);
        }

        $profile = $partner->partnerProfile ?? new PartnerProfile();

        return view('admin.partners.edit', compact('partner', 'profile'));
    }

    public function update(Request $request, User $partner): RedirectResponse
    {
        if ($partner->role !== UserRole::PARTNER) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'in:active,suspended,pending_invitation'],
            'organization_name' => ['required', 'string', 'max:255'],
            'registration_number' => ['nullable', 'string', 'max:100'],
            'industry' => ['required', 'string', 'max:100'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'is_published' => ['boolean'],
        ]);

        $partner->update([
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'status' => UserStatus::from($validated['status']),
        ]);

        PartnerProfile::updateOrCreate(
            ['user_id' => $partner->id],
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
                'is_published' => $request->boolean('is_published', true),
            ]
        );

        ActivityLog::log('partner.profile_updated', $partner);

        return redirect()->route('admin.partners.index')
            ->with('status', "Partner '{$partner->name}' profile updated successfully!");
    }
}
