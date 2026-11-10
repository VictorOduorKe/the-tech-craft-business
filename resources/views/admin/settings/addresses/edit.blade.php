@extends('layouts.admin')

@section('title', 'Edit Address: ' . $address->address_label)

@section('content')
<x-admin.edit-header
  :title="'Edit Location: ' . $address->address_label"
  subtitle="Update physical location details, postal address, contact channels, and public display settings."
  :breadcrumbs="[
    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
    ['label' => 'Addresses & Locations', 'url' => route('admin.settings.addresses')],
    ['label' => $address->address_label],
    ['label' => 'Edit'],
  ]"
  :back-url="route('admin.settings.addresses')"
  back-label="Back to Locations"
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

    <form method="POST" action="{{ route('admin.settings.addresses.update', $address) }}">
      @csrf
      @method('PUT')

      {{-- Section 1: Location Identity --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">
          <x-icon name="location" class="ui-icon" style="color: var(--navy-primary);" />
          <span>1. Location Identity</span>
        </h3>
        <p class="edit-form-section__subtitle">
          Internal and public identifier used to distinguish this physical office or facility.
        </p>

        <div class="form-group">
          <label class="form-label" for="address_label">Location Label <span class="required-indicator">*</span></label>
          <input type="text" id="address_label" name="address_label" class="form-input @error('address_label') form-input--error @enderror" value="{{ old('address_label', $address->address_label) }}" placeholder="e.g. Corporate Headquarters, Nairobi Innovation Hub, Westlands Branch" required />
          <span class="form-hint" style="font-size: 0.8rem; color: #64748b; margin-top: 0.25rem; display: block;">Identifies this location across administrative lists and contact cards.</span>
          @error('address_label')
            <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
          @enderror
        </div>
      </div>

      {{-- Section 2: Address Details --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">
          <x-icon name="business" class="ui-icon" style="color: var(--navy-primary);" />
          <span>2. Address Details</span>
        </h3>
        <p class="edit-form-section__subtitle">
          Physical building, street address, and administrative geographical jurisdictions.
        </p>

        <div class="form-group">
          <label class="form-label" for="address_line">Street Address / Building & Floor <span class="required-indicator">*</span></label>
          <input type="text" id="address_line" name="address_line" class="form-input @error('address_line') form-input--error @enderror" value="{{ old('address_line', $address->address_line) }}" placeholder="e.g. The Mirage Tower 2, 8th Floor, Chiromo Road" required />
          @error('address_line')
            <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
          @enderror
        </div>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="city">City / Municipality <span class="required-indicator">*</span></label>
            <input type="text" id="city" name="city" class="form-input @error('city') form-input--error @enderror" value="{{ old('city', $address->city) }}" placeholder="e.g. Nairobi" required />
            @error('city')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label class="form-label" for="county">County / State / Province</label>
            <input type="text" id="county" name="county" class="form-input @error('county') form-input--error @enderror" value="{{ old('county', $address->county) }}" placeholder="e.g. Nairobi County" />
            @error('county')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>
        </div>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="country">Country <span class="required-indicator">*</span></label>
            <input type="text" id="country" name="country" class="form-input @error('country') form-input--error @enderror" value="{{ old('country', $address->country) }}" placeholder="e.g. Kenya" required />
            @error('country')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label class="form-label" for="postal_code">Postal Code / P.O. Box</label>
            <input type="text" id="postal_code" name="postal_code" class="form-input @error('postal_code') form-input--error @enderror" value="{{ old('postal_code', $address->postal_code) }}" placeholder="e.g. 00100" />
            @error('postal_code')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>
        </div>
      </div>

      {{-- Section 3: Contact Information --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">
          <x-icon name="phone" class="ui-icon" style="color: var(--navy-primary);" />
          <span>3. Contact Information</span>
        </h3>
        <p class="edit-form-section__subtitle">
          Direct telephone and email routing dedicated to this specific physical location.
        </p>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="phone">Direct Location Telephone</label>
            <input type="text" id="phone" name="phone" class="form-input @error('phone') form-input--error @enderror" value="{{ old('phone', $address->phone) }}" placeholder="+254 700 000 000" />
            @error('phone')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label class="form-label" for="email">Direct Location Email</label>
            <input type="email" id="email" name="email" class="form-input @error('email') form-input--error @enderror" value="{{ old('email', $address->email) }}" placeholder="nairobi@thetechcraft.co.ke" />
            @error('email')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>
        </div>
      </div>

      {{-- Section 4: Google Maps Information --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">
          <x-icon name="open_in_new" class="ui-icon" style="color: var(--navy-primary);" />
          <span>4. Google Maps Information</span>
        </h3>
        <p class="edit-form-section__subtitle">
          Web navigation link allowing visitors and clients to navigate directly via Google Maps.
        </p>

        <div class="form-group">
          <label class="form-label" for="map_url">Google Maps URL (HTTPS)</label>
          <input type="url" id="map_url" name="map_url" class="form-input @error('map_url') form-input--error @enderror" value="{{ old('map_url', $address->map_url) }}" placeholder="https://maps.google.com/?q=..." />
          <span class="form-hint" style="font-size: 0.8rem; color: #64748b; margin-top: 0.25rem; display: block;">Must begin with https:// and link to an official Google Maps pin or location.</span>
          @error('map_url')
            <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
          @enderror
        </div>
      </div>

      {{-- Section 5: Display and Status Settings --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">
          <x-icon name="settings" class="ui-icon" style="color: var(--navy-primary);" />
          <span>5. Display and Status Settings</span>
        </h3>
        <p class="edit-form-section__subtitle">
          Headquarters designation, display precedence, and public accessibility status.
        </p>

        <div class="form-row--2col" style="align-items: center;">
          <div class="form-group">
            <label class="form-label" for="display_order">Display Sort Order</label>
            <input type="number" id="display_order" name="display_order" class="form-input @error('display_order') form-input--error @enderror" value="{{ old('display_order', $address->display_order) }}" min="0" />
            <span class="form-hint" style="font-size: 0.8rem; color: #64748b; margin-top: 0.25rem; display: block;">Lower numbers appear first in location directory and footer listings.</span>
            @error('display_order')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label class="form-label">Location Flags</label>
            <div style="display: flex; flex-direction: column; gap: 0.75rem; margin-top: 0.25rem;">
              <label class="form-check">
                <input type="checkbox" name="is_primary" value="1" {{ old('is_primary', $address->is_primary) ? 'checked' : '' }} />
                <span>Mark as Primary Headquarters (overrides previous primary)</span>
              </label>

              <label class="form-check">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $address->is_active) ? 'checked' : '' }} />
                <span>Active and publicly visible across website</span>
              </label>
            </div>
          </div>
        </div>
      </div>

      {{-- Form Actions --}}
      <div class="edit-form-actions">
        <button type="submit" class="primary-button">
          <x-icon name="check" class="btn-icon" />
          <span>Save Changes</span>
        </button>
        <a href="{{ route('admin.settings.addresses') }}" class="secondary-button">
          Cancel
        </a>
      </div>
    </form>
  </div>
</div>
@endsection
