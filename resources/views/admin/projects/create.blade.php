@extends('layouts.admin')

@section('title', 'Add New Project')

@section('content')
<x-admin.edit-header
  title="Add New Project"
  subtitle="Record technical architecture details, scope, deliverables, and showcase assets."
  :breadcrumbs="[
    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
    ['label' => 'Projects', 'url' => route('admin.projects.index')],
    ['label' => 'Add New Project'],
  ]"
  backUrl="{{ route('admin.projects.index') }}"
  backLabel="Back to Projects"
/>

<div class="content-panel edit-page-panel">
  <div class="panel-body">
    <form method="POST" action="{{ route('admin.projects.store') }}" enctype="multipart/form-data">
      @csrf

      {{-- Section 1: Identity & Classification --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">Project Identity & Classification</h3>
        <p class="edit-form-section__subtitle">Specify client relationship, primary industry sector, and current engineering lifecycle status.</p>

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
      </div>

      {{-- Section 2: Engagement Scope & Architecture --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">Engagement Scope & Architecture Details</h3>
        <p class="edit-form-section__subtitle">Provide executive briefing, problem statement, and technical architecture delivered.</p>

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
      </div>

      {{-- Section 3: Technical Stack & Associated Services --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">Technologies & Practice Areas</h3>
        <p class="edit-form-section__subtitle">Tag specific tools, languages, and frameworks alongside company practice areas.</p>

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
      </div>

      {{-- Section 4: Showcase Images & Media Gallery --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">Project Gallery & Showcase Images</h3>
        <p class="edit-form-section__subtitle">
          Upload screenshots, architecture diagrams, or deliverable previews. Uploaded images are automatically cleaned of EXIF/metadata, resized proportionally, and converted to responsive WebP variants (400px, 800px, 1440px, 1920px). Supported: JPEG, PNG, WebP (Max 10 MB each).
        </p>

        <div class="form-group">
          <div class="image-upload-dropzone" id="image-upload-dropzone">
            <input type="file" id="project-images-input" name="images[]" multiple accept="image/jpeg,image/png,image/webp" class="image-upload-dropzone__input" />
            <div class="image-upload-dropzone__content">
              <x-icon name="cloud_upload" class="dropzone-icon" />
              <span class="dropzone-title">Click to browse or drop project images here</span>
              <span class="dropzone-meta">Select one or multiple images to preview before saving</span>
            </div>
          </div>

          <div id="new-images-previews" class="image-previews-grid" style="display: none; margin-top: 1rem;"></div>
        </div>
      </div>

      {{-- Section 5: External Links --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">Project External Links</h3>
        <p class="edit-form-section__subtitle">
          Configure optional public external links for this project. When provided, prominent action buttons will appear on the individual project detail page.
        </p>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="github_url">GitHub Repository URL</label>
            <input type="url" id="github_url" name="github_url" class="form-input @error('github_url') form-input--error @enderror" value="{{ old('github_url') }}" placeholder="https://github.com/username/repository" />
            <span class="form-help">Link to public source code repository on GitHub (optional).</span>
            @error('github_url')
              <span class="form-error">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label class="form-label" for="live_url">Live Project URL</label>
            <input type="url" id="live_url" name="live_url" class="form-input @error('live_url') form-input--error @enderror" value="{{ old('live_url') }}" placeholder="https://example.com" />
            <span class="form-help">Link to live deployed application, site, or demo (optional).</span>
            @error('live_url')
              <span class="form-error">{{ $message }}</span>
            @enderror
          </div>
        </div>
      </div>

      {{-- Section 6: Schedule & Publishing Status --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">Timeline, Sorting & Visibility</h3>
        <p class="edit-form-section__subtitle">Set project milestone date, portfolio order, and public visibility.</p>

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

        <div class="form-group" style="margin-top: 1rem;">
          <label class="form-check">
            <input type="checkbox" name="is_published" value="1" {{ old('is_published', true) ? 'checked' : '' }} />
            <span>Publish immediately on public portfolio</span>
          </label>
        </div>
      </div>

      {{-- Dedicated Form Actions --}}
      <div class="edit-form-actions">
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

@push('scripts')
  <script src="{{ asset('project-images.js') }}?v={{ file_exists(public_path('project-images.js')) ? filemtime(public_path('project-images.js')) : '1.0' }}" defer></script>
@endpush
