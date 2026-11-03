@extends('layouts.admin')

@section('title', 'Edit Partner - ' . $partner->name)

@section('content')
<div class="dashboard-header-block">
  <div>
    <a href="{{ route('admin.partners.index') }}" class="back-link">
      &larr; Back to Partners
    </a>
    <h1 class="page-heading">Edit Business Partner</h1>
    <p class="page-subheading">Update company credentials, representative details, and directory status.</p>
  </div>
</div>

<div class="content-panel" style="max-width: 860px;">
  <div class="panel-body">
    <form method="POST" action="{{ route('admin.partners.update', $partner) }}">
      @csrf
      @method('PUT')

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="organization_name">Organization Name <span class="required-indicator">*</span></label>
          <input type="text" id="organization_name" name="organization_name" class="form-input" value="{{ old('organization_name', $profile->organization_name ?? $partner->name) }}" required />
        </div>

        <div class="form-group">
          <label class="form-label" for="registration_number">Registration / Tax ID</label>
          <input type="text" id="registration_number" name="registration_number" class="form-input" value="{{ old('registration_number', $profile->registration_number ?? '') }}" />
        </div>
      </div>

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="industry">Industry Sector <span class="required-indicator">*</span></label>
          <input type="text" id="industry" name="industry" class="form-input" value="{{ old('industry', $profile->industry ?? 'Technology & Systems') }}" required />
        </div>

        <div class="form-group">
          <label class="form-label" for="website_url">Website URL</label>
          <input type="url" id="website_url" name="website_url" class="form-input" value="{{ old('website_url', $profile->website_url ?? '') }}" />
        </div>
      </div>

      <h3 style="margin-top: 1.5rem; margin-bottom: 1rem; color: var(--navy-primary); font-size: 1.05rem; border-bottom: 1px solid #f1f5f9; padding-bottom: 0.35rem;">
        Representative Contact
      </h3>

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="name">Lead Representative Name <span class="required-indicator">*</span></label>
          <input type="text" id="name" name="name" class="form-input" value="{{ old('name', $partner->name) }}" required />
        </div>

        <div class="form-group">
          <label class="form-label" for="contact_email">Official Contact Email <span class="required-indicator">*</span></label>
          <input type="email" id="contact_email" name="contact_email" class="form-input" value="{{ old('contact_email', $profile->contact_email ?? $partner->email) }}" required />
        </div>
      </div>

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="phone">Phone Number</label>
          <input type="text" id="phone" name="phone" class="form-input" value="{{ old('phone', $partner->phone) }}" />
        </div>

        <div class="form-group">
          <label class="form-label" for="status">Account Status <span class="required-indicator">*</span></label>
          <select id="status" name="status" class="form-input" required>
            <option value="active" {{ old('status', $partner->status->value) === 'active' ? 'selected' : '' }}>Active</option>
            <option value="pending_invitation" {{ old('status', $partner->status->value) === 'pending_invitation' ? 'selected' : '' }}>Pending Invitation</option>
            <option value="suspended" {{ old('status', $partner->status->value) === 'suspended' ? 'selected' : '' }}>Suspended</option>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="address">Headquarters Address</label>
        <input type="text" id="address" name="address" class="form-input" value="{{ old('address', $profile->address ?? '') }}" />
      </div>

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="city">City</label>
          <input type="text" id="city" name="city" class="form-input" value="{{ old('city', $profile->city ?? 'Nairobi') }}" />
        </div>

        <div class="form-group">
          <label class="form-label" for="country">Country</label>
          <input type="text" id="country" name="country" class="form-input" value="{{ old('country', $profile->country ?? 'Kenya') }}" />
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="description">Company Profile Description</label>
        <textarea id="description" name="description" class="form-input" rows="4">{{ old('description', $profile->description ?? '') }}</textarea>
      </div>

      <div class="form-group" style="margin-top: 0.5rem;">
        <label class="form-checkbox" style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
          <input type="checkbox" name="is_published" value="1" {{ old('is_published', $profile->is_published ?? true) ? 'checked' : '' }} />
          <span style="font-weight: 600; color: #1e293b;">Show in public partner directory (/network)</span>
        </label>
      </div>

      <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
        <button type="submit" class="primary-button">
          <x-icon name="check" class="btn-icon" />
          <span>Update Partner</span>
        </button>
        <a href="{{ route('admin.partners.index') }}" class="secondary-button">Cancel</a>
      </div>
    </form>
  </div>
</div>
@endsection
