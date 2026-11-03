@extends('layouts.admin')

@section('title', 'Create Service')

@section('content')
<div class="dashboard-header-block">
  <div>
    <a href="{{ route('admin.services.index') }}" class="back-link">
      &larr; Back to Services
    </a>
    <h1 class="page-heading">Add New Service</h1>
    <p class="page-subheading">Define a capability offering, enterprise deliverables, and metadata.</p>
  </div>
</div>

<div class="content-panel" style="max-width: 860px;">
  <div class="panel-body">
    <form method="POST" action="{{ route('admin.services.store') }}">
      @csrf

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="category">Category <span class="required-indicator">*</span></label>
          <select id="category" name="category" class="form-input" required>
            <option value="">Select category...</option>
            @foreach ($categories as $cat)
              <option value="{{ $cat }}" {{ old('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
            @endforeach
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="icon">Icon <span class="required-indicator">*</span></label>
          <select id="icon" name="icon" class="form-input" required>
            <option value="">Select icon...</option>
            @foreach ($icons as $iconName)
              <option value="{{ $iconName }}" {{ old('icon') === $iconName ? 'selected' : '' }}>
                {{ $iconName }}
              </option>
            @endforeach
          </select>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="name">Service Name <span class="required-indicator">*</span></label>
        <input type="text" id="name" name="name" class="form-input" value="{{ old('name') }}" placeholder="e.g. Cloud Architecture & Infrastructure Engineering" required />
      </div>

      <div class="form-group">
        <label class="form-label" for="summary">Summary <span class="required-indicator">*</span></label>
        <textarea id="summary" name="summary" class="form-input" rows="3" placeholder="Brief executive overview (up to 500 characters)" required>{{ old('summary') }}</textarea>
      </div>

      <div class="form-group">
        <label class="form-label" for="description">Detailed Description <span class="required-indicator">*</span></label>
        <textarea id="description" name="description" class="form-input" rows="6" placeholder="In-depth methodology, technologies, and architecture approach..." required>{{ old('description') }}</textarea>
      </div>

      <div class="form-group">
        <label class="form-label" for="deliverables">Key Deliverables (one per line)</label>
        <textarea id="deliverables" name="deliverables" class="form-input" rows="5" placeholder="High-availability multi-region cluster&#10;Zero-downtime deployment pipelines&#10;Security audit & compliance hardening">{{ old('deliverables') }}</textarea>
        <small style="color: #64748b; font-size: 0.8rem; display: block; margin-top: 0.35rem;">Enter each deliverable on a new line.</small>
      </div>

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="order_index">Sort Order</label>
          <input type="number" id="order_index" name="order_index" class="form-input" value="{{ old('order_index', 0) }}" min="0" />
        </div>

        <div class="form-group" style="display: flex; align-items: center; padding-top: 1.8rem;">
          <label class="form-checkbox" style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
            <input type="checkbox" name="is_published" value="1" {{ old('is_published', true) ? 'checked' : '' }} />
            <span style="font-weight: 600; color: #1e293b;">Publish immediately on live website</span>
          </label>
        </div>
      </div>

      <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
        <button type="submit" class="primary-button">
          <x-icon name="check" class="btn-icon" />
          <span>Save Service</span>
        </button>
        <a href="{{ route('admin.services.index') }}" class="secondary-button">Cancel</a>
      </div>
    </form>
  </div>
</div>
@endsection
