@extends('layouts.admin')

@section('title', 'Business & Brand Settings')

@section('content')
<div class="dashboard-header-block">
  <div>
    <h1 class="page-heading">Business & Brand Configuration</h1>
    <p class="page-subheading">Control corporate contact details, operating hours, hero typography, and meta tags stored in MySQL.</p>
  </div>
</div>

<div class="content-panel" style="max-width: 900px;">
  <div class="panel-body">
    <form method="POST" action="{{ route('admin.settings.business.update') }}">
      @csrf
      @method('PUT')

      <h3 style="margin-top: 0; margin-bottom: 1rem; color: var(--navy-primary); font-size: 1.15rem; border-bottom: 2px solid #f1f5f9; padding-bottom: 0.5rem;">
        General Business Identity
      </h3>

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="business_name">Business Legal Name <span class="required-indicator">*</span></label>
          <input type="text" id="business_name" name="business_name" class="form-input" value="{{ old('business_name', $settings['business_name']) }}" required />
        </div>

        <div class="form-group">
          <label class="form-label" for="business_tagline">Business Tagline <span class="required-indicator">*</span></label>
          <input type="text" id="business_tagline" name="business_tagline" class="form-input" value="{{ old('business_tagline', $settings['business_tagline']) }}" required />
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="business_description">Business Profile / Executive Summary</label>
        <textarea id="business_description" name="business_description" class="form-input" rows="2">{{ old('business_description', $settings['business_description']) }}</textarea>
      </div>

      <h3 style="margin-top: 2rem; margin-bottom: 1rem; color: var(--navy-primary); font-size: 1.15rem; border-bottom: 2px solid #f1f5f9; padding-bottom: 0.5rem;">
        Corporate Contact Channels
      </h3>

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="business_email">Primary Business Email <span class="required-indicator">*</span></label>
          <input type="email" id="business_email" name="business_email" class="form-input" value="{{ old('business_email', $settings['business_email']) }}" required />
        </div>

        <div class="form-group">
          <label class="form-label" for="support_email">Client Support / Operations Email</label>
          <input type="email" id="support_email" name="support_email" class="form-input" value="{{ old('support_email', $settings['support_email']) }}" />
        </div>
      </div>

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="business_phone">Primary Telephone Number <span class="required-indicator">*</span></label>
          <input type="text" id="business_phone" name="business_phone" class="form-input" value="{{ old('business_phone', $settings['business_phone']) }}" required />
        </div>

        <div class="form-group">
          <label class="form-label" for="business_whatsapp">WhatsApp Contact Number</label>
          <input type="text" id="business_whatsapp" name="business_whatsapp" class="form-input" value="{{ old('business_whatsapp', $settings['business_whatsapp']) }}" placeholder="+254 700 000 000" />
        </div>
      </div>

      <h3 style="margin-top: 2rem; margin-bottom: 1rem; color: var(--navy-primary); font-size: 1.15rem; border-bottom: 2px solid #f1f5f9; padding-bottom: 0.5rem;">
        Headquarters & Operating Hours
      </h3>

      <div class="form-group">
        <label class="form-label" for="business_address">Headquarters Street Address <span class="required-indicator">*</span></label>
        <input type="text" id="business_address" name="business_address" class="form-input" value="{{ old('business_address', $settings['business_address']) }}" required />
      </div>

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="business_city">City <span class="required-indicator">*</span></label>
          <input type="text" id="business_city" name="business_city" class="form-input" value="{{ old('business_city', $settings['business_city']) }}" required />
        </div>

        <div class="form-group">
          <label class="form-label" for="business_county">County / State / Region</label>
          <input type="text" id="business_county" name="business_county" class="form-input" value="{{ old('business_county', $settings['business_county']) }}" />
        </div>
      </div>

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="business_country">Country <span class="required-indicator">*</span></label>
          <input type="text" id="business_country" name="business_country" class="form-input" value="{{ old('business_country', $settings['business_country']) }}" required />
        </div>

        <div class="form-group">
          <label class="form-label" for="business_postal_code">Postal Code / P.O. Box</label>
          <input type="text" id="business_postal_code" name="business_postal_code" class="form-input" value="{{ old('business_postal_code', $settings['business_postal_code']) }}" />
        </div>
      </div>

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="google_maps_url">Google Maps Location URL (HTTPS)</label>
          <input type="url" id="google_maps_url" name="google_maps_url" class="form-input" value="{{ old('google_maps_url', $settings['google_maps_url']) }}" placeholder="https://maps.google.com/?q=..." />
        </div>

        <div class="form-group">
          <label class="form-label" for="business_office_hours">Business Operating Hours <span class="required-indicator">*</span></label>
          <input type="text" id="business_office_hours" name="business_office_hours" class="form-input" value="{{ old('business_office_hours', $settings['business_office_hours']) }}" required />
        </div>
      </div>

      <h3 style="margin-top: 2rem; margin-bottom: 1rem; color: var(--navy-primary); font-size: 1.15rem; border-bottom: 2px solid #f1f5f9; padding-bottom: 0.5rem;">
        Hero Visual Composition Copy
      </h3>

      <div class="form-group">
        <label class="form-label" for="hero_badge">Hero Kicker / Badge <span class="required-indicator">*</span></label>
        <input type="text" id="hero_badge" name="hero_badge" class="form-input" value="{{ old('hero_badge', $settings['hero_badge']) }}" required />
      </div>

      <div class="form-group">
        <label class="form-label" for="hero_headline">Hero Headline <span class="required-indicator">*</span></label>
        <input type="text" id="hero_headline" name="hero_headline" class="form-input" value="{{ old('hero_headline', $settings['hero_headline']) }}" required />
      </div>

      <div class="form-group">
        <label class="form-label" for="hero_subheadline">Hero Subheadline / Mission <span class="required-indicator">*</span></label>
        <textarea id="hero_subheadline" name="hero_subheadline" class="form-input" rows="3" required>{{ old('hero_subheadline', $settings['hero_subheadline']) }}</textarea>
      </div>

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="hero_primary_cta_text">Primary Button Text <span class="required-indicator">*</span></label>
          <input type="text" id="hero_primary_cta_text" name="hero_primary_cta_text" class="form-input" value="{{ old('hero_primary_cta_text', $settings['hero_primary_cta_text']) }}" required />
        </div>

        <div class="form-group">
          <label class="form-label" for="hero_secondary_cta_text">Secondary Button Text <span class="required-indicator">*</span></label>
          <input type="text" id="hero_secondary_cta_text" name="hero_secondary_cta_text" class="form-input" value="{{ old('hero_secondary_cta_text', $settings['hero_secondary_cta_text']) }}" required />
        </div>
      </div>

      <h3 style="margin-top: 2rem; margin-bottom: 1rem; color: var(--navy-primary); font-size: 1.15rem; border-bottom: 2px solid #f1f5f9; padding-bottom: 0.5rem;">
        Global Search Engine Optimization (SEO)
      </h3>

      <div class="form-group">
        <label class="form-label" for="meta_title">Default Page Title <span class="required-indicator">*</span></label>
        <input type="text" id="meta_title" name="meta_title" class="form-input" value="{{ old('meta_title', $settings['meta_title']) }}" required />
      </div>

      <div class="form-group">
        <label class="form-label" for="meta_description">Default Meta Description <span class="required-indicator">*</span></label>
        <textarea id="meta_description" name="meta_description" class="form-input" rows="2" required>{{ old('meta_description', $settings['meta_description']) }}</textarea>
      </div>

      <div style="margin-top: 2rem;">
        <button type="submit" class="primary-button">
          <x-icon name="check" class="btn-icon" />
          <span>Save Changes to Database</span>
        </button>
      </div>
    </form>
  </div>
</div>
@endsection
