@extends('layouts.admin')

@section('title', 'Add Testimonial')

@section('content')
<div class="dashboard-header-block">
  <div>
    <a href="{{ route('admin.testimonials.index') }}" class="back-link">
      &larr; Back to Testimonials
    </a>
    <h1 class="page-heading">Add New Testimonial</h1>
    <p class="page-subheading">Record verified client feedback and project outcome reviews.</p>
  </div>
</div>

<div class="content-panel" style="max-width: 800px;">
  <div class="panel-body">
    <form method="POST" action="{{ route('admin.testimonials.store') }}">
      @csrf

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="client_name">Client Name <span class="required-indicator">*</span></label>
          <input type="text" id="client_name" name="client_name" class="form-input" value="{{ old('client_name') }}" placeholder="e.g. David Mwangi" required />
        </div>

        <div class="form-group">
          <label class="form-label" for="client_title">Client Title / Role</label>
          <input type="text" id="client_title" name="client_title" class="form-input" value="{{ old('client_title') }}" placeholder="e.g. Chief Technology Officer" />
        </div>
      </div>

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="company">Company / Organization <span class="required-indicator">*</span></label>
          <input type="text" id="company" name="company" class="form-input" value="{{ old('company') }}" placeholder="e.g. Apex Logistics East Africa" required />
        </div>

        <div class="form-group">
          <label class="form-label" for="rating">Rating <span class="required-indicator">*</span></label>
          <select id="rating" name="rating" class="form-input" required>
            <option value="5" {{ old('rating', 5) == 5 ? 'selected' : '' }}>5 Stars - Exceptional</option>
            <option value="4" {{ old('rating') == 4 ? 'selected' : '' }}>4 Stars - Highly Satisfied</option>
            <option value="3" {{ old('rating') == 3 ? 'selected' : '' }}>3 Stars - Satisfied</option>
            <option value="2" {{ old('rating') == 2 ? 'selected' : '' }}>2 Stars - Fair</option>
            <option value="1" {{ old('rating') == 1 ? 'selected' : '' }}>1 Star - Poor</option>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="content">Review / Endorsement Quote <span class="required-indicator">*</span></label>
        <textarea id="content" name="content" class="form-input" rows="5" placeholder="Detailed testimonial quote..." required>{{ old('content') }}</textarea>
      </div>

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="order_index">Sort Order</label>
          <input type="number" id="order_index" name="order_index" class="form-input" value="{{ old('order_index', 0) }}" min="0" />
        </div>

        <div class="form-group" style="display: flex; align-items: center; padding-top: 1.8rem;">
          <label class="form-checkbox" style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
            <input type="checkbox" name="is_published" value="1" {{ old('is_published', true) ? 'checked' : '' }} />
            <span style="font-weight: 600; color: #1e293b;">Publish immediately on website</span>
          </label>
        </div>
      </div>

      <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
        <button type="submit" class="primary-button">
          <x-icon name="check" class="btn-icon" />
          <span>Save Testimonial</span>
        </button>
        <a href="{{ route('admin.testimonials.index') }}" class="secondary-button">Cancel</a>
      </div>
    </form>
  </div>
</div>
@endsection
