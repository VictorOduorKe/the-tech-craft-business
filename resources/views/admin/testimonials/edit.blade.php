@extends('layouts.admin')

@section('title', 'Edit Testimonial - ' . $testimonial->client_name)

@section('content')
<x-admin.edit-header
  :title="'Edit Testimonial: ' . $testimonial->client_name"
  subtitle="Update client executive quote, attribution details, rating assessment, and website publication status."
  :breadcrumbs="[
    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
    ['label' => 'Client Testimonials', 'url' => route('admin.testimonials.index')],
    ['label' => $testimonial->client_name],
    ['label' => 'Edit'],
  ]"
  :back-url="route('admin.testimonials.index')"
  back-label="Back to Testimonials"
/>

<div class="content-panel edit-page-panel">
  <div class="panel-body">
    @if ($errors->any())
      <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 1rem 1.25rem; margin-bottom: 2rem; color: #991b1b;">
        <strong style="display: block; margin-bottom: 0.5rem; font-size: 0.95rem;">Please correct the errors below:</strong>
        <ul style="margin: 0; padding-left: 1.25rem; font-size: 0.9rem;">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <form method="POST" action="{{ route('admin.testimonials.update', $testimonial) }}">
      @csrf
      @method('PUT')

      {{-- Section 1: Client Attribution --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">
          <x-icon name="person" class="ui-icon" style="color: var(--navy-primary);" />
          <span>1. Client Identity & Attribution</span>
        </h3>
        <p class="edit-form-section__subtitle">
          Individual spokesperson name, executive title, client enterprise, and evaluation score.
        </p>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="client_name">Client Name <span class="required-indicator">*</span></label>
            <input type="text" id="client_name" name="client_name" class="form-input @error('client_name') form-input--error @enderror" value="{{ old('client_name', $testimonial->client_name) }}" required />
            @error('client_name')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label class="form-label" for="client_title">Client Title / Role</label>
            <input type="text" id="client_title" name="client_title" class="form-input @error('client_title') form-input--error @enderror" value="{{ old('client_title', $testimonial->client_title) }}" placeholder="e.g. Chief Technology Officer, VP of Product" />
            @error('client_title')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>
        </div>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="company">Company / Organization <span class="required-indicator">*</span></label>
            <input type="text" id="company" name="company" class="form-input @error('company') form-input--error @enderror" value="{{ old('company', $testimonial->company) }}" required />
            @error('company')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label class="form-label" for="rating">Rating <span class="required-indicator">*</span></label>
            <select id="rating" name="rating" class="form-input @error('rating') form-input--error @enderror" required>
              <option value="5" {{ old('rating', $testimonial->rating) == 5 ? 'selected' : '' }}>5 Stars - Exceptional</option>
              <option value="4" {{ old('rating', $testimonial->rating) == 4 ? 'selected' : '' }}>4 Stars - Highly Satisfied</option>
              <option value="3" {{ old('rating', $testimonial->rating) == 3 ? 'selected' : '' }}>3 Stars - Satisfied</option>
              <option value="2" {{ old('rating', $testimonial->rating) == 2 ? 'selected' : '' }}>2 Stars - Fair</option>
              <option value="1" {{ old('rating', $testimonial->rating) == 1 ? 'selected' : '' }}>1 Star - Poor</option>
            </select>
            @error('rating')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>
        </div>
      </div>

      {{-- Section 2: Endorsement Content --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">
          <x-icon name="comment" class="ui-icon" style="color: var(--navy-primary);" />
          <span>2. Endorsement Quote</span>
        </h3>
        <p class="edit-form-section__subtitle">
          Exact testimonial text detailing results, delivery speed, and engineering quality.
        </p>

        <div class="form-group">
          <label class="form-label" for="content">Review / Endorsement Quote <span class="required-indicator">*</span></label>
          <textarea id="content" name="content" class="form-input @error('content') form-input--error @enderror" rows="5" required>{{ old('content', $testimonial->content) }}</textarea>
          @error('content')
            <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
          @enderror
        </div>
      </div>

      {{-- Section 3: Publishing & Display Order --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">
          <x-icon name="settings" class="ui-icon" style="color: var(--navy-primary);" />
          <span>3. Presentation & Publishing</span>
        </h3>
        <p class="edit-form-section__subtitle">
          Sequencing in carousel/grid displays and public visibility.
        </p>

        <div class="form-row--2col" style="align-items: center;">
          <div class="form-group">
            <label class="form-label" for="order_index">Display Sort Order</label>
            <input type="number" id="order_index" name="order_index" class="form-input @error('order_index') form-input--error @enderror" value="{{ old('order_index', $testimonial->order_index) }}" min="0" />
            <span class="form-hint" style="font-size: 0.8rem; color: #64748b; margin-top: 0.25rem; display: block;">Lower numbers appear first on the homepage and about page showcase.</span>
            @error('order_index')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group" style="padding-top: 0.75rem;">
            <label class="form-check">
              <input type="checkbox" name="is_published" value="1" {{ old('is_published', $testimonial->is_published) ? 'checked' : '' }} />
              <span>Publish immediately on public website</span>
            </label>
          </div>
        </div>
      </div>

      {{-- Form Actions --}}
      <div class="edit-form-actions">
        <button type="submit" class="primary-button">
          <x-icon name="check" class="btn-icon" />
          <span>Save Changes</span>
        </button>
        <a href="{{ route('admin.testimonials.index') }}" class="secondary-button">
          Cancel
        </a>
      </div>
    </form>
  </div>
</div>
@endsection
