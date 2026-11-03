@extends('layouts.admin')

@section('title', 'Addresses & Locations Configuration')

@section('content')
<div class="dashboard-header-block">
  <div>
    <h1 class="page-heading">Corporate Addresses & Office Locations</h1>
    <p class="page-subheading">Manage physical headquarters, regional offices, and branch locations displayed on contact pages and structured schemas.</p>
  </div>
</div>

<div class="dashboard-split-grid">
  <div class="content-panel">
    <div class="panel-header">
      <h2 class="panel-title">Registered Office Locations</h2>
    </div>
    <div class="panel-body">
      @if ($addresses->isEmpty())
        <div class="empty-state">
          <p>No addresses registered yet. Use the form on the right to add your primary office location.</p>
        </div>
      @else
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Location & Label</th>
                <th>Contact Details</th>
                <th>Status</th>
                <th style="text-align: right;">Actions</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($addresses as $address)
                <tr>
                  <td>
                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                      <x-icon name="location" class="table-action-icon" style="color: var(--navy-primary);" />
                      <strong>{{ $address->address_label }}</strong>
                      @if ($address->is_primary)
                        <span class="status-pill status-pill--active" style="background: #e0e7ff; color: #1e3a8a; font-weight: 700;">PRIMARY</span>
                      @endif
                    </div>
                    <div style="font-size: 0.85rem; color: #475569;">
                      {{ $address->address_line }}, {{ $address->city }}@if ($address->county), {{ $address->county }}@endif, {{ $address->country }}
                      @if ($address->postal_code) ({{ $address->postal_code }}) @endif
                    </div>
                    @if ($address->map_url)
                      <a href="{{ $address->map_url }}" target="_blank" rel="noopener noreferrer" style="font-size: 0.78rem; color: #2563eb; display: inline-flex; align-items: center; gap: 0.25rem; margin-top: 0.25rem;">
                        <span>View Google Map</span> &nearr;
                      </a>
                    @endif
                  </td>
                  <td>
                    @if ($address->phone)
                      <div style="font-size: 0.82rem; color: #1e293b;">
                        <strong>Tel:</strong> <a href="tel:{{ $address->phone }}">{{ $address->phone }}</a>
                      </div>
                    @endif
                    @if ($address->email)
                      <div style="font-size: 0.82rem; color: #1e293b;">
                        <strong>Email:</strong> <a href="mailto:{{ $address->email }}">{{ $address->email }}</a>
                      </div>
                    @endif
                    @if (!$address->phone && !$address->email)
                      <span style="font-size: 0.8rem; color: #94a3b8;">No direct line</span>
                    @endif
                    <div style="font-size: 0.75rem; color: #94a3b8; margin-top: 0.25rem;">
                      Order: {{ $address->display_order }}
                    </div>
                  </td>
                  <td>
                    @if ($address->is_active)
                      <span class="status-pill status-pill--active">Active</span>
                    @else
                      <span class="status-pill" style="background: #f1f5f9; color: #475569;">Disabled</span>
                    @endif
                  </td>
                  <td style="text-align: right;">
                    <div style="display: flex; gap: 0.35rem; justify-content: flex-end; align-items: center; flex-wrap: wrap;">
                      @if (!$address->is_primary)
                        <form method="POST" action="{{ route('admin.settings.addresses.primary', $address) }}" style="display: inline;">
                          @csrf
                          <button type="submit" class="secondary-button" style="padding: 0.3rem 0.5rem; font-size: 0.75rem;" title="Make this the official headquarters">
                            Set Primary
                          </button>
                        </form>
                      @endif

                      <form method="POST" action="{{ route('admin.settings.addresses.toggle', $address) }}" style="display: inline;">
                        @csrf
                        <button type="submit" class="secondary-button" style="padding: 0.3rem 0.5rem; font-size: 0.75rem;">
                          {{ $address->is_active ? 'Disable' : 'Enable' }}
                        </button>
                      </form>

                      <form method="POST" action="{{ route('admin.settings.addresses.destroy', $address) }}" onsubmit="return confirm('Delete {{ $address->address_label }}?');" style="display: inline;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="secondary-button" style="padding: 0.3rem 0.5rem; font-size: 0.75rem; color: #dc2626; border-color: #fca5a5;">
                          Remove
                        </button>
                      </form>
                    </div>

                    {{-- Collapsible Edit Form --}}
                    <details style="margin-top: 0.5rem; text-align: left;">
                      <summary style="font-size: 0.75rem; color: var(--navy-primary); cursor: pointer; text-decoration: underline;">
                        Edit Details
                      </summary>
                      <form method="POST" action="{{ route('admin.settings.addresses.update', $address) }}" style="margin-top: 0.75rem; padding: 0.75rem; background: #f8fafc; border-radius: 6px; border: 1px solid #e2e8f0;">
                        @csrf
                        @method('PUT')

                        <div class="form-group" style="margin-bottom: 0.5rem;">
                          <label class="form-label" style="font-size: 0.75rem;">Location Label <span class="required-indicator">*</span></label>
                          <input type="text" name="address_label" class="form-input" style="font-size: 0.8rem; padding: 0.4rem;" value="{{ old('address_label', $address->address_label) }}" required />
                        </div>

                        <div class="form-group" style="margin-bottom: 0.5rem;">
                          <label class="form-label" style="font-size: 0.75rem;">Street Address <span class="required-indicator">*</span></label>
                          <input type="text" name="address_line" class="form-input" style="font-size: 0.8rem; padding: 0.4rem;" value="{{ old('address_line', $address->address_line) }}" required />
                        </div>

                        <div class="form-row--2col" style="gap: 0.5rem;">
                          <div class="form-group" style="margin-bottom: 0.5rem;">
                            <label class="form-label" style="font-size: 0.75rem;">City <span class="required-indicator">*</span></label>
                            <input type="text" name="city" class="form-input" style="font-size: 0.8rem; padding: 0.4rem;" value="{{ old('city', $address->city) }}" required />
                          </div>
                          <div class="form-group" style="margin-bottom: 0.5rem;">
                            <label class="form-label" style="font-size: 0.75rem;">County</label>
                            <input type="text" name="county" class="form-input" style="font-size: 0.8rem; padding: 0.4rem;" value="{{ old('county', $address->county) }}" />
                          </div>
                        </div>

                        <div class="form-row--2col" style="gap: 0.5rem;">
                          <div class="form-group" style="margin-bottom: 0.5rem;">
                            <label class="form-label" style="font-size: 0.75rem;">Country <span class="required-indicator">*</span></label>
                            <input type="text" name="country" class="form-input" style="font-size: 0.8rem; padding: 0.4rem;" value="{{ old('country', $address->country) }}" required />
                          </div>
                          <div class="form-group" style="margin-bottom: 0.5rem;">
                            <label class="form-label" style="font-size: 0.75rem;">Postal Code</label>
                            <input type="text" name="postal_code" class="form-input" style="font-size: 0.8rem; padding: 0.4rem;" value="{{ old('postal_code', $address->postal_code) }}" />
                          </div>
                        </div>

                        <div class="form-row--2col" style="gap: 0.5rem;">
                          <div class="form-group" style="margin-bottom: 0.5rem;">
                            <label class="form-label" style="font-size: 0.75rem;">Phone</label>
                            <input type="text" name="phone" class="form-input" style="font-size: 0.8rem; padding: 0.4rem;" value="{{ old('phone', $address->phone) }}" />
                          </div>
                          <div class="form-group" style="margin-bottom: 0.5rem;">
                            <label class="form-label" style="font-size: 0.75rem;">Email</label>
                            <input type="email" name="email" class="form-input" style="font-size: 0.8rem; padding: 0.4rem;" value="{{ old('email', $address->email) }}" />
                          </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 0.5rem;">
                          <label class="form-label" style="font-size: 0.75rem;">Google Maps URL (HTTPS)</label>
                          <input type="url" name="map_url" class="form-input" style="font-size: 0.8rem; padding: 0.4rem;" value="{{ old('map_url', $address->map_url) }}" placeholder="https://maps.google.com/..." />
                        </div>

                        <div class="form-row--2col" style="gap: 0.5rem; align-items: center;">
                          <div class="form-group" style="margin-bottom: 0.5rem;">
                            <label class="form-label" style="font-size: 0.75rem;">Order Index</label>
                            <input type="number" name="display_order" class="form-input" style="font-size: 0.8rem; padding: 0.4rem;" value="{{ old('display_order', $address->display_order) }}" min="0" />
                          </div>
                          <div class="form-group" style="margin-bottom: 0.5rem; display: flex; gap: 1rem; padding-top: 1rem;">
                            <label style="font-size: 0.75rem; display: flex; align-items: center; gap: 0.35rem;">
                              <input type="checkbox" name="is_primary" value="1" {{ $address->is_primary ? 'checked' : '' }} />
                              <span>Primary</span>
                            </label>
                            <label style="font-size: 0.75rem; display: flex; align-items: center; gap: 0.35rem;">
                              <input type="checkbox" name="is_active" value="1" {{ $address->is_active ? 'checked' : '' }} />
                              <span>Active</span>
                            </label>
                          </div>
                        </div>

                        <div style="margin-top: 0.5rem;">
                          <button type="submit" class="primary-button" style="padding: 0.4rem 0.8rem; font-size: 0.8rem;">
                            Save Changes
                          </button>
                        </div>
                      </form>
                    </details>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>
  </div>

  <div class="content-panel">
    <div class="panel-header">
      <h2 class="panel-title">Add New Address / Location</h2>
    </div>
    <div class="panel-body">
      <form method="POST" action="{{ route('admin.settings.addresses.store') }}">
        @csrf

        <div class="form-group">
          <label class="form-label" for="address_label">Location Label <span class="required-indicator">*</span></label>
          <input type="text" id="address_label" name="address_label" class="form-input" placeholder="e.g. Headquarters, Engineering Hub, Westlands Branch" value="{{ old('address_label') }}" required />
        </div>

        <div class="form-group">
          <label class="form-label" for="address_line">Street Address / Building <span class="required-indicator">*</span></label>
          <input type="text" id="address_line" name="address_line" class="form-input" placeholder="e.g. Delta Corner Annex, Ring Road" value="{{ old('address_line') }}" required />
        </div>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="city">City <span class="required-indicator">*</span></label>
            <input type="text" id="city" name="city" class="form-input" placeholder="e.g. Nairobi" value="{{ old('city', 'Nairobi') }}" required />
          </div>

          <div class="form-group">
            <label class="form-label" for="county">County / Region</label>
            <input type="text" id="county" name="county" class="form-input" placeholder="e.g. Nairobi County" value="{{ old('county') }}" />
          </div>
        </div>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="country">Country <span class="required-indicator">*</span></label>
            <input type="text" id="country" name="country" class="form-input" placeholder="e.g. Kenya" value="{{ old('country', 'Kenya') }}" required />
          </div>

          <div class="form-group">
            <label class="form-label" for="postal_code">Postal Code</label>
            <input type="text" id="postal_code" name="postal_code" class="form-input" placeholder="e.g. 00100" value="{{ old('postal_code') }}" />
          </div>
        </div>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="phone">Direct Location Phone</label>
            <input type="text" id="phone" name="phone" class="form-input" placeholder="+254 700 000 000" value="{{ old('phone') }}" />
          </div>

          <div class="form-group">
            <label class="form-label" for="email">Direct Location Email</label>
            <input type="email" id="email" name="email" class="form-input" placeholder="nairobi@thetechcraft.co.ke" value="{{ old('email') }}" />
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="map_url">Google Maps Location Link (HTTPS)</label>
          <input type="url" id="map_url" name="map_url" class="form-input" placeholder="https://maps.google.com/?q=..." value="{{ old('map_url') }}" />
        </div>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="display_order">Display Order Index</label>
            <input type="number" id="display_order" name="display_order" class="form-input" value="{{ old('display_order', 0) }}" min="0" />
          </div>

          <div class="form-group" style="display: flex; gap: 1.5rem; align-items: center; padding-top: 1.75rem;">
            <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.88rem; cursor: pointer;">
              <input type="checkbox" name="is_primary" value="1" {{ old('is_primary') ? 'checked' : '' }} />
              <span>Set as Primary HQ</span>
            </label>

            <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.88rem; cursor: pointer;">
              <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} />
              <span>Active</span>
            </label>
          </div>
        </div>

        <div style="margin-top: 1.5rem;">
          <button type="submit" class="primary-button">
            <x-icon name="check" class="btn-icon" />
            <span>Save Location</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection

