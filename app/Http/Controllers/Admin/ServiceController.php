<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Service;
use App\Services\IconCatalogue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(): View
    {
        $services = Service::orderBy('order_index')->get();

        return view('admin.services.index', compact('services'));
    }

    public function create(): View
    {
        $icons = IconCatalogue::list();
        $categories = [
            'Software Engineering',
            'Web Solutions',
            'ICT Infrastructure',
            'Cloud and Systems',
            'IT Consulting',
            'Technical Support',
        ];

        return view('admin.services.create', compact('icons', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'icon' => ['required', 'string', 'in:'.implode(',', IconCatalogue::list())],
            'summary' => ['required', 'string', 'max:500'],
            'description' => ['required', 'string'],
            'deliverables' => ['nullable', 'string'],
            'order_index' => ['nullable', 'integer'],
            'is_published' => ['boolean'],
        ]);

        $slug = Str::slug($validated['name']);
        $originalSlug = $slug;
        $counter = 1;
        while (Service::where('slug', $slug)->exists()) {
            $slug = "{$originalSlug}-".$counter++;
        }

        $deliverables = !empty($validated['deliverables'])
            ? array_values(array_filter(array_map('trim', explode("\n", $validated['deliverables']))))
            : [];

        $service = Service::create([
            'category' => $validated['category'],
            'name' => $validated['name'],
            'slug' => $slug,
            'icon' => $validated['icon'],
            'summary' => $validated['summary'],
            'description' => $validated['description'],
            'deliverables' => $deliverables,
            'order_index' => $validated['order_index'] ?? 0,
            'is_published' => $request->boolean('is_published', true),
        ]);

        ActivityLog::log('service.created', $service);

        return redirect()->route('admin.services.index')->with('status', "Service '{$service->name}' created successfully!");
    }

    public function edit(Service $service): View
    {
        $icons = IconCatalogue::list();
        $categories = [
            'Software Engineering',
            'Web Solutions',
            'ICT Infrastructure',
            'Cloud and Systems',
            'IT Consulting',
            'Technical Support',
        ];

        return view('admin.services.edit', compact('service', 'icons', 'categories'));
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'icon' => ['required', 'string', 'in:'.implode(',', IconCatalogue::list())],
            'summary' => ['required', 'string', 'max:500'],
            'description' => ['required', 'string'],
            'deliverables' => ['nullable', 'string'],
            'order_index' => ['nullable', 'integer'],
            'is_published' => ['boolean'],
        ]);

        $deliverables = !empty($validated['deliverables'])
            ? array_values(array_filter(array_map('trim', explode("\n", $validated['deliverables']))))
            : [];

        $service->update([
            'category' => $validated['category'],
            'name' => $validated['name'],
            'icon' => $validated['icon'],
            'summary' => $validated['summary'],
            'description' => $validated['description'],
            'deliverables' => $deliverables,
            'order_index' => $validated['order_index'] ?? 0,
            'is_published' => $request->boolean('is_published', true),
        ]);

        ActivityLog::log('service.updated', $service);

        return redirect()->route('admin.services.index')->with('status', "Service '{$service->name}' updated successfully!");
    }

    public function destroy(Service $service): RedirectResponse
    {
        $name = $service->name;
        $service->delete();

        ActivityLog::log('service.deleted', null, ['name' => $name]);

        return redirect()->route('admin.services.index')->with('status', "Service '{$name}' deleted successfully.");
    }
}
