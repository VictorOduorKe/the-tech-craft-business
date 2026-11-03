<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(): View
    {
        $projects = Project::with(['client', 'services'])->orderBy('order_index')->get();

        return view('admin.projects.index', compact('projects'));
    }

    public function create(): View
    {
        $clients = Client::orderBy('company_name')->get();
        $services = Service::where('is_published', true)->orderBy('name')->get();

        return view('admin.projects.create', compact('clients', 'services'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'industry' => ['required', 'string', 'max:100'],
            'summary' => ['required', 'string', 'max:500'],
            'problem_statement' => ['nullable', 'string'],
            'solution_delivered' => ['nullable', 'string'],
            'technologies' => ['nullable', 'string'],
            'client_id' => ['nullable', 'exists:clients,id'],
            'status' => ['required', 'in:planned,in_progress,completed,archived'],
            'completion_date' => ['nullable', 'date'],
            'is_published' => ['boolean'],
            'order_index' => ['nullable', 'integer'],
            'services' => ['nullable', 'array'],
            'services.*' => ['exists:services,id'],
        ]);

        $slug = Str::slug($validated['name']);
        $originalSlug = $slug;
        $counter = 1;
        while (Project::where('slug', $slug)->exists()) {
            $slug = "{$originalSlug}-".$counter++;
        }

        $technologies = !empty($validated['technologies'])
            ? array_values(array_filter(array_map('trim', explode(',', $validated['technologies']))))
            : [];

        $project = Project::create([
            'client_id' => $validated['client_id'] ?? null,
            'name' => $validated['name'],
            'slug' => $slug,
            'industry' => $validated['industry'],
            'summary' => $validated['summary'],
            'problem_statement' => $validated['problem_statement'] ?? null,
            'solution_delivered' => $validated['solution_delivered'] ?? null,
            'technologies' => $technologies,
            'status' => $validated['status'],
            'completion_date' => $validated['completion_date'] ?? null,
            'is_published' => $request->boolean('is_published', true),
            'order_index' => $validated['order_index'] ?? 0,
        ]);

        if (!empty($validated['services'])) {
            $project->services()->sync($validated['services']);
        }

        ActivityLog::log('project.created', $project);

        return redirect()->route('admin.projects.index')->with('status', "Project '{$project->name}' created successfully!");
    }

    public function edit(Project $project): View
    {
        $clients = Client::orderBy('company_name')->get();
        $services = Service::where('is_published', true)->orderBy('name')->get();

        return view('admin.projects.edit', compact('project', 'clients', 'services'));
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'industry' => ['required', 'string', 'max:100'],
            'summary' => ['required', 'string', 'max:500'],
            'problem_statement' => ['nullable', 'string'],
            'solution_delivered' => ['nullable', 'string'],
            'technologies' => ['nullable', 'string'],
            'client_id' => ['nullable', 'exists:clients,id'],
            'status' => ['required', 'in:planned,in_progress,completed,archived'],
            'completion_date' => ['nullable', 'date'],
            'is_published' => ['boolean'],
            'order_index' => ['nullable', 'integer'],
            'services' => ['nullable', 'array'],
            'services.*' => ['exists:services,id'],
        ]);

        $technologies = !empty($validated['technologies'])
            ? array_values(array_filter(array_map('trim', explode(',', $validated['technologies']))))
            : [];

        $project->update([
            'client_id' => $validated['client_id'] ?? null,
            'name' => $validated['name'],
            'industry' => $validated['industry'],
            'summary' => $validated['summary'],
            'problem_statement' => $validated['problem_statement'] ?? null,
            'solution_delivered' => $validated['solution_delivered'] ?? null,
            'technologies' => $technologies,
            'status' => $validated['status'],
            'completion_date' => $validated['completion_date'] ?? null,
            'is_published' => $request->boolean('is_published', true),
            'order_index' => $validated['order_index'] ?? 0,
        ]);

        if (isset($validated['services'])) {
            $project->services()->sync($validated['services']);
        }

        ActivityLog::log('project.updated', $project);

        return redirect()->route('admin.projects.index')->with('status', "Project '{$project->name}' updated successfully!");
    }

    public function destroy(Project $project): RedirectResponse
    {
        $name = $project->name;
        $project->delete();

        ActivityLog::log('project.deleted', null, ['name' => $name]);

        return redirect()->route('admin.projects.index')->with('status', "Project '{$name}' deleted successfully.");
    }
}
