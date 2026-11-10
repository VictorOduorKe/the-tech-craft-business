@extends('layouts.admin')

@section('title', 'Edit Collaborator - ' . $collaborator->name)

@section('content')
<x-admin.edit-header
  :title="'Edit Collaborator: ' . $collaborator->name"
  subtitle="Update technical specializations, verified availability, contact channels, and public directory visibility."
  :breadcrumbs="[
    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
    ['label' => 'Technical Collaborators', 'url' => route('admin.collaborators.index')],
    ['label' => $collaborator->name],
    ['label' => 'Edit'],
  ]"
  :back-url="route('admin.collaborators.index')"
  back-label="Back to Collaborators"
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

    <form method="POST" action="{{ route('admin.collaborators.update', $collaborator) }}">
      @csrf
      @method('PUT')

      {{-- Section 1: Identity & Status --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">
          <x-icon name="person" class="ui-icon" style="color: var(--navy-primary);" />
          <span>1. Identity & Account Status</span>
        </h3>
        <p class="edit-form-section__subtitle">
          Primary member details, account lifecycle status, and communication line.
        </p>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="name">Full Name <span class="required-indicator">*</span></label>
            <input type="text" id="name" name="name" class="form-input @error('name') form-input--error @enderror" value="{{ old('name', $collaborator->name) }}" required />
            @error('name')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label class="form-label" for="status">Account Status <span class="required-indicator">*</span></label>
            <select id="status" name="status" class="form-input @error('status') form-input--error @enderror" required>
              <option value="active" {{ old('status', $collaborator->status->value) === 'active' ? 'selected' : '' }}>Active Collaborator</option>
              <option value="pending_invitation" {{ old('status', $collaborator->status->value) === 'pending_invitation' ? 'selected' : '' }}>Pending Invitation</option>
              <option value="suspended" {{ old('status', $collaborator->status->value) === 'suspended' ? 'selected' : '' }}>Suspended</option>
            </select>
            @error('status')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>
        </div>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="phone">Phone Number</label>
            <input type="text" id="phone" name="phone" class="form-input @error('phone') form-input--error @enderror" value="{{ old('phone', $collaborator->phone) }}" placeholder="+254 700 000 000" />
            @error('phone')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label class="form-label" for="email">Account Email</label>
            <input type="email" id="email" class="form-input" value="{{ $collaborator->email }}" readonly disabled style="background: #f8fafc; color: #475569;" />
            <span class="form-hint" style="font-size: 0.8rem; color: #64748b; margin-top: 0.25rem; display: block;">Authentication email is locked for security integrity.</span>
          </div>
        </div>
      </div>

      {{-- Section 2: Professional Specialization --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">
          <x-icon name="work" class="ui-icon" style="color: var(--navy-primary);" />
          <span>2. Professional Specialization & Availability</span>
        </h3>
        <p class="edit-form-section__subtitle">
          Professional headline, seniority, and availability for client project assignments.
        </p>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="title">Professional Title / Headline <span class="required-indicator">*</span></label>
            <input type="text" id="title" name="title" class="form-input @error('title') form-input--error @enderror" value="{{ old('title', $profile->title ?? 'Senior Systems Architect') }}" required />
            @error('title')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label class="form-label" for="years_of_experience">Years of Experience <span class="required-indicator">*</span></label>
            <input type="number" id="years_of_experience" name="years_of_experience" class="form-input @error('years_of_experience') form-input--error @enderror" value="{{ old('years_of_experience', $profile->years_of_experience ?? 5) }}" min="0" required />
            @error('years_of_experience')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="availability_status">Availability Status <span class="required-indicator">*</span></label>
          <select id="availability_status" name="availability_status" class="form-input @error('availability_status') form-input--error @enderror" required>
            <option value="available" {{ old('availability_status', $profile->availability_status ?? 'available') === 'available' ? 'selected' : '' }}>Available for Project Assignments</option>
            <option value="busy" {{ old('availability_status', $profile->availability_status ?? 'available') === 'busy' ? 'selected' : '' }}>Currently Busy on Active Work</option>
            <option value="not_available" {{ old('availability_status', $profile->availability_status ?? 'available') === 'not_available' ? 'selected' : '' }}>Not Available</option>
          </select>
          @error('availability_status')
            <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
          @enderror
        </div>

        @php
          $skillsText = is_array($profile->skills ?? null) ? implode(', ', $profile->skills) : '';
        @endphp
        <div class="form-group">
          <label class="form-label" for="skills">Technical Skills (comma separated)</label>
          <input type="text" id="skills" name="skills" class="form-input @error('skills') form-input--error @enderror" value="{{ old('skills', $skillsText) }}" placeholder="e.g. Laravel, Go, Kubernetes, AWS, PostgreSQL, Terraform" />
          <span class="form-hint" style="font-size: 0.8rem; color: #64748b; margin-top: 0.25rem; display: block;">Separated by commas to generate individual skill tags.</span>
          @error('skills')
            <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
          @enderror
        </div>

        <div class="form-group">
          <label class="form-label" for="bio">Professional Bio & Experience Summary</label>
          <textarea id="bio" name="bio" class="form-input @error('bio') form-input--error @enderror" rows="4" placeholder="Brief technical summary, engineering highlights, and architectural background...">{{ old('bio', $profile->bio ?? '') }}</textarea>
          @error('bio')
            <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
          @enderror
        </div>
      </div>

      {{-- Section 3: Portfolio & Visibility --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">
          <x-icon name="link" class="ui-icon" style="color: var(--navy-primary);" />
          <span>3. Portfolio Links & Directory Visibility</span>
        </h3>
        <p class="edit-form-section__subtitle">
          External professional references and public website directory appearance.
        </p>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="github_url">GitHub Profile URL</label>
            <input type="url" id="github_url" name="github_url" class="form-input @error('github_url') form-input--error @enderror" value="{{ old('github_url', $profile->github_url ?? '') }}" placeholder="https://github.com/username" />
            @error('github_url')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label class="form-label" for="linkedin_url">LinkedIn Profile URL</label>
            <input type="url" id="linkedin_url" name="linkedin_url" class="form-input @error('linkedin_url') form-input--error @enderror" value="{{ old('linkedin_url', $profile->linkedin_url ?? '') }}" placeholder="https://linkedin.com/in/username" />
            @error('linkedin_url')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="portfolio_url">Personal Portfolio / Website</label>
          <input type="url" id="portfolio_url" name="portfolio_url" class="form-input @error('portfolio_url') form-input--error @enderror" value="{{ old('portfolio_url', $profile->portfolio_url ?? '') }}" placeholder="https://engineer.dev" />
          @error('portfolio_url')
            <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
          @enderror
        </div>

        <div class="form-group" style="padding-top: 0.5rem;">
          <label class="form-check">
            <input type="checkbox" name="is_published" value="1" {{ old('is_published', $profile->is_published ?? true) ? 'checked' : '' }} />
            <span>Show in public technical network directory (/network)</span>
          </label>
        </div>
      </div>

      {{-- Form Actions --}}
      <div class="edit-form-actions">
        <button type="submit" class="primary-button">
          <x-icon name="check" class="btn-icon" />
          <span>Save Changes</span>
        </button>
        <a href="{{ route('admin.collaborators.index') }}" class="secondary-button">
          Cancel
        </a>
      </div>
    </form>
  </div>
</div>
@endsection
