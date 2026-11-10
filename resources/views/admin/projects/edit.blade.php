@extends('layouts.admin')

@section('title', 'Edit Project: ' . $project->name)

@section('content')
<x-admin.edit-header
  title="Edit Project: {{ $project->name }}"
  subtitle="Update technical scope, client assignments, deliverables, and publishing status."
  :breadcrumbs="[
    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
    ['label' => 'Projects', 'url' => route('admin.projects.index')],
    ['label' => $project->name],
    ['label' => 'Edit'],
  ]"
  backUrl="{{ route('admin.projects.index') }}"
  backLabel="Back to Projects"
/>

<div class="content-panel edit-page-panel">
  <div class="panel-body">
    <form method="POST" action="{{ route('admin.projects.update', $project) }}" enctype="multipart/form-data">
      @csrf
      @method('PUT')

      {{-- Section 1: Identity & Classification --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">Project Identity & Classification</h3>
        <p class="edit-form-section__subtitle">Specify client relationship, primary industry sector, and current engineering lifecycle status.</p>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="name">Project Name <span class="required-indicator">*</span></label>
            <input type="text" id="name" name="name" class="form-input" value="{{ old('name', $project->name) }}" required />
          </div>

          <div class="form-group">
            <label class="form-label" for="industry">Industry <span class="required-indicator">*</span></label>
            <input type="text" id="industry" name="industry" class="form-input" value="{{ old('industry', $project->industry) }}" required />
          </div>
        </div>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="client_id">Client (Optional)</label>
            <select id="client_id" name="client_id" class="form-input">
              <option value="">-- Confidential / Internal Initiative --</option>
              @foreach ($clients as $client)
                <option value="{{ $client->id }}" {{ old('client_id', $project->client_id) == $client->id ? 'selected' : '' }}>
                  {{ $client->company_name }}
                </option>
              @endforeach
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="status">Project Status <span class="required-indicator">*</span></label>
            <select id="status" name="status" class="form-input" required>
              <option value="in_progress" {{ old('status', $project->status) === 'in_progress' ? 'selected' : '' }}>In Progress</option>
              <option value="completed" {{ old('status', $project->status) === 'completed' ? 'selected' : '' }}>Completed</option>
              <option value="planned" {{ old('status', $project->status) === 'planned' ? 'selected' : '' }}>Planned</option>
              <option value="archived" {{ old('status', $project->status) === 'archived' ? 'selected' : '' }}>Archived</option>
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
          <textarea id="summary" name="summary" class="form-input" rows="3" required>{{ old('summary', $project->summary) }}</textarea>
        </div>

        <div class="form-group">
          <label class="form-label" for="problem_statement">Problem Statement</label>
          <textarea id="problem_statement" name="problem_statement" class="form-input" rows="4">{{ old('problem_statement', $project->problem_statement) }}</textarea>
        </div>

        <div class="form-group">
          <label class="form-label" for="solution_delivered">Solution Delivered & Architecture</label>
          <textarea id="solution_delivered" name="solution_delivered" class="form-input" rows="5">{{ old('solution_delivered', $project->solution_delivered) }}</textarea>
        </div>
      </div>

      {{-- Section 3: Technical Stack & Associated Services --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">Technologies & Practice Areas</h3>
        <p class="edit-form-section__subtitle">Tag specific tools, languages, and frameworks alongside company practice areas.</p>

        @php
          $techText = is_array($project->technologies) ? implode(', ', $project->technologies) : '';
          $selectedServices = old('services', $project->services->pluck('id')->toArray());
        @endphp
        <div class="form-group">
          <label class="form-label" for="technologies">Technologies Used (comma separated)</label>
          <input type="text" id="technologies" name="technologies" class="form-input" value="{{ old('technologies', $techText) }}" />
        </div>

        <div class="form-group">
          <label class="form-label">Associated Services & Practice Areas</label>
          <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 0.5rem; margin-top: 0.5rem;">
            @foreach ($services as $srv)
              <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.88rem; cursor: pointer;">
                <input type="checkbox" name="services[]" value="{{ $srv->id }}" {{ in_array($srv->id, $selectedServices) ? 'checked' : '' }} />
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
          Manage existing project screenshots and add new images. All variants are automatically optimized to responsive WebP with EXIF metadata stripped.
        </p>

        {{-- Existing Gallery Images --}}
        <div class="form-group">
          <label class="form-label" style="margin-bottom: 0.5rem; font-weight: 700;">Current Project Gallery ({{ $project->images->count() }} images)</label>

          @if ($project->images->isNotEmpty())
            <div id="existing-images-grid" class="image-manage-grid">
              @foreach ($project->images as $img)
                <div class="image-manage-card {{ $img->is_featured ? 'image-manage-card--featured' : '' }}">
                  <div class="image-manage-card__thumb">
                    <img src="{{ $img->thumbnail_url }}" alt="{{ $img->alt_text ?? 'Project preview' }}" class="image-manage-card__img" loading="lazy" />
                    <span class="image-manage-card__badge {{ $img->is_featured ? 'badge--featured' : '' }}">
                      {{ $img->is_featured ? '★ Featured' : '#' . ($loop->index + 1) }}
                    </span>
                  </div>

                  <div class="image-manage-card__body">
                    <div class="form-group form-group--compact">
                      <label class="form-label form-label--small">Alt Text:</label>
                      <input type="text" name="existing_alt[{{ $img->id }}]" value="{{ old('existing_alt.' . $img->id, $img->alt_text) }}" class="form-input form-input--small" placeholder="Describe this screenshot..." />
                    </div>

                    <div class="form-row--2col" style="gap: 0.5rem;">
                      <div class="form-group form-group--compact">
                        <label class="form-label form-label--small">Sort Order:</label>
                        <input type="number" name="existing_sort_order[{{ $img->id }}]" value="{{ old('existing_sort_order.' . $img->id, $img->sort_order) }}" class="form-input form-input--small" min="0" />
                      </div>

                      <div class="form-group form-group--compact" style="display: flex; align-items: flex-end;">
                        <label style="display: flex; align-items: center; gap: 0.35rem; font-size: 0.8rem; cursor: pointer; padding-bottom: 0.4rem;">
                          <input type="radio" name="featured_image_id" value="{{ $img->id }}" {{ $img->is_featured ? 'checked' : '' }} />
                          <span style="font-weight: 600;">Featured</span>
                        </label>
                      </div>
                    </div>

                    <div class="form-group form-group--compact" style="margin-top: 0.35rem;">
                      <label class="form-label form-label--small">Replace file (optional):</label>
                      <input type="file" name="replace_images[{{ $img->id }}]" accept="image/jpeg,image/png,image/webp" class="replace-file-input form-input form-input--small" />
                    </div>

                    <div class="image-manage-card__footer" style="margin-top: 0.5rem; display: flex; justify-content: flex-end;">
                      <input type="checkbox" name="delete_images[]" value="{{ $img->id }}" style="display: none;" />
                      <button type="button" class="delete-image-btn secondary-button secondary-button--small" data-image-id="{{ $img->id }}" style="color: #dc2626; border-color: #fca5a5;">
                        Delete Image
                      </button>
                    </div>
                  </div>
                </div>
              @endforeach
            </div>
          @else
            <div class="empty-state" style="padding: 1.5rem; text-align: center; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px;">
              <p style="margin: 0; color: #64748b; font-size: 0.9rem;">No images currently attached to this project. Upload your first image below.</p>
            </div>
          @endif
        </div>

        {{-- Add New Images Dropzone --}}
        <div class="form-group" style="margin-top: 1.5rem;">
          <label class="form-label" style="margin-bottom: 0.5rem; font-weight: 700;">Add More Images</label>
          <div class="image-upload-dropzone" id="image-upload-dropzone">
            <input type="file" id="project-images-input" name="images[]" multiple accept="image/jpeg,image/png,image/webp" class="image-upload-dropzone__input" />
            <div class="image-upload-dropzone__content">
              <x-icon name="cloud_upload" class="dropzone-icon" />
              <span class="dropzone-title">Click to select images or drag and drop here</span>
              <span class="dropzone-meta">Select additional JPEG, PNG, or WebP files up to 10 MB each</span>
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
            <input type="url" id="github_url" name="github_url" class="form-input @error('github_url') form-input--error @enderror" value="{{ old('github_url', $project->github_url) }}" placeholder="https://github.com/username/repository" />
            <span class="form-help">Link to public source code repository on GitHub (optional).</span>
            @error('github_url')
              <span class="form-error">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label class="form-label" for="live_url">Live Project URL</label>
            <input type="url" id="live_url" name="live_url" class="form-input @error('live_url') form-input--error @enderror" value="{{ old('live_url', $project->live_url) }}" placeholder="https://example.com" />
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
            <input type="date" id="completion_date" name="completion_date" class="form-input" value="{{ old('completion_date', $project->completion_date ? $project->completion_date->format('Y-m-d') : '') }}" />
          </div>

          <div class="form-group">
            <label class="form-label" for="order_index">Sort Order</label>
            <input type="number" id="order_index" name="order_index" class="form-input" value="{{ old('order_index', $project->order_index) }}" min="0" />
          </div>
        </div>

        <div class="form-group" style="margin-top: 1rem;">
          <label class="form-check">
            <input type="checkbox" name="is_published" value="1" {{ old('is_published', $project->is_published) ? 'checked' : '' }} />
            <span>Publish immediately on public portfolio</span>
          </label>
        </div>
      </div>

      {{-- Dedicated Form Actions --}}
      <div class="edit-form-actions">
        <button type="submit" class="primary-button">
          <x-icon name="check" class="btn-icon" />
          <span>Save Changes</span>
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
