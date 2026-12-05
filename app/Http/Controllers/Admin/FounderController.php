<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Founder;
use App\Services\IconCatalogue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FounderController extends Controller
{
    public function index(): View
    {
        $founders = Founder::withCount(['socialLinks', 'portfolioLinks'])
            ->orderBy('display_order')
            ->orderBy('id')
            ->paginate(15);

        $stats = [
            'total' => Founder::count(),
            'active' => Founder::where('is_active', true)->count(),
            'inactive' => Founder::where('is_active', false)->count(),
        ];

        return view('admin.founders.index', compact('founders', 'stats'));
    }

    public function create(): View
    {
        return view('admin.founders.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateFounder($request);

        $imagePath = null;
        if ($request->hasFile('profile_image')) {
            $imagePath = $request->file('profile_image')->store('founders', 'public');
        }

        $founder = Founder::create([
            'name' => $validated['name'],
            'role' => $validated['role'],
            'short_description' => $validated['short_description'],
            'phone'=>$validated['phone'],
            'profile_image' => $imagePath,
            'display_order' => $validated['display_order'] ?? 0,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->saveLinks($founder, $request);

        ActivityLog::log('founder.created', $founder, [
            'name' => $founder->name,
            'role' => $founder->role,
        ]);

        return redirect()->route('admin.founders.index')
            ->with('status', "Founder profile for {$founder->name} created successfully.");
    }

    public function edit(Founder $founder): View
    {
        $founder->load(['socialLinks', 'portfolioLinks']);

        return view('admin.founders.edit', compact('founder'));
    }

    public function update(Request $request, Founder $founder): RedirectResponse
    {
        $validated = $this->validateFounder($request, $founder->id);

        $imagePath = $founder->profile_image;

        if ($request->boolean('remove_image')) {
            if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = null;
        } elseif ($request->hasFile('profile_image')) {
            if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('profile_image')->store('founders', 'public');
        }

        $founder->update([
            'name' => $validated['name'],
            'role' => $validated['role'],
            'phone'=>$validated['phone'],
            'short_description' => $validated['short_description'],
            'profile_image' => $imagePath,
            'display_order' => $validated['display_order'] ?? 0,
            'is_active' => $request->boolean('is_active'),
        ]);

        // Re-sync links cleanly
        $founder->socialLinks()->delete();
        $founder->portfolioLinks()->delete();
        $this->saveLinks($founder, $request);

        ActivityLog::log('founder.updated', $founder, [
            'name' => $founder->name,
            'role' => $founder->role,
        ]);

        return redirect()->route('admin.founders.index')
            ->with('status', "Founder profile for {$founder->name} updated successfully.");
    }

    public function destroy(Founder $founder): RedirectResponse
    {
        $name = $founder->name;

        // Model deleting hook cleans up storage image
        $founder->delete();

        ActivityLog::log('founder.deleted', null, [
            'name' => $name,
        ]);

        return redirect()->route('admin.founders.index')
            ->with('status', "Founder profile for {$name} deleted successfully.");
    }

    public function toggleActive(Founder $founder): RedirectResponse
    {
        $newState = ! $founder->is_active;
        $founder->update(['is_active' => $newState]);

        ActivityLog::log('founder.toggled', $founder, [
            'is_active' => $newState,
        ]);

        $statusText = $newState ? 'activated and visible on the public About page' : 'deactivated and hidden from public view';

        return back()->with('status', "{$founder->name} has been {$statusText}.");
    }

    /**
     * Validate founder input and file uploads.
     */
    protected function validateFounder(Request $request, ?int $id = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'role' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:255'],
            'short_description' => ['required', 'string', 'max:3000'],
            'profile_image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'social_links' => ['nullable', 'array'],
            'social_links.*.platform_name' => ['nullable', 'string', 'max:100'],
            'social_links.*.profile_url' => ['nullable', 'url', 'max:500', 'regex:/^https?:\/\//i'],
            'social_links.*.icon_identifier' => ['nullable', 'string', 'max:100'],
            'social_links.*.accessible_label' => ['nullable', 'string', 'max:255'],
            'portfolio_links' => ['nullable', 'array'],
            'portfolio_links.*.title' => ['nullable', 'string', 'max:255'],
            'portfolio_links.*.url' => ['nullable', 'url', 'max:500', 'regex:/^https?:\/\//i'],
            'portfolio_links.*.description' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    /**
     * Persist social and portfolio links for a founder.
     */
    protected function saveLinks(Founder $founder, Request $request): void
    {
        if ($request->has('social_links') && is_array($request->input('social_links'))) {
            $order = 0;
            foreach ($request->input('social_links') as $link) {
                $platform = trim($link['platform_name'] ?? '');
                $url = trim($link['profile_url'] ?? '');

                if ($platform !== '' && $url !== '') {
                    $icon = trim($link['icon_identifier'] ?? '') ?: strtolower($platform);
                    $label = trim($link['accessible_label'] ?? '') ?: "{$founder->name}'s {$platform} Profile";

                    $founder->socialLinks()->create([
                        'platform_name' => $platform,
                        'profile_url' => $url,
                        'icon_identifier' => $icon,
                        'accessible_label' => $label,
                        'display_order' => $order++,
                    ]);
                }
            }
        }

        if ($request->has('portfolio_links') && is_array($request->input('portfolio_links'))) {
            $order = 0;
            foreach ($request->input('portfolio_links') as $link) {
                $title = trim($link['title'] ?? '');
                $url = trim($link['url'] ?? '');

                if ($title !== '' && $url !== '') {
                    $founder->portfolioLinks()->create([
                        'title' => $title,
                        'url' => $url,
                        'description' => trim($link['description'] ?? '') ?: null,
                        'display_order' => $order++,
                    ]);
                }
            }
        }
    }
}

