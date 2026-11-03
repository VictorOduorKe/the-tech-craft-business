<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Inquiry;
use App\Models\InquiryNote;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class InquiryController extends Controller
{
    public function index(Request $request): View
    {
        $query = Inquiry::with(['service', 'assignedUser'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('organization', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $inquiries = $query->paginate(15)->withQueryString();

        $statusCounts = [
            'all' => Inquiry::count(),
            'new' => Inquiry::where('status', 'new')->count(),
            'under_review' => Inquiry::where('status', 'under_review')->count(),
            'contacted' => Inquiry::where('status', 'contacted')->count(),
            'in_discussion' => Inquiry::where('status', 'in_discussion')->count(),
            'proposal_sent' => Inquiry::where('status', 'proposal_sent')->count(),
            'converted' => Inquiry::where('status', 'converted')->count(),
            'closed' => Inquiry::where('status', 'closed')->count(),
        ];

        return view('admin.inquiries.index', compact('inquiries', 'statusCounts'));
    }

    public function show(Inquiry $inquiry): View
    {
        $inquiry->load(['service', 'assignedUser', 'notes.user', 'proposals']);

        $admins = User::whereIn('role', [UserRole::SUPER_ADMIN, UserRole::ADMIN])
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $statuses = [
            'new' => 'New / Inbound',
            'under_review' => 'Under Review',
            'contacted' => 'Client Contacted',
            'in_discussion' => 'In Discussion / Scoping',
            'proposal_sent' => 'Proposal Sent',
            'converted' => 'Converted to Project',
            'closed' => 'Closed / Inactive',
        ];

        return view('admin.inquiries.show', compact('inquiry', 'admins', 'statuses'));
    }

    public function updateStatus(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:new,under_review,contacted,in_discussion,proposal_sent,converted,closed'],
            'assigned_to' => ['nullable', 'exists:users,id'],
        ]);

        $oldStatus = $inquiry->status;
        $inquiry->update([
            'status' => $validated['status'],
            'assigned_to' => $validated['assigned_to'] ?? $inquiry->assigned_to,
        ]);

        ActivityLog::log('inquiry.status_updated', $inquiry, [
            'from' => $oldStatus,
            'to' => $validated['status'],
        ]);

        return redirect()->route('admin.inquiries.show', $inquiry)
            ->with('status', 'Inquiry status and assignment updated successfully!');
    }

    public function addNote(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['required', 'string', 'max:5000'],
        ]);

        $note = InquiryNote::create([
            'inquiry_id' => $inquiry->id,
            'user_id' => $request->user()->id,
            'note' => $validated['note'],
        ]);

        ActivityLog::log('inquiry.note_added', $inquiry, ['note_id' => $note->id]);

        return redirect()->route('admin.inquiries.show', $inquiry)
            ->with('status', 'Internal collaboration note added!');
    }

    public function convert(Request $request, Inquiry $inquiry): RedirectResponse
    {
        // 1. Locate or create Client
        $client = null;
        if (! empty($inquiry->organization)) {
            $client = Client::firstOrCreate(
                ['company_name' => $inquiry->organization],
                [
                    'contact_name' => $inquiry->name,
                    'email' => $inquiry->email,
                    'phone' => $inquiry->phone,
                    'is_active' => true,
                ]
            );
        } else {
            $client = Client::firstOrCreate(
                ['email' => $inquiry->email],
                [
                    'company_name' => $inquiry->name,
                    'contact_name' => $inquiry->name,
                    'phone' => $inquiry->phone,
                    'is_active' => true,
                ]
            );
        }

        // 2. Generate Project
        $baseName = $inquiry->organization
            ? "{$inquiry->organization} - Enterprise Engagement"
            : "{$inquiry->name} - Custom Project";
        $slug = Str::slug($baseName);
        $originalSlug = $slug;
        $counter = 1;
        while (Project::where('slug', $slug)->exists()) {
            $slug = "{$originalSlug}-".$counter++;
        }

        $project = Project::create([
            'client_id' => $client->id,
            'name' => $baseName,
            'slug' => $slug,
            'industry' => 'Enterprise Technology',
            'summary' => Str::limit($inquiry->description, 250),
            'problem_statement' => $inquiry->description,
            'solution_delivered' => 'Project initiated via converted inbound inquiry '.$inquiry->reference,
            'status' => 'planned',
            'is_published' => false,
            'order_index' => 0,
        ]);

        if ($inquiry->service_id) {
            $project->services()->sync([$inquiry->service_id]);
        }

        // 3. Update inquiry status
        $inquiry->update(['status' => 'converted']);

        ActivityLog::log('inquiry.converted_to_project', $inquiry, [
            'client_id' => $client->id,
            'project_id' => $project->id,
        ]);

        return redirect()->route('admin.projects.edit', $project)
            ->with('status', "Inquiry {$inquiry->reference} successfully converted to Client '{$client->company_name}' and Project '{$project->name}'!");
    }
}
