@extends('layouts.portal')

@section('title', 'Partner Organization Profile')

@section('portal_nav')
<div class="sidebar-group">
  <span class="sidebar-group-title">Partner Portal</span>
  <a href="{{ route('partner.dashboard') }}" class="sidebar-link {{ request()->routeIs('partner.dashboard') ? 'sidebar-link--active' : '' }}">
    <x-icon name="dashboard" class="sidebar-icon" />
    <span>Dashboard</span>
  </a>
  <a href="{{ route('partner.projects') }}" class="sidebar-link {{ request()->routeIs('partner.projects*') ? 'sidebar-link--active' : '' }}">
    <x-icon name="handshake" class="sidebar-icon" />
    <span>Joint Initiatives</span>
  </a>
  <a href="{{ route('partner.profile') }}" class="sidebar-link {{ request()->routeIs('partner.profile*') ? 'sidebar-link--active' : '' }}">
    <x-icon name="business" class="sidebar-icon" />
    <span>Organization Profile</span>
  </a>
</div>
@endsection

@section('content')
<div class="dashboard-header-block">
  <div>
    <h1 class="page-heading">Partner Organization Profile</h1>
    <p class="page-subheading">Update your official corporate details, business registration numbers, and capabilities statement.</p>
  </div>
</div>

<div class="content-panel" style="max-width: 860px;">
  <div class="panel-body">
    <form method="POST" action="{{ route('partner.profile.update') }}">
      @csrf
      @method('PUT')

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="organization_name">Organization Legal Name <span class="required-indicator">*</span></label>
          <input type="text" id="organization_name" name="organization_name" class="form-input" value="{{ old('organization_name', $profile->organization_name ?? $user->name) }}" required />
        </div>

        <div class="form-group">
          <label class="form-label" for="registration_number">Company Registration / VAT / PIN</label>
          <input type="text" id="registration_number" name="registration_number" class="form-input" value="{{ old('registration_number', $profile->registration_number ?? '') }}" placeholder="e.g. CPR/2024/123456" />
        </div>
      </div>

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="industry">Industry Sector <span class="required-indicator">*</span></label>
          <input type="text" id="industry" name="industry" class="form-input" value="{{ old('industry', $profile->industry ?? 'Technology & Cloud Solutions') }}" required />
        </div>

        <div class="form-group">
          <label class="form-label" for="website_url">Official Website URL</label>
          <input type="url" id="website_url" name="website_url" class="form-input" value="{{ old('website_url', $profile->website_url ?? '') }}" placeholder="https://company.co.ke" />
        </div>
      </div>

      <h3 style="margin-top: 1.5rem; margin-bottom: 1rem; color: var(--navy-primary); font-size: 1.05rem; border-bottom: 1px solid #f1f5f9; padding-bottom: 0.35rem;">
        Official Corporate Contacts
      </h3>

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="contact_email">Designated Contact Email <span class="required-indicator">*</span></label>
          <input type="email" id="contact_email" name="contact_email" class="form-input" value="{{ old('contact_email', $profile->contact_email ?? $user->email) }}" required />
        </div>

        <div class="form-group">
          <label class="form-label" for="contact_phone">Corporate Telephone</label>
          <input type="text" id="contact_phone" name="contact_phone" class="form-input" value="{{ old('contact_phone', $profile->contact_phone ?? $user->phone) }}" placeholder="+254 700 000 000" />
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="address">Physical Headquarters Address</label>
        <input type="text" id="address" name="address" class="form-input" value="{{ old('address', $profile->address ?? '') }}" placeholder="e.g. Parklands Plaza, Nairobi" />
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
        <label class="form-label" for="description">Capabilities & Core Competencies Overview</label>
        <textarea id="description" name="description" class="form-input" rows="5" placeholder="Describe your organization's primary technical capabilities, certifications, and joint venture interests...">{{ old('description', $profile->description ?? '') }}</textarea>
      </div>

      <div style="margin-top: 1.5rem;">
        <button type="submit" class="primary-button">
          <x-icon name="check" class="btn-icon" />
          <span>Save Organization Profile</span>
        </button>
      </div>
    </form>
  </div>
</div>
@endsection
