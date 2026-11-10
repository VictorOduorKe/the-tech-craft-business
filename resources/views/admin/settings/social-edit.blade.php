@extends('layouts.admin')

@section('title', 'Edit Social Channel: ' . $socialLink->label)

@section('content')
<x-admin.edit-header
  :title="'Edit Social Channel: ' . $socialLink->label"
  subtitle="Update official corporate channel destination, accessible label, icon selection, and publishing state."
  :breadcrumbs="[
    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
    ['label' => 'Social Channels', 'url' => route('admin.settings.social')],
    ['label' => $socialLink->label],
    ['label' => 'Edit'],
  ]"
  :back-url="route('admin.settings.social')"
  back-label="Back to Channels"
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

    <form method="POST" action="{{ route('admin.settings.social.update', $socialLink) }}">
      @csrf
      @method('PUT')

      {{-- Section 1: Platform & Identity --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">
          <x-icon name="link" class="ui-icon" style="color: var(--navy-primary);" />
          <span>1. Platform & Label</span>
        </h3>
        <p class="edit-form-section__subtitle">
          Platform identifier and user-facing text displayed on public links and tooltips.
        </p>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="platform">Platform Name <span class="required-indicator">*</span></label>
            <input type="text" id="platform" name="platform" class="form-input @error('platform') form-input--error @enderror" value="{{ old('platform', $socialLink->platform) }}" placeholder="e.g. LinkedIn, GitHub, X (Twitter), YouTube" required />
            @error('platform')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label class="form-label" for="label">Accessible Display Label <span class="required-indicator">*</span></label>
            <input type="text" id="label" name="label" class="form-input @error('label') form-input--error @enderror" value="{{ old('label', $socialLink->label) }}" placeholder="e.g. Follow TheTechCraft on LinkedIn" required />
            @error('label')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>
        </div>
      </div>

      {{-- Section 2: Channel URL & Icon --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">
          <x-icon name="open_in_new" class="ui-icon" style="color: var(--navy-primary);" />
          <span>2. Destination URL & Icon Representation</span>
        </h3>
        <p class="edit-form-section__subtitle">
          Public profile web address and vector iconography.
        </p>

        <div class="form-group">
          <label class="form-label" for="url">Profile / Channel URL (HTTPS) <span class="required-indicator">*</span></label>
          <input type="url" id="url" name="url" class="form-input @error('url') form-input--error @enderror" value="{{ old('url', $socialLink->url) }}" placeholder="https://linkedin.com/company/thetechcraft" required />
          <span class="form-hint" style="font-size: 0.8rem; color: #64748b; margin-top: 0.25rem; display: block;">Must begin with https:// and link directly to your verified organizational profile.</span>
          @error('url')
            <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
          @enderror
        </div>

        <div class="form-group">
          <label class="form-label" for="icon">Vector Icon <span class="required-indicator">*</span></label>
          <select id="icon" name="icon" class="form-input @error('icon') form-input--error @enderror" required>
            @foreach ($icons as $iconName)
              <option value="{{ $iconName }}" {{ old('icon', $socialLink->icon) === $iconName ? 'selected' : '' }}>
                {{ ucfirst(str_replace('_', ' ', $iconName)) }} ({{ $iconName }})
              </option>
            @endforeach
          </select>
          @error('icon')
            <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
          @enderror
        </div>
      </div>

      {{-- Section 3: Presentation & Status --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">
          <x-icon name="settings" class="ui-icon" style="color: var(--navy-primary);" />
          <span>3. Presentation & Status</span>
        </h3>
        <p class="edit-form-section__subtitle">
          Display order in public navigation bars and activation state.
        </p>

        <div class="form-row--2col" style="align-items: center;">
          <div class="form-group">
            <label class="form-label" for="order_index">Display Sort Order</label>
            <input type="number" id="order_index" name="order_index" class="form-input @error('order_index') form-input--error @enderror" value="{{ old('order_index', $socialLink->order_index) }}" min="0" />
            <span class="form-hint" style="font-size: 0.8rem; color: #64748b; margin-top: 0.25rem; display: block;">Lower numbers appear first in the header and footer icon bars.</span>
            @error('order_index')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group" style="padding-top: 0.75rem;">
            <label class="form-check">
              <input type="checkbox" name="is_active" value="1" {{ old('is_active', $socialLink->is_active) ? 'checked' : '' }} />
              <span>Channel is active and displayed publicly</span>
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
        <a href="{{ route('admin.settings.social') }}" class="secondary-button">
          Cancel
        </a>
      </div>
    </form>
  </div>
</div>
@endsection
