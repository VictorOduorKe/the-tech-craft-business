@extends('layouts.portal')

@section('title', 'Collaborator Profile')

@section('portal_nav')
<div class="sidebar-group">
  <span class="sidebar-group-title">Collaborator Workspace</span>
  <a href="{{ route('collaborator.dashboard') }}" class="sidebar-link {{ request()->routeIs('collaborator.dashboard') ? 'sidebar-link--active' : '' }}">
    <x-icon name="dashboard" class="sidebar-icon" />
    <span>Dashboard</span>
  </a>
  <a href="{{ route('collaborator.projects') }}" class="sidebar-link {{ request()->routeIs('collaborator.projects*') ? 'sidebar-link--active' : '' }}">
    <x-icon name="work" class="sidebar-icon" />
    <span>Assigned Projects</span>
  </a>
  <a href="{{ route('collaborator.profile') }}" class="sidebar-link {{ request()->routeIs('collaborator.profile*') ? 'sidebar-link--active' : '' }}">
    <x-icon name="person" class="sidebar-icon" />
    <span>My Profile & Skills</span>
  </a>
</div>
@endsection

@section('content')
<div class="dashboard-header-block">
  <div>
    <h1 class="page-heading">My Professional Profile & Skills</h1>
    <p class="page-subheading">Keep your engineering specializations and availability status updated for client project matching.</p>
  </div>
</div>

<div class="content-panel" style="max-width: 860px;">
  <div class="panel-body">
    <form method="POST" action="{{ route('collaborator.profile.update') }}">
      @csrf
      @method('PUT')

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="title">Professional Headline / Role <span class="required-indicator">*</span></label>
          <input type="text" id="title" name="title" class="form-input" value="{{ old('title', $profile->title ?? 'Senior Systems Engineer') }}" placeholder="e.g. Lead Cloud Architect | Distributed Systems Specialist" required />
        </div>

        <div class="form-group">
          <label class="form-label" for="years_of_experience">Years of Experience <span class="required-indicator">*</span></label>
          <input type="number" id="years_of_experience" name="years_of_experience" class="form-input" value="{{ old('years_of_experience', $profile->years_of_experience ?? 5) }}" min="0" required />
        </div>
      </div>

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="availability_status">Current Availability <span class="required-indicator">*</span></label>
          <select id="availability_status" name="availability_status" class="form-input" required>
            <option value="available" {{ old('availability_status', $profile->availability_status ?? 'available') === 'available' ? 'selected' : '' }}>Available for New Projects</option>
            <option value="busy" {{ old('availability_status', $profile->availability_status ?? 'available') === 'busy' ? 'selected' : '' }}>Currently Engaged / Limited Bandwidth</option>
            <option value="not_available" {{ old('availability_status', $profile->availability_status ?? 'available') === 'not_available' ? 'selected' : '' }}>Not Available</option>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="portfolio_url">Portfolio / Personal Website</label>
          <input type="url" id="portfolio_url" name="portfolio_url" class="form-input" value="{{ old('portfolio_url', $profile->portfolio_url ?? '') }}" placeholder="https://yourname.dev" />
        </div>
      </div>

      @php
        $skillsText = is_array($profile->skills ?? null) ? implode(', ', $profile->skills) : '';
      @endphp
      <div class="form-group">
        <label class="form-label" for="skills">Technical Skills (comma separated) <span class="required-indicator">*</span></label>
        <input type="text" id="skills" name="skills" class="form-input" value="{{ old('skills', $skillsText) }}" placeholder="Go, Kubernetes, AWS, PostgreSQL, Redis, Event-driven architecture" required />
      </div>

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="github_url">GitHub Profile URL</label>
          <input type="url" id="github_url" name="github_url" class="form-input" value="{{ old('github_url', $profile->github_url ?? '') }}" placeholder="https://github.com/username" />
        </div>

        <div class="form-group">
          <label class="form-label" for="linkedin_url">LinkedIn Profile URL</label>
          <input type="url" id="linkedin_url" name="linkedin_url" class="form-input" value="{{ old('linkedin_url', $profile->linkedin_url ?? '') }}" placeholder="https://linkedin.com/in/username" />
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="bio">Professional Summary / Engineering Philosophy</label>
        <textarea id="bio" name="bio" class="form-input" rows="5" placeholder="Share your architectural background, methodologies, and past impact...">{{ old('bio', $profile->bio ?? '') }}</textarea>
      </div>

      <div style="margin-top: 1.5rem;">
        <button type="submit" class="primary-button">
          <x-icon name="check" class="btn-icon" />
          <span>Save Profile</span>
        </button>
      </div>
    </form>
  </div>
</div>
@endsection
