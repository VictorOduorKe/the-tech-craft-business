@extends('layouts.admin')

@section('title', 'Edit Service: ' . $service->name)

@section('content')
<x-admin.edit-header
  title="Edit Service: {{ $service->name }}"
  subtitle="Update practice area details, deliverables, and publishing state."
  :breadcrumbs="[
    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
    ['label' => 'Practice Areas & Services', 'url' => route('admin.services.index')],
    ['label' => $service->name],
    ['label' => 'Edit'],
  ]"
  backUrl="{{ route('admin.services.index') }}"
  backLabel="Back to Services"
/>

<div class="content-panel edit-page-panel">
  <div class="panel-body">
    <form method="POST" action="{{ route('admin.services.update', $service) }}">
      @csrf
      @method('PUT')

      {{-- Section 1: Service Overview & Categorization --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">Service Overview & Categorization</h3>
        <p class="edit-form-section__subtitle">Define primary industry domain category, representational icon, and practice title.</p>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="category">Category <span class="required-indicator">*</span></label>
            <select id="category" name="category" class="form-input" required>
              <option value="">Select category...</option>
              @foreach ($categories as $cat)
                <option value="{{ $cat }}" {{ old('category', $service->category) === $cat ? 'selected' : '' }}>{{ $cat }}</option>
              @endforeach
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="icon">Icon <span class="required-indicator">*</span></label>
            <select id="icon" name="icon" class="form-input" required>
              <option value="">Select icon...</option>
              @foreach ($icons as $iconName)
                <option value="{{ $iconName }}" {{ old('icon', $service->icon) === $iconName ? 'selected' : '' }}>
                  {{ $iconName }}
                </option>
              @endforeach
            </select>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="name">Service Name <span class="required-indicator">*</span></label>
          <input type="text" id="name" name="name" class="form-input" value="{{ old('name', $service->name) }}" required />
        </div>
      </div>

      {{-- Section 2: Narrative & Deliverables --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">Detailed Narrative & Deliverables</h3>
        <p class="edit-form-section__subtitle">Outline executive capability summary, architectural scope, and key deliverables.</p>

        <div class="form-group">
          <label class="form-label" for="summary">Summary <span class="required-indicator">*</span></label>
          <textarea id="summary" name="summary" class="form-input" rows="3" required>{{ old('summary', $service->summary) }}</textarea>
        </div>

        <div class="form-group">
          <label class="form-label" for="description">Detailed Description <span class="required-indicator">*</span></label>
          <textarea id="description" name="description" class="form-input" rows="6" required>{{ old('description', $service->description) }}</textarea>
        </div>

        @php
          $deliverablesText = is_array($service->deliverables) ? implode("\n", $service->deliverables) : '';
        @endphp
        <div class="form-group">
          <label class="form-label" for="deliverables">Key Deliverables (one per line)</label>
          <textarea id="deliverables" name="deliverables" class="form-input" rows="5">{{ old('deliverables', $deliverablesText) }}</textarea>
          <span class="form-help">Enter each concrete technical deliverable on a new line.</span>
        </div>
      </div>

      {{-- Section 3: Display Order & Status --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">Display Sorting & Publishing</h3>
        <p class="edit-form-section__subtitle">Manage menu positioning and live website visibility.</p>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="order_index">Sort Order</label>
            <input type="number" id="order_index" name="order_index" class="form-input" value="{{ old('order_index', $service->order_index) }}" min="0" />
          </div>

          <div class="form-group" style="justify-content: flex-end;">
            <label class="form-check" style="margin-bottom: 0.6rem;">
              <input type="checkbox" name="is_published" value="1" {{ old('is_published', $service->is_published) ? 'checked' : '' }} />
              <span>Publish immediately on live website</span>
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
        <a href="{{ route('admin.services.index') }}" class="secondary-button">Cancel</a>
      </div>
    </form>
  </div>
</div>
@endsection
