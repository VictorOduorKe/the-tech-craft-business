@extends('layouts.admin')

@section('title', 'Edit Collaborator - ' . $collaborator->name)

@section('content')
<div class="dashboard-header-block">
  <div>
    <a href="{{ route('admin.collaborators.index') }}" class="back-link">
      &larr; Back to Collaborators
    </a>
    <h1 class="page-heading">Edit Collaborator Profile</h1>
    <p class="page-subheading">Update member details, technical specializations, availability, and public directory visibility.</p>
  </div>
</div>

<div class="content-panel" style="max-width: 860px;">
  <div class="panel-body">
    <form method="POST" action="{{ route('admin.collaborators.update', $collaborator) }}">
      @csrf
      @method('PUT')

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="name">Full Name <span class="required-indicator">*</span></label>
          <input type="text" id="name" name="name" class="form-input" value="{{ old('name', $collaborator->name) }}" required />
        </div>

        <div class="form-group">
          <label class="form-label" for="status">Account Status <span class="required-indicator">*</span></label>
          <select id="status" name="status" class="form-input" required>
            <option value="active" {{ old('status', $collaborator->status->value) === 'active' ? 'selected' : '' }}>Active</option>
            <option value="pending_invitation" {{ old('status', $collaborator->status->value) === 'pending_invitation' ? 'selected' : '' }}>Pending Invitation</option>
            <option value="suspended" {{ old('status', $collaborator->status->value) === 'suspended' ? 'selected' : '' }}>Suspended</option>
          </select>
        </div>
      </div>

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="title">Professional Title / Headline <span class="required-indicator">*</span></label>
          <input type="text" id="title" name="title" class="form-input" value="{{ old('title', $profile->title ?? 'Senior Systems Architect') }}" required />
        </div>

        <div class="form-group">
          <label class="form-label" for="years_of_experience">Years of Experience <span class="required-indicator">*</span></label>
          <input type="number" id="years_of_experience" name="years_of_experience" class="form-input" value="{{ old('years_of_experience', $profile->years_of_experience ?? 5) }}" min="0" required />
        </div>
      </div>

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="phone">Phone Number</label>
          <input type="text" id="phone" name="phone" class="form-input" value="{{ old('phone', $collaborator->phone) }}" />
        </div>

        <div class="form-group">
          <label class="form-label" for="availability_status">Availability Status <span class="required-indicator">*</span></label>
          <select id="availability_status" name="availability_status" class="form-input" required>
            <option value="available" {{ old('availability_status', $profile->availability_status ?? 'available') === 'available' ? 'selected' : '' }}>Available for Assignments</option>
            <option value="busy" {{ old('availability_status', $profile->availability_status ?? 'available') === 'busy' ? 'selected' : '' }}>Currently Busy</option>
            <option value="not_available" {{ old('availability_status', $profile->availability_status ?? 'available') === 'not_available' ? 'selected' : '' }}>Not Available</option>
          </select>
        </div>
      </div>

      @php
        $skillsText = is_array($profile->skills ?? null) ? implode(', ', $profile->skills) : '';
      @endphp
      <div class="form-group">
        <label class="form-label" for="skills">Technical Skills (comma separated)</label>
        <input type="text" id="skills" name="skills" class="form-input" value="{{ old('skills', $skillsText) }}" placeholder="PHP, Laravel, Python, AWS, Docker, Kubernetes" />
      </div>

      <div class="form-group">
        <label class="form-label" for="bio">Professional Bio</label>
        <textarea id="bio" name="bio" class="form-input" rows="4">{{ old('bio', $profile->bio ?? '') }}</textarea>
      </div>

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="portfolio_url">Portfolio URL</label>
          <input type="url" id="portfolio_url" name="portfolio_url" class="form-input" value="{{ old('portfolio_url', $profile->portfolio_url ?? '') }}" />
        </div>

        <div class="form-group">
          <label class="form-label" for="github_url">GitHub Profile URL</label>
          <input type="url" id="github_url" name="github_url" class="form-input" value="{{ old('github_url', $profile->github_url ?? '') }}" />
        </div>
      </div>

      <div class="form-group" style="margin-top: 0.5rem;">
        <label class="form-checkbox" style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
          <input type="checkbox" name="is_published" value="1" {{ old('is_published', $profile->is_published ?? true) ? 'checked' : '' }} />
          <span style="font-weight: 600; color: #1e293b;">Show in public network directory (/network)</span>
        </label>
      </div>

      <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
        <button type="submit" class="primary-button">
          <x-icon name="check" class="btn-icon" />
          <span>Update Collaborator</span>
        </button>
        <a href="{{ route('admin.collaborators.index') }}" class="secondary-button">Cancel</a>
      </div>
    </form>
  </div>
</div>
@endsection
