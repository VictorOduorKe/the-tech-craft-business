<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ManagedIcon;
use App\Models\ManagedLink;
use App\Services\IconCatalogue;
use App\Services\ManagedIconService;
use App\Services\ManagedLinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ManagedLinkController extends Controller
{
    public function __construct(
        protected ManagedLinkService $linkService,
        protected ManagedIconService $iconService
    ) {}

    /**
     * Display a listing of managed links with search and filtering.
     */
    public function index(Request $request): View
    {
        $filters = [
            'q' => $request->query('q'),
            'category' => $request->query('category'),
            'status' => $request->query('status'),
        ];

        $links = $this->linkService->getAll($filters);
        $categories = $this->linkService->getCategories();
        $icons = IconCatalogue::list();

        // Calculate quick summary metrics
        $metrics = [
            'total' => ManagedLink::count(),
            'active' => ManagedLink::where('is_active', true)->count(),
            'inactive' => ManagedLink::where('is_active', false)->count(),
            'categories_count' => count($categories),
        ];

        return view('admin.links.index', compact('links', 'categories', 'icons', 'filters', 'metrics'));
    }

    /**
     * Show the form for creating a new link.
     */
    public function create(): View
    {
        $categories = $this->linkService->getCategories();
        $icons = IconCatalogue::list();
        $managedIcons = $this->iconService->getActive();

        return view('admin.links.create', compact('categories', 'icons', 'managedIcons'));
    }

    /**
     * Store a newly created link in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateLink($request);

        $link = $this->linkService->create($validated, auth()->id());

        return redirect()->route('admin.links.index')
            ->with('status', "Link '{$link->name}' was successfully created!");
    }

    /**
     * Show the form for editing the specified link.
     */
    public function edit(ManagedLink $link): View
    {
        $categories = $this->linkService->getCategories();
        $icons = IconCatalogue::list();
        $managedIcons = $this->iconService->getActive();

        return view('admin.links.edit', compact('link', 'categories', 'icons', 'managedIcons'));
    }

    /**
     * Update the specified link in storage.
     */
    public function update(Request $request, ManagedLink $link): RedirectResponse
    {
        $validated = $this->validateLink($request, $link->id);

        $this->linkService->update($link, $validated, auth()->id());

        return redirect()->route('admin.links.index')
            ->with('status', "Link '{$link->name}' was updated successfully!");
    }

    /**
     * Remove the specified link from storage.
     */
    public function destroy(ManagedLink $link): RedirectResponse
    {
        $name = $link->name;
        $this->linkService->delete($link, auth()->id());

        return redirect()->route('admin.links.index')
            ->with('status', "Link '{$name}' has been permanently deleted.");
    }

    /**
     * Toggle the active status of a link.
     */
    public function toggle(ManagedLink $link): RedirectResponse
    {
        $updated = $this->linkService->toggleActive($link, auth()->id());
        $statusText = $updated->is_active ? 'activated and is now publicly visible' : 'deactivated and hidden from public view';

        return redirect()->route('admin.links.index')
            ->with('status', "Link '{$link->name}' has been {$statusText}.");
    }

    /**
     * Reorder links in bulk.
     */
    public function reorder(Request $request): RedirectResponse
    {
        $orders = $request->validate([
            'orders' => ['required', 'array'],
            'orders.*' => ['required', 'integer', 'min:0'],
        ])['orders'];

        $this->linkService->updateOrders($orders, auth()->id());

        return redirect()->route('admin.links.index')
            ->with('status', 'Link presentation display orders updated successfully.');
    }

    /**
     * Validate link payload with strict security and safe URI checking.
     *
     * @return array<string, mixed>
     */
    protected function validateLink(Request $request, ?int $ignoreId = null): array
    {
        // Custom URL validation rule for safe schemes
        $urlValidator = function ($attribute, $value, $fail) {
            if (!ManagedLinkService::isValidSafeUrl($value)) {
                $fail('The destination URL must use a secure protocol (https://, http://, mailto:, tel:) or be a root-relative path (e.g. /solutions). Dangerous protocols like javascript: or data: are strictly prohibited.');
            }
        };

        // Icon validation rule: accepts catalogue names or registered managed icon slugs/IDs
        $iconValidator = function ($attribute, $value, $fail) {
            if (!empty($value)) {
                $existsInCatalogue = in_array($value, IconCatalogue::list(), true);
                $existsInManaged = ManagedIcon::where('slug', $value)
                    ->orWhere('icon_identifier', $value)
                    ->orWhere('id', is_numeric($value) ? (int) $value : 0)
                    ->exists();

                if (!$existsInCatalogue && !$existsInManaged) {
                    $fail('The selected icon is invalid or does not exist in registered managed icons.');
                }
            }
        };

        $slugRule = ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9_-]+$/i'];
        if ($ignoreId) {
            $slugRule[] = Rule::unique('managed_links', 'slug')->ignore($ignoreId);
        } else {
            $slugRule[] = Rule::unique('managed_links', 'slug');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => $slugRule,
            'url' => ['required', 'string', 'max:2048', $urlValidator],
            'category' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9_-]+$/i'],
            'description' => ['nullable', 'string', 'max:500'],
            'icon' => ['nullable', 'string', $iconValidator],
            'display_label' => ['nullable', 'string', 'max:120'],
            'open_in_new_tab' => ['boolean'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $iconSlug = null;
        $iconId = null;
        if (!empty($validated['icon'])) {
            $managedIcon = $this->iconService->find($validated['icon']);
            if ($managedIcon) {
                $iconId = $managedIcon->id;
                $iconSlug = $managedIcon->slug;
            } else {
                $iconSlug = $validated['icon'];
            }
        }

        return array_merge($validated, [
            'icon' => $iconSlug,
            'icon_id' => $iconId,
            'open_in_new_tab' => $request->boolean('open_in_new_tab', false),
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => isset($validated['sort_order']) ? (int) $validated['sort_order'] : 0,
            'category' => strtolower(trim($validated['category'])),
        ]);
    }
}
