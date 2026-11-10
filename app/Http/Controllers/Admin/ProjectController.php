<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectImage;
use App\Models\Service;
use App\Services\ProjectImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(
        protected ProjectImageService $imageService
    ) {}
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
        $maxSizeKb = config('project_images.max_upload_size_kb', 10240);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'industry' => ['required', 'string', 'max:100'],
            'summary' => ['required', 'string', 'max:500'],
            'problem_statement' => ['nullable', 'string'],
            'solution_delivered' => ['nullable', 'string'],
            'technologies' => ['nullable', 'string'],
            'github_url' => [
                'nullable',
                'string',
                'max:2048',
                'url',
                'regex:/^https:\/\/(www\.)?github\.com\/.+/i',
            ],
            'live_url' => [
                'nullable',
                'string',
                'max:2048',
                'url',
                'regex:/^https?:\/\/.+/i',
            ],
            'client_id' => ['nullable', 'exists:clients,id'],
            'status' => ['required', 'in:planned,in_progress,completed,archived'],
            'completion_date' => ['nullable', 'date'],
            'is_published' => ['boolean'],
            'order_index' => ['nullable', 'integer'],
            'services' => ['nullable', 'array'],
            'services.*' => ['exists:services,id'],
            'images' => ['nullable', 'array'],
            'images.*' => ['file', "max:{$maxSizeKb}"],
            'images_alt' => ['nullable', 'array'],
            'featured_image_index' => ['nullable', 'integer'],
        ], [
            'github_url.regex' => 'The GitHub repository URL must be a valid GitHub URL (e.g. https://github.com/username/repository).',
            'github_url.url' => 'The GitHub repository URL must be a valid URL.',
            'live_url.regex' => 'The live project URL must use http or https.',
            'live_url.url' => 'The live project URL must be a valid URL.',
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
            'github_url' => $validated['github_url'] ?? null,
            'live_url' => $validated['live_url'] ?? null,
            'status' => $validated['status'],
            'completion_date' => $validated['completion_date'] ?? null,
            'is_published' => $request->boolean('is_published', true),
            'order_index' => $validated['order_index'] ?? 0,
        ]);

        if (!empty($validated['services'])) {
            $project->services()->sync($validated['services']);
        }

        // Process uploaded project images
        if ($request->hasFile('images')) {
            $featuredIdx = (int) $request->input('featured_image_index', 0);
            foreach ($request->file('images') as $idx => $file) {
                if ($file && $file->isValid()) {
                    try {
                        $alt = $request->input("images_alt.{$idx}");
                        $isFeatured = ($idx === $featuredIdx);
                        $this->imageService->processAndStore($file, $project, [
                            'alt_text' => $alt,
                            'is_featured' => $isFeatured,
                        ]);
                    } catch (\Throwable $e) {
                        Log::error("Failed to store image {$idx} during project create: " . $e->getMessage());
                    }
                }
            }
        }

        ActivityLog::log('project.created', $project);

        return redirect()->route('admin.projects.index')->with('status', "Project '{$project->name}' created successfully!");
    }

    public function edit(Project $project): View
    {
        $project->load(['images', 'featuredImage']);
        $clients = Client::orderBy('company_name')->get();
        $services = Service::where('is_published', true)->orderBy('name')->get();

        return view('admin.projects.edit', compact('project', 'clients', 'services'));
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $maxSizeKb = config('project_images.max_upload_size_kb', 10240);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'industry' => ['required', 'string', 'max:100'],
            'summary' => ['required', 'string', 'max:500'],
            'problem_statement' => ['nullable', 'string'],
            'solution_delivered' => ['nullable', 'string'],
            'technologies' => ['nullable', 'string'],
            'github_url' => [
                'nullable',
                'string',
                'max:2048',
                'url',
                'regex:/^https:\/\/(www\.)?github\.com\/.+/i',
            ],
            'live_url' => [
                'nullable',
                'string',
                'max:2048',
                'url',
                'regex:/^https?:\/\/.+/i',
            ],
            'client_id' => ['nullable', 'exists:clients,id'],
            'status' => ['required', 'in:planned,in_progress,completed,archived'],
            'completion_date' => ['nullable', 'date'],
            'is_published' => ['boolean'],
            'order_index' => ['nullable', 'integer'],
            'services' => ['nullable', 'array'],
            'services.*' => ['exists:services,id'],
            'images' => ['nullable', 'array'],
            'images.*' => ['file', "max:{$maxSizeKb}"],
            'images_alt' => ['nullable', 'array'],
            'featured_image_id' => ['nullable', 'integer'],
            'delete_images' => ['nullable', 'array'],
            'delete_images.*' => ['integer'],
            'existing_alt' => ['nullable', 'array'],
            'existing_sort_order' => ['nullable', 'array'],
            'replace_images' => ['nullable', 'array'],
            'replace_images.*' => ['file', "max:{$maxSizeKb}"],
        ], [
            'github_url.regex' => 'The GitHub repository URL must be a valid GitHub URL (e.g. https://github.com/username/repository).',
            'github_url.url' => 'The GitHub repository URL must be a valid URL.',
            'live_url.regex' => 'The live project URL must use http or https.',
            'live_url.url' => 'The live project URL must be a valid URL.',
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
            'github_url' => $validated['github_url'] ?? null,
            'live_url' => $validated['live_url'] ?? null,
            'status' => $validated['status'],
            'completion_date' => $validated['completion_date'] ?? null,
            'is_published' => $request->boolean('is_published', true),
            'order_index' => $validated['order_index'] ?? 0,
        ]);

        if (isset($validated['services'])) {
            $project->services()->sync($validated['services']);
        }

        // 1. Delete marked images
        if ($request->filled('delete_images')) {
            foreach ((array) $request->input('delete_images') as $delId) {
                $img = $project->images()->find($delId);
                if ($img) {
                    $this->imageService->deleteImage($img);
                }
            }
        }

        // 2. Replace marked images
        if ($request->hasFile('replace_images')) {
            foreach ($request->file('replace_images') as $imgId => $repFile) {
                $img = $project->images()->find($imgId);
                if ($img && $repFile && $repFile->isValid()) {
                    try {
                        $alt = $request->input("existing_alt.{$imgId}");
                        $this->imageService->replaceImage($img, $repFile, $alt);
                    } catch (\Throwable $e) {
                        Log::error("Failed replacing image {$imgId}: " . $e->getMessage());
                    }
                }
            }
        }

        // 3. Update existing images alt text and sort order
        if ($request->has('existing_alt')) {
            foreach ((array) $request->input('existing_alt') as $imgId => $alt) {
                $project->images()->where('id', $imgId)->update(['alt_text' => $alt]);
            }
        }
        if ($request->has('existing_sort_order')) {
            foreach ((array) $request->input('existing_sort_order') as $imgId => $order) {
                $project->images()->where('id', $imgId)->update(['sort_order' => (int) $order]);
            }
        }

        // 4. Upload any new images
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $idx => $file) {
                if ($file && $file->isValid()) {
                    try {
                        $alt = $request->input("images_alt.{$idx}");
                        $this->imageService->processAndStore($file, $project, [
                            'alt_text' => $alt,
                            'is_featured' => false,
                        ]);
                    } catch (\Throwable $e) {
                        Log::error("Failed adding new image during project update: " . $e->getMessage());
                    }
                }
            }
        }

        // 5. Update featured image
        if ($request->filled('featured_image_id')) {
            $featImg = $project->images()->find($request->input('featured_image_id'));
            if ($featImg) {
                $this->imageService->setFeaturedImage($project, $featImg);
            }
        } elseif (!$project->images()->where('is_featured', true)->exists()) {
            $first = $project->images()->orderBy('sort_order')->orderBy('id')->first();
            if ($first) {
                $first->update(['is_featured' => true]);
            }
        }

        ActivityLog::log('project.updated', $project);

        return redirect()->route('admin.projects.index')->with('status', "Project '{$project->name}' updated successfully!");
    }

    public function destroy(Project $project): RedirectResponse
    {
        $name = $project->name;
        $this->imageService->deleteProjectImages($project);
        $project->delete();

        ActivityLog::log('project.deleted', null, ['name' => $name]);

        return redirect()->route('admin.projects.index')->with('status', "Project '{$name}' deleted successfully.");
    }
}
