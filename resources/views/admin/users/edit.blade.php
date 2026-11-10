@extends('layouts.admin')

@section('title', 'Edit User: ' . $user->name)

@section('content')
<x-admin.edit-header
  :title="'Edit User Account: ' . $user->name"
  subtitle="Manage administrative privilege elevation, role assignment, and account activation status."
  :breadcrumbs="[
    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
    ['label' => 'User Directory', 'url' => route('admin.users.index')],
    ['label' => $user->name],
    ['label' => 'Edit'],
  ]"
  :back-url="route('admin.users.index')"
  back-label="Back to Users"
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

    <form method="POST" action="{{ route('admin.users.update', $user) }}">
      @csrf
      @method('PUT')

      {{-- Section 1: User Identity --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">
          <x-icon name="person" class="ui-icon" style="color: var(--navy-primary);" />
          <span>1. User Account Identity</span>
        </h3>
        <p class="edit-form-section__subtitle">
          Primary account credentials and identifying information.
        </p>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="user_name">Full Name</label>
            <input type="text" id="user_name" class="form-input" value="{{ $user->name }}" readonly disabled style="background: #f8fafc; color: #475569;" />
            <span class="form-hint" style="font-size: 0.8rem; color: #64748b; margin-top: 0.25rem; display: block;">Managed via user self-service profile or invitation.</span>
          </div>

          <div class="form-group">
            <label class="form-label" for="user_email">Corporate Email Address</label>
            <input type="email" id="user_email" class="form-input" value="{{ $user->email }}" readonly disabled style="background: #f8fafc; color: #475569;" />
            <span class="form-hint" style="font-size: 0.8rem; color: #64748b; margin-top: 0.25rem; display: block;">Unique authentication login identifier.</span>
          </div>
        </div>
      </div>

      {{-- Section 2: Role & Status --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">
          <x-icon name="security" class="ui-icon" style="color: var(--navy-primary);" />
          <span>2. Role Authorization & Lifecycle Status</span>
        </h3>
        <p class="edit-form-section__subtitle">
          Determine access tier, administrative capabilities, and login authorization.
        </p>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="role">Administrative Role <span class="required-indicator">*</span></label>
            <select id="role" name="role" class="form-input @error('role') form-input--error @enderror" required>
              @foreach ($roles as $r)
                <option value="{{ $r->value }}" {{ old('role', $user->role->value) === $r->value ? 'selected' : '' }}>
                  {{ $r->label() }} ({{ $r->value }})
                </option>
              @endforeach
            </select>
            <span class="form-hint" style="font-size: 0.8rem; color: #64748b; margin-top: 0.25rem; display: block;">Super Admins have unrestricted system access. Admins manage content and operations.</span>
            @error('role')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label class="form-label" for="status">Account Status <span class="required-indicator">*</span></label>
            <select id="status" name="status" class="form-input @error('status') form-input--error @enderror" required>
              @foreach ($statuses as $st)
                <option value="{{ $st->value }}" {{ old('status', $user->status->value) === $st->value ? 'selected' : '' }}>
                  {{ $st->label() }} ({{ $st->value }})
                </option>
              @endforeach
            </select>
            <span class="form-hint" style="font-size: 0.8rem; color: #64748b; margin-top: 0.25rem; display: block;">Suspended accounts cannot sign in to the platform or administrative console.</span>
            @error('status')
              <span class="form-error" style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
          </div>
        </div>
      </div>

      {{-- Section 3: Audit & Timestamps --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">
          <x-icon name="info" class="ui-icon" style="color: var(--navy-primary);" />
          <span>3. Account History</span>
        </h3>
        <p class="edit-form-section__subtitle">System timestamps and invitation records.</p>

        <div class="form-row--2col" style="font-size: 0.9rem; color: #475569;">
          <div>
            <strong>Account Created:</strong> {{ $user->created_at ? $user->created_at->format('M d, Y h:i A') : 'N/A' }}
          </div>
          <div>
            <strong>Last Updated:</strong> {{ $user->updated_at ? $user->updated_at->format('M d, Y h:i A') : 'N/A' }}
          </div>
        </div>
      </div>

      {{-- Form Actions --}}
      <div class="edit-form-actions">
        <button type="submit" class="primary-button">
          <x-icon name="check" class="btn-icon" />
          <span>Save Changes</span>
        </button>
        <a href="{{ route('admin.users.index') }}" class="secondary-button">
          Cancel
        </a>
      </div>
    </form>
  </div>
</div>
@endsection
