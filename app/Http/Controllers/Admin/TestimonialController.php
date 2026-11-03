<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TestimonialController extends Controller
{
    public function index(): View
    {
        $testimonials = Testimonial::orderBy('order_index')->get();

        return view('admin.testimonials.index', compact('testimonials'));
    }

    public function create(): View
    {
        return view('admin.testimonials.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_name' => ['required', 'string', 'max:255'],
            'client_title' => ['nullable', 'string', 'max:255'],
            'company' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'order_index' => ['nullable', 'integer'],
            'is_published' => ['boolean'],
        ]);

        $testimonial = Testimonial::create([
            'client_name' => $validated['client_name'],
            'client_title' => $validated['client_title'] ?? null,
            'company' => $validated['company'],
            'content' => $validated['content'],
            'rating' => (int) $validated['rating'],
            'order_index' => $validated['order_index'] ?? 0,
            'is_published' => $request->boolean('is_published', true),
        ]);

        ActivityLog::log('testimonial.created', $testimonial);

        return redirect()->route('admin.testimonials.index')
            ->with('status', "Testimonial from '{$testimonial->client_name}' created successfully!");
    }

    public function edit(Testimonial $testimonial): View
    {
        return view('admin.testimonials.edit', compact('testimonial'));
    }

    public function update(Request $request, Testimonial $testimonial): RedirectResponse
    {
        $validated = $request->validate([
            'client_name' => ['required', 'string', 'max:255'],
            'client_title' => ['nullable', 'string', 'max:255'],
            'company' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'order_index' => ['nullable', 'integer'],
            'is_published' => ['boolean'],
        ]);

        $testimonial->update([
            'client_name' => $validated['client_name'],
            'client_title' => $validated['client_title'] ?? null,
            'company' => $validated['company'],
            'content' => $validated['content'],
            'rating' => (int) $validated['rating'],
            'order_index' => $validated['order_index'] ?? 0,
            'is_published' => $request->boolean('is_published', true),
        ]);

        ActivityLog::log('testimonial.updated', $testimonial);

        return redirect()->route('admin.testimonials.index')
            ->with('status', "Testimonial from '{$testimonial->client_name}' updated successfully!");
    }

    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        $name = $testimonial->client_name;
        $testimonial->delete();

        ActivityLog::log('testimonial.deleted', null, ['client_name' => $name]);

        return redirect()->route('admin.testimonials.index')
            ->with('status', "Testimonial from '{$name}' deleted successfully.");
    }
}
