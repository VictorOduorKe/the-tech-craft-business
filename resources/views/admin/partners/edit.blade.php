@extends('layouts.admin')

@section('title', 'Edit Partner - ' . $partner->name)

@section('content')
<x-admin.edit-header
  :title="'Edit Partner: ' . ($profile->organization_name ?? $partner->name)"
  subtitle="Update partner corporate profile, contact representative credentials, and public directory visibility."
  :breadcrumbs="[
    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
    ['label' => 'Business Partners', 'url' => route('admin.partners.index')],
    ['label' => $profile->organization_name ?? $partner->name],
    ['label' => 'Edit'],
  ]"
  :back-url="route('admin.partners.index')"
  back-label="Back to Partners"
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

    <form method="POST" action="{{ route('admin.partners.update', $partner) }}">
      @csrf
      @method('PUT')

      {{-- Section 1: Organization Details --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">
          <x-icon name="business" class="ui-icon" style="color: var(--navy-primary);" />
          <span>1. Organization & Industry Profile</span>
        </h3>
        <p class="edit-form-section__subtitle">
          Corporate entity identification, sector classification, and official web presence.
        </p>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="organization_name">Organization Name <span class="required-indicator">*</span></label>
            <input type="text" id="organization_name" name="organization_name" class="form-input @error('organization_name') form-input--error @enderror" value="{{ old('organization_name', $profile->organization_name ?? $partner->name) }}" required />
            @error('organization_name')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label class="form-label" for="registration_number">Registration / Tax ID</label>
            <input type="text" id="registration_number" name="registration_number" class="form-input @error('registration_number') form-input--error @enderror" value="{{ old('registration_number', $profile->registration_number ?? '') }}" placeholder="e.g. CPR/2026/12345" />
            @error('registration_number')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>
        </div>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="industry">Industry Sector <span class="required-indicator">*</span></label>
            <input type="text" id="industry" name="industry" class="form-input @error('industry') form-input--error @enderror" value="{{ old('industry', $profile->industry ?? 'Technology & Systems') }}" required />
            @error('industry')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label class="form-label" for="website_url">Website URL</label>
            <input type="url" id="website_url" name="website_url" class="form-input @error('website_url') form-input--error @enderror" value="{{ old('website_url', $profile->website_url ?? '') }}" placeholder="https://partnerenterprise.com" />
            @error('website_url')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="description">Company Profile Description</label>
          <textarea id="description" name="description" class="form-input @error('description') form-input--error @enderror" rows="4" placeholder="Brief executive summary of capabilities, collaboration domain, or strategic partnership...">{{ old('description', $profile->description ?? '') }}</textarea>
          @error('description')
            <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
          @enderror
        </div>
      </div>

      {{-- Section 2: Representative Contact --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">
          <x-icon name="person" class="ui-icon" style="color: var(--navy-primary);" />
          <span>2. Representative & Contact Channels</span>
        </h3>
        <p class="edit-form-section__subtitle">
          Primary liaison point of contact, corporate address, and telecommunications.
        </p>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="name">Lead Representative Name <span class="required-indicator">*</span></label>
            <input type="text" id="name" name="name" class="form-input @error('name') form-input--error @enderror" value="{{ old('name', $partner->name) }}" required />
            @error('name')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label class="form-label" for="contact_email">Official Contact Email <span class="required-indicator">*</span></label>
            <input type="email" id="contact_email" name="contact_email" class="form-input @error('contact_email') form-input--error @enderror" value="{{ old('contact_email', $profile->contact_email ?? $partner->email) }}" required />
            @error('contact_email')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>
        </div>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="phone">Phone Number</label>
            <input type="text" id="phone" name="phone" class="form-input @error('phone') form-input--error @enderror" value="{{ old('phone', $partner->phone) }}" placeholder="+254 700 000 000" />
            @error('phone')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label class="form-label" for="address">Headquarters Address</label>
            <input type="text" id="address" name="address" class="form-input @error('address') form-input--error @enderror" value="{{ old('address', $profile->address ?? '') }}" placeholder="Building, Street, Suite" />
            @error('address')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>
        </div>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="city">City</label>
            <input type="text" id="city" name="city" class="form-input @error('city') form-input--error @enderror" value="{{ old('city', $profile->city ?? 'Nairobi') }}" />
            @error('city')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label class="form-label" for="country">Country</label>
            <input type="text" id="country" name="country" class="form-input @error('country') form-input--error @enderror" value="{{ old('country', $profile->country ?? 'Kenya') }}" />
            @error('country')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>
        </div>
      </div>

      {{-- Section 3: Status & Visibility --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">
          <x-icon name="settings" class="ui-icon" style="color: var(--navy-primary);" />
          <span>3. Account Status & Directory Visibility</span>
        </h3>
        <p class="edit-form-section__subtitle">
          Administrative account lifecycle stage and public website showcase.
        </p>

        <div class="form-row--2col" style="align-items: center;">
          <div class="form-group">
            <label class="form-label" for="status">Account Status <span class="required-indicator">*</span></label>
            <select id="status" name="status" class="form-input @error('status') form-input--error @enderror" required>
              <option value="active" {{ old('status', $partner->status->value) === 'active' ? 'selected' : '' }}>Active Partner</option>
              <option value="pending_invitation" {{ old('status', $partner->status->value) === 'pending_invitation' ? 'selected' : '' }}>Pending Invitation</option>
              <option value="suspended" {{ old('status', $partner->status->value) === 'suspended' ? 'selected' : '' }}>Suspended</option>
            </select>
            @error('status')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group" style="padding-top: 0.75rem;">
            <label class="form-check">
              <input type="checkbox" name="is_published" value="1" {{ old('is_published', $profile->is_published ?? true) ? 'checked' : '' }} />
              <span>Show in public partner directory (/network)</span>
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
        <a href="{{ route('admin.partners.index') }}" class="secondary-button">
          Cancel
        </a>
      </div>
    </form>
  </div>
</div>
@endsection
