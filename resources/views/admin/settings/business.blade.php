@extends('layouts.admin')

@section('title', 'Business & Brand Configuration')

@section('content')
<x-admin.edit-header
  title="Business & Brand Configuration"
  subtitle="Manage corporate identity, verified contact channels, headquarters address, hero copywriting, and search engine metadata."
  :breadcrumbs="[
    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
    ['label' => 'Settings'],
    ['label' => 'Business Identity & Brand'],
  ]"
  :back-url="route('admin.dashboard')"
  back-label="Back to Dashboard"
/>

<div class="content-panel edit-page-panel">
  <div class="panel-body">
    <form method="POST" action="{{ route('admin.settings.business.update') }}">
      @csrf
      @method('PUT')

      {{-- Section 1: Business Identity --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">
          <x-icon name="business" class="ui-icon" style="color: var(--navy-primary);" />
          <span>1. General Business Identity</span>
        </h3>
        <p class="edit-form-section__subtitle">
          Core corporate registration name, branding tagline, and high-level organizational narrative.
        </p>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="business_name">Business Legal Name <span class="required-indicator">*</span></label>
            <input type="text" id="business_name" name="business_name" class="form-input @error('business_name') form-input--error @enderror" value="{{ old('business_name', $settings['business_name']) }}" required />
            @error('business_name')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label class="form-label" for="business_tagline">Business Tagline <span class="required-indicator">*</span></label>
            <input type="text" id="business_tagline" name="business_tagline" class="form-input @error('business_tagline') form-input--error @enderror" value="{{ old('business_tagline', $settings['business_tagline']) }}" required />
            @error('business_tagline')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="business_description">Business Profile / Executive Summary</label>
          <textarea id="business_description" name="business_description" class="form-input @error('business_description') form-input--error @enderror" rows="3">{{ old('business_description', $settings['business_description']) }}</textarea>
          @error('business_description')
            <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
          @enderror
        </div>
      </div>

      {{-- Section 2: Contact Channels --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">
          <x-icon name="mail" class="ui-icon" style="color: var(--navy-primary);" />
          <span>2. Corporate Contact Channels</span>
        </h3>
        <p class="edit-form-section__subtitle">
          Inbound customer inquiry emails, direct telecommunication lines, and instant messaging.
        </p>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="business_email">Primary Business Email <span class="required-indicator">*</span></label>
            <input type="email" id="business_email" name="business_email" class="form-input @error('business_email') form-input--error @enderror" value="{{ old('business_email', $settings['business_email']) }}" required />
            @error('business_email')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label class="form-label" for="support_email">Client Support / Operations Email</label>
            <input type="email" id="support_email" name="support_email" class="form-input @error('support_email') form-input--error @enderror" value="{{ old('support_email', $settings['support_email']) }}" />
            @error('support_email')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>
        </div>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="business_phone">Primary Telephone Number <span class="required-indicator">*</span></label>
            <input type="text" id="business_phone" name="business_phone" class="form-input @error('business_phone') form-input--error @enderror" value="{{ old('business_phone', $settings['business_phone']) }}" required />
            @error('business_phone')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label class="form-label" for="business_whatsapp">WhatsApp Contact Number</label>
            <input type="text" id="business_whatsapp" name="business_whatsapp" class="form-input @error('business_whatsapp') form-input--error @enderror" value="{{ old('business_whatsapp', $settings['business_whatsapp']) }}" placeholder="+254 700 000 000" />
            @error('business_whatsapp')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>
        </div>
      </div>

      {{-- Section 3: Headquarters & Operations --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">
          <x-icon name="location" class="ui-icon" style="color: var(--navy-primary);" />
          <span>3. Headquarters & Operating Hours</span>
        </h3>
        <p class="edit-form-section__subtitle">
          Primary physical location and official administrative business hours.
        </p>

        <div class="form-group">
          <label class="form-label" for="business_address">Headquarters Street Address <span class="required-indicator">*</span></label>
          <input type="text" id="business_address" name="business_address" class="form-input @error('business_address') form-input--error @enderror" value="{{ old('business_address', $settings['business_address']) }}" required />
          @error('business_address')
            <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
          @enderror
        </div>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="business_city">City <span class="required-indicator">*</span></label>
            <input type="text" id="business_city" name="business_city" class="form-input @error('business_city') form-input--error @enderror" value="{{ old('business_city', $settings['business_city']) }}" required />
            @error('business_city')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label class="form-label" for="business_county">County / State / Region</label>
            <input type="text" id="business_county" name="business_county" class="form-input @error('business_county') form-input--error @enderror" value="{{ old('business_county', $settings['business_county']) }}" />
            @error('business_county')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>
        </div>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="business_country">Country <span class="required-indicator">*</span></label>
            <input type="text" id="business_country" name="business_country" class="form-input @error('business_country') form-input--error @enderror" value="{{ old('business_country', $settings['business_country']) }}" required />
            @error('business_country')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label class="form-label" for="business_postal_code">Postal Code / P.O. Box</label>
            <input type="text" id="business_postal_code" name="business_postal_code" class="form-input @error('business_postal_code') form-input--error @enderror" value="{{ old('business_postal_code', $settings['business_postal_code']) }}" />
            @error('business_postal_code')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>
        </div>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="google_maps_url">Google Maps Location URL (HTTPS)</label>
            <input type="url" id="google_maps_url" name="google_maps_url" class="form-input @error('google_maps_url') form-input--error @enderror" value="{{ old('google_maps_url', $settings['google_maps_url']) }}" placeholder="https://maps.google.com/?q=..." />
            @error('google_maps_url')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label class="form-label" for="business_office_hours">Business Operating Hours <span class="required-indicator">*</span></label>
            <input type="text" id="business_office_hours" name="business_office_hours" class="form-input @error('business_office_hours') form-input--error @enderror" value="{{ old('business_office_hours', $settings['business_office_hours']) }}" required />
            @error('business_office_hours')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>
        </div>
      </div>

      {{-- Section 4: Hero Composition --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">
          <x-icon name="dashboard" class="ui-icon" style="color: var(--navy-primary);" />
          <span>4. Hero Visual Composition Copy</span>
        </h3>
        <p class="edit-form-section__subtitle">
          Prominent headlines, kickers, and call-to-action buttons on the homepage hero section.
        </p>

        <div class="form-group">
          <label class="form-label" for="hero_badge">Hero Kicker / Badge <span class="required-indicator">*</span></label>
          <input type="text" id="hero_badge" name="hero_badge" class="form-input @error('hero_badge') form-input--error @enderror" value="{{ old('hero_badge', $settings['hero_badge']) }}" required />
          @error('hero_badge')
            <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
          @enderror
        </div>

        <div class="form-group">
          <label class="form-label" for="hero_headline">Hero Headline <span class="required-indicator">*</span></label>
          <input type="text" id="hero_headline" name="hero_headline" class="form-input @error('hero_headline') form-input--error @enderror" value="{{ old('hero_headline', $settings['hero_headline']) }}" required />
          @error('hero_headline')
            <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
          @enderror
        </div>

        <div class="form-group">
          <label class="form-label" for="hero_subheadline">Hero Subheadline / Mission <span class="required-indicator">*</span></label>
          <textarea id="hero_subheadline" name="hero_subheadline" class="form-input @error('hero_subheadline') form-input--error @enderror" rows="3" required>{{ old('hero_subheadline', $settings['hero_subheadline']) }}</textarea>
          @error('hero_subheadline')
            <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
          @enderror
        </div>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="hero_primary_cta_text">Primary Button Text <span class="required-indicator">*</span></label>
            <input type="text" id="hero_primary_cta_text" name="hero_primary_cta_text" class="form-input @error('hero_primary_cta_text') form-input--error @enderror" value="{{ old('hero_primary_cta_text', $settings['hero_primary_cta_text']) }}" required />
            @error('hero_primary_cta_text')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label class="form-label" for="hero_secondary_cta_text">Secondary Button Text <span class="required-indicator">*</span></label>
            <input type="text" id="hero_secondary_cta_text" name="hero_secondary_cta_text" class="form-input @error('hero_secondary_cta_text') form-input--error @enderror" value="{{ old('hero_secondary_cta_text', $settings['hero_secondary_cta_text']) }}" required />
            @error('hero_secondary_cta_text')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>
        </div>
      </div>

      {{-- Section 5: Search Engine Optimization --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">
          <x-icon name="search" class="ui-icon" style="color: var(--navy-primary);" />
          <span>5. Search Engine Optimization (SEO)</span>
        </h3>
        <p class="edit-form-section__subtitle">
          Default meta titles and descriptions populated when individual pages do not specify overrides.
        </p>

        <div class="form-group">
          <label class="form-label" for="meta_title">Default Page Title <span class="required-indicator">*</span></label>
          <input type="text" id="meta_title" name="meta_title" class="form-input @error('meta_title') form-input--error @enderror" value="{{ old('meta_title', $settings['meta_title']) }}" required />
          @error('meta_title')
            <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
          @enderror
        </div>

        <div class="form-group">
          <label class="form-label" for="meta_description">Default Meta Description <span class="required-indicator">*</span></label>
          <textarea id="meta_description" name="meta_description" class="form-input @error('meta_description') form-input--error @enderror" rows="3" required>{{ old('meta_description', $settings['meta_description']) }}</textarea>
          @error('meta_description')
            <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
          @enderror
        </div>
      </div>

      {{-- Form Actions --}}
      <div class="edit-form-actions">
        <button type="submit" class="primary-button">
          <x-icon name="check" class="btn-icon" />
          <span>Save Changes to Database</span>
        </button>
        <a href="{{ route('admin.dashboard') }}" class="secondary-button">
          Cancel
        </a>
      </div>
    </form>
  </div>
</div>
@endsection
