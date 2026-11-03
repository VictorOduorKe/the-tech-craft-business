@extends('layouts.admin')

@section('title', 'Create Project')

@section('content')
<div class="dashboard-header-block">
  <div>
    <a href="{{ route('admin.projects.index') }}" class="back-link">
      &larr; Back to Projects
    </a>
    <h1 class="page-heading">Add New Project</h1>
    <p class="page-subheading">Record technical architecture details, scope, and deliverables.</p>
  </div>
</div>

<div class="content-panel" style="max-width: 900px;">
  <div class="panel-body">
    <form method="POST" action="{{ route('admin.projects.store') }}">
      @csrf

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="name">Project Name <span class="required-indicator">*</span></label>
          <input type="text" id="name" name="name" class="form-input" value="{{ old('name') }}" placeholder="e.g. Core Banking API Modernization" required />
        </div>

        <div class="form-group">
          <label class="form-label" for="industry">Industry <span class="required-indicator">*</span></label>
          <input type="text" id="industry" name="industry" class="form-input" value="{{ old('industry') }}" placeholder="e.g. Financial Services & FinTech" required />
        </div>
      </div>

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="client_id">Client (Optional)</label>
          <select id="client_id" name="client_id" class="form-input">
            <option value="">-- Confidential / Internal Initiative --</option>
            @foreach ($clients as $client)
              <option value="{{ $client->id }}" {{ old('client_id') == $client->id ? 'selected' : '' }}>
                {{ $client->company_name }}
              </option>
            @endforeach
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="status">Project Status <span class="required-indicator">*</span></label>
          <select id="status" name="status" class="form-input" required>
            <option value="in_progress" {{ old('status', 'in_progress') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
            <option value="completed" {{ old('status') === 'completed' ? 'selected' : '' }}>Completed</option>
            <option value="planned" {{ old('status') === 'planned' ? 'selected' : '' }}>Planned</option>
            <option value="archived" {{ old('status') === 'archived' ? 'selected' : '' }}>Archived</option>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="summary">Summary <span class="required-indicator">*</span></label>
        <textarea id="summary" name="summary" class="form-input" rows="3" placeholder="Executive briefing of engagement scope and achievements" required>{{ old('summary') }}</textarea>
      </div>

      <div class="form-group">
        <label class="form-label" for="problem_statement">Problem Statement</label>
        <textarea id="problem_statement" name="problem_statement" class="form-input" rows="4" placeholder="What technical or operational bottleneck did the client face?">{{ old('problem_statement') }}</textarea>
      </div>

      <div class="form-group">
        <label class="form-label" for="solution_delivered">Solution Delivered & Architecture</label>
        <textarea id="solution_delivered" name="solution_delivered" class="form-input" rows="5" placeholder="Detailed architectural design, patterns, and technical execution...">{{ old('solution_delivered') }}</textarea>
      </div>

      <div class="form-group">
        <label class="form-label" for="technologies">Technologies Used (comma separated)</label>
        <input type="text" id="technologies" name="technologies" class="form-input" value="{{ old('technologies') }}" placeholder="Laravel, MySQL, Redis, Docker, Kubernetes, AWS" />
      </div>

      <div class="form-group">
        <label class="form-label">Associated Services & Practice Areas</label>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 0.5rem; margin-top: 0.5rem;">
          @foreach ($services as $srv)
            <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.88rem; cursor: pointer;">
              <input type="checkbox" name="services[]" value="{{ $srv->id }}" {{ is_array(old('services')) && in_array($srv->id, old('services')) ? 'checked' : '' }} />
              <span>{{ $srv->name }}</span>
            </label>
          @endforeach
        </div>
      </div>

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="completion_date">Completion Date</label>
          <input type="date" id="completion_date" name="completion_date" class="form-input" value="{{ old('completion_date') }}" />
        </div>

        <div class="form-group">
          <label class="form-label" for="order_index">Sort Order</label>
          <input type="number" id="order_index" name="order_index" class="form-input" value="{{ old('order_index', 0) }}" min="0" />
        </div>
      </div>

      <div class="form-group" style="margin-top: 0.5rem;">
        <label class="form-checkbox" style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
          <input type="checkbox" name="is_published" value="1" {{ old('is_published', true) ? 'checked' : '' }} />
          <span style="font-weight: 600; color: #1e293b;">Publish immediately on public portfolio</span>
        </label>
      </div>

      <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
        <button type="submit" class="primary-button">
          <x-icon name="check" class="btn-icon" />
          <span>Save Project</span>
        </button>
        <a href="{{ route('admin.projects.index') }}" class="secondary-button">Cancel</a>
      </div>
    </form>
  </div>
</div>
@endsection
