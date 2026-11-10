<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ManagedIcon;
use App\Services\IconCatalogue;
use App\Services\ManagedIconService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ManagedIconController extends Controller
{
    public function __construct(
        protected ManagedIconService $iconService
    ) {}

    /**
     * Display a listing of managed icons in a searchable, filterable gallery.
     */
    public function index(Request $request): View
    {
        $filters = [
            'q' => $request->query('q'),
            'category' => $request->query('category'),
            'source' => $request->query('source'),
            'status' => $request->query('status'),
        ];

        $icons = $this->iconService->getAll($filters);
        $categories = $this->iconService->getCategories();

        $metrics = [
            'total' => ManagedIcon::count(),
            'active' => ManagedIcon::where('is_active', true)->count(),
            'library' => ManagedIcon::where('source_type', ManagedIcon::SOURCE_LIBRARY)->count(),
            'custom' => ManagedIcon::where('source_type', ManagedIcon::SOURCE_CUSTOM_SVG)->count(),
        ];

        return view('admin.icons.index', compact('icons', 'categories', 'filters', 'metrics'));
    }

    /**
     * Show form for registering a new icon.
     */
    public function create(): View
    {
        $categories = $this->iconService->getCategories();
        $libraryIcons = IconCatalogue::list();

        return view('admin.icons.create', compact('categories', 'libraryIcons'));
    }

    /**
     * Store a newly registered icon in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $sourceType = $request->input('source_type', ManagedIcon::SOURCE_LIBRARY);

        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9_-]+$/i', 'unique:managed_icons,slug'],
            'source_type' => ['required', 'in:library,custom_svg'],
            'category' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9_-]+$/i'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];

        if ($sourceType === ManagedIcon::SOURCE_LIBRARY) {
            $rules['icon_identifier'] = ['required', 'string', 'in:' . implode(',', IconCatalogue::list())];
        } else {
            $rules['svg_file'] = ['nullable', 'file', 'mimes:svg,txt', 'max:64'];
            $rules['svg_markup'] = ['nullable', 'string', 'max:65536'];
            $rules['svg_content'] = ['nullable', 'string', 'max:65536'];
        }

        $validated = $request->validate($rules);

        $data = [
            'name' => $validated['name'],
            'slug' => $validated['slug'] ?? null,
            'source_type' => $sourceType,
            'category' => strtolower(trim($validated['category'])),
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => isset($validated['sort_order']) ? (int) $validated['sort_order'] : 0,
        ];

        try {
            if ($sourceType === ManagedIcon::SOURCE_LIBRARY) {
                $data['icon_identifier'] = $validated['icon_identifier'];
                $icon = $this->iconService->registerLibraryIcon($data, auth()->id());
            } else {
                $file = $request->file('svg_file');
                $markup = $request->input('svg_markup') ?? $request->input('svg_content');

                if (!$file && empty($markup)) {
                    return back()->withInput()->withErrors([
                        'svg_file' => 'Please provide an SVG file upload or paste SVG vector markup.'
                    ]);
                }

                $icon = $this->iconService->registerCustomSvg($data, $markup, $file, auth()->id());
            }

            return redirect()->route('admin.icons.index')
                ->with('status', "Icon '{$icon->name}' was successfully registered!");
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors([
                'svg_markup' => $e->getMessage()
            ]);
        }
    }

    /**
     * Show form for editing an existing icon.
     */
    public function edit(ManagedIcon $icon): View
    {
        $categories = $this->iconService->getCategories();
        $libraryIcons = IconCatalogue::list();

        return view('admin.icons.edit', compact('icon', 'categories', 'libraryIcons'));
    }

    /**
     * Update an existing icon in storage.
     */
    public function update(Request $request, ManagedIcon $icon): RedirectResponse
    {
        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9_-]+$/i', Rule::unique('managed_icons', 'slug')->ignore($icon->id)],
            'category' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9_-]+$/i'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];

        if ($icon->isCustomSvg()) {
            $rules['svg_file'] = ['nullable', 'file', 'mimes:svg,txt', 'max:64'];
            $rules['svg_markup'] = ['nullable', 'string', 'max:65536'];
        }

        $validated = $request->validate($rules);

        $data = [
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'category' => strtolower(trim($validated['category'])),
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => isset($validated['sort_order']) ? (int) $validated['sort_order'] : 0,
        ];

        try {
            $file = $request->file('svg_file');
            $markup = $request->input('svg_markup');

            $this->iconService->update($icon, $data, $markup, $file, auth()->id());

            return redirect()->route('admin.icons.index')
                ->with('status', "Icon '{$icon->name}' was successfully updated!");
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors([
                'svg_markup' => $e->getMessage()
            ]);
        }
    }

    /**
     * Remove an icon from storage.
     */
    public function destroy(ManagedIcon $icon): RedirectResponse
    {
        $result = $this->iconService->delete($icon, auth()->id());

        if (!$result['success']) {
            return redirect()->route('admin.icons.index')
                ->with('error', $result['message']);
        }

        return redirect()->route('admin.icons.index')
            ->with('status', $result['message']);
    }

    /**
     * Toggle active status.
     */
    public function toggle(ManagedIcon $icon): RedirectResponse
    {
        $updated = $this->iconService->toggleActive($icon, auth()->id());
        $statusText = $updated->is_active ? 'activated and is available for selection' : 'deactivated and hidden from new assignments';

        return redirect()->route('admin.icons.index')
            ->with('status', "Icon '{$icon->name}' has been {$statusText}.");
    }
}
