@extends('layouts.admin')

@section('title', 'Edit Service - ' . $service->name)

@section('content')
<div class="dashboard-header-block">
  <div>
    <a href="{{ route('admin.services.index') }}" class="back-link">
      &larr; Back to Services
    </a>
    <h1 class="page-heading">Edit Service</h1>
    <p class="page-subheading">Update practice area details, deliverables, and publishing state.</p>
  </div>
</div>

<div class="content-panel" style="max-width: 860px;">
  <div class="panel-body">
    <form method="POST" action="{{ route('admin.services.update', $service) }}">
      @csrf
      @method('PUT')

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
        <small style="color: #64748b; font-size: 0.8rem; display: block; margin-top: 0.35rem;">Enter each deliverable on a new line.</small>
      </div>

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="order_index">Sort Order</label>
          <input type="number" id="order_index" name="order_index" class="form-input" value="{{ old('order_index', $service->order_index) }}" min="0" />
        </div>

        <div class="form-group" style="display: flex; align-items: center; padding-top: 1.8rem;">
          <label class="form-checkbox" style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
            <input type="checkbox" name="is_published" value="1" {{ old('is_published', $service->is_published) ? 'checked' : '' }} />
            <span style="font-weight: 600; color: #1e293b;">Publish immediately on live website</span>
          </label>
        </div>
      </div>

      <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
        <button type="submit" class="primary-button">
          <x-icon name="check" class="btn-icon" />
          <span>Update Service</span>
        </button>
        <a href="{{ route('admin.services.index') }}" class="secondary-button">Cancel</a>
      </div>
    </form>
  </div>
</div>
@endsection
