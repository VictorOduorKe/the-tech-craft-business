<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\ProjectImage;
use App\Services\ProjectImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ProjectImageController extends Controller
{
    public function __construct(
        protected ProjectImageService $imageService
    ) {}

    /**
     * Upload and attach new images to a project.
     */
    public function store(Request $request, Project $project): JsonResponse|RedirectResponse
    {
        $maxSizeKb = config('project_images.max_upload_size_kb', 10240);
        $maxImages = config('project_images.max_images_per_project', 20);

        $currentCount = $project->images()->count();
        if ($currentCount >= $maxImages) {
            $msg = "Project has reached the maximum allowed limit of {$maxImages} images.";
            return $request->wantsJson()
                ? response()->json(['message' => $msg], 422)
                : back()->withErrors(['images' => $msg]);
        }

        $request->validate([
            'image' => ['required_without:images', 'file', "max:{$maxSizeKb}"],
            'images.*' => ['file', "max:{$maxSizeKb}"],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'is_featured' => ['nullable', 'boolean'],
        ]);

        $uploadedImages = [];
        $files = $request->file('images') ?: ($request->file('image') ? [$request->file('image')] : []);

        foreach ($files as $file) {
            try {
                $projectImage = $this->imageService->processAndStore($file, $project, [
                    'alt_text' => $request->input('alt_text'),
                    'is_featured' => $request->boolean('is_featured'),
                ]);
                $uploadedImages[] = $projectImage;
            } catch (\Throwable $e) {
                Log::error("Failed uploading image for project {$project->id}: " . $e->getMessage());
                if ($request->wantsJson()) {
                    return response()->json(['message' => $e->getMessage()], 422);
                }
                return back()->withErrors(['images' => $e->getMessage()]);
            }
        }

        ActivityLog::log('project.images.uploaded', $project, [
            'count' => count($uploadedImages),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Image(s) uploaded and optimized successfully.',
                'images' => $uploadedImages,
            ]);
        }

        return back()->with('status', 'Image(s) uploaded and optimized successfully.');
    }

    /**
     * Update an existing image (alt text or file replacement).
     */
    public function update(Request $request, Project $project, ProjectImage $image): JsonResponse|RedirectResponse
    {
        if ($image->project_id !== $project->id) {
            abort(404, 'Image does not belong to this project.');
        }

        $maxSizeKb = config('project_images.max_upload_size_kb', 10240);

        $request->validate([
            'replacement_file' => ['nullable', 'file', "max:{$maxSizeKb}"],
            'alt_text' => ['nullable', 'string', 'max:255'],
        ]);

        if ($request->hasFile('replacement_file')) {
            $this->imageService->replaceImage(
                $image,
                $request->file('replacement_file'),
                $request->input('alt_text')
            );
        } elseif ($request->has('alt_text')) {
            $image->update(['alt_text' => $request->input('alt_text')]);
        }

        ActivityLog::log('project.image.updated', $project, ['image_id' => $image->id]);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Image updated successfully.',
                'image' => $image->fresh(),
            ]);
        }

        return back()->with('status', 'Image updated successfully.');
    }

    /**
     * Delete an individual image.
     */
    public function destroy(Request $request, Project $project, ProjectImage $image): JsonResponse|RedirectResponse
    {
        if ($image->project_id !== $project->id) {
            abort(404, 'Image does not belong to this project.');
        }

        $imageId = $image->id;
        $this->imageService->deleteImage($image);

        ActivityLog::log('project.image.deleted', $project, ['image_id' => $imageId]);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Image deleted successfully.',
            ]);
        }

        return back()->with('status', 'Image deleted successfully.');
    }

    /**
     * Set an image as the project featured image.
     */
    public function setFeatured(Request $request, Project $project, ProjectImage $image): JsonResponse|RedirectResponse
    {
        if ($image->project_id !== $project->id) {
            abort(404, 'Image does not belong to this project.');
        }

        $this->imageService->setFeaturedImage($project, $image);

        ActivityLog::log('project.image.featured', $project, ['image_id' => $image->id]);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Featured image updated successfully.',
            ]);
        }

        return back()->with('status', 'Featured image updated successfully.');
    }

    /**
     * Reorder images within a project gallery.
     */
    public function reorder(Request $request, Project $project): JsonResponse|RedirectResponse
    {
        $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer', 'exists:project_images,id'],
        ]);

        $this->imageService->reorderImages($project, $request->input('order'));

        ActivityLog::log('project.images.reordered', $project);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Gallery reordered successfully.',
            ]);
        }

        return back()->with('status', 'Gallery reordered successfully.');
    }
}
