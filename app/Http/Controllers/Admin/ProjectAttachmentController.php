<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\ProjectAttachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProjectAttachmentController extends Controller
{
    public function store(Request $request, Project $project): RedirectResponse
    {
        $user = $request->user();

        // Check if admin or assigned to project
        $isAssigned = $project->assignments()->where('user_id', $user->id)->exists();
        if (! $user->isAdmin() && ! $isAssigned) {
            abort(403, 'Unauthorized: Cannot upload attachments to unassigned project.');
        }

        $request->validate([
            'attachment' => ['required', 'file', 'max:20480', 'mimes:pdf,doc,docx,zip,png,jpg,jpeg'],
            'is_private' => ['boolean'],
        ]);

        $file = $request->file('attachment');
        $fileName = $file->getClientOriginalName();
        $mimeType = $file->getClientMimeType() ?: 'application/octet-stream';
        $fileSize = $file->getSize();

        $path = $file->store("projects/{$project->id}/attachments", 'local');

        $attachment = ProjectAttachment::create([
            'project_id' => $project->id,
            'user_id' => $user->id,
            'file_name' => $fileName,
            'file_path' => $path,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'is_private' => $request->boolean('is_private', true),
        ]);

        ActivityLog::log('project.attachment_uploaded', $project, [
            'attachment_id' => $attachment->id,
            'file_name' => $fileName,
        ]);

        return back()->with('status', "Document '{$fileName}' uploaded successfully!");
    }

    public function download(Project $project, ProjectAttachment $attachment): BinaryFileResponse
    {
        $user = auth()->user();

        // Check if admin or assigned to project
        $isAssigned = $project->assignments()->where('user_id', $user->id)->exists();
        if (! $user->isAdmin() && ! $isAssigned) {
            abort(403, 'Unauthorized access to project attachment.');
        }

        if ($attachment->project_id !== $project->id) {
            abort(404);
        }

        $fullPath = Storage::disk('local')->path($attachment->file_path);
        if (! file_exists($fullPath)) {
            abort(404, 'File not found on secure storage.');
        }

        ActivityLog::log('project.attachment_downloaded', $project, [
            'attachment_id' => $attachment->id,
            'file_name' => $attachment->file_name,
        ]);

        return response()->download($fullPath, $attachment->file_name, [
            'Content-Type' => $attachment->mime_type,
        ]);
    }

    public function destroy(Project $project, ProjectAttachment $attachment): RedirectResponse
    {
        $user = auth()->user();

        if (! $user->isAdmin()) {
            abort(403, 'Only administrators can delete project documents.');
        }

        if ($attachment->project_id !== $project->id) {
            abort(404);
        }

        Storage::disk('local')->delete($attachment->file_path);
        $fileName = $attachment->file_name;
        $attachment->delete();

        ActivityLog::log('project.attachment_deleted', $project, [
            'file_name' => $fileName,
        ]);

        return back()->with('status', "Document '{$fileName}' removed.");
    }
}
