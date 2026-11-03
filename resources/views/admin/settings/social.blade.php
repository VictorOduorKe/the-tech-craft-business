@extends('layouts.admin')

@section('title', 'Social Media Configuration')

@section('content')
<div class="dashboard-header-block">
  <div>
    <h1 class="page-heading">Social Media & Public Channels</h1>
    <p class="page-subheading">Configure official corporate channels linked across footer and headers. All channels are stored in MySQL.</p>
  </div>
</div>

<div class="dashboard-split-grid">
  <div class="content-panel">
    <div class="panel-header">
      <h2 class="panel-title">Configured Social Channels</h2>
    </div>
    <div class="panel-body">
      @if ($socialLinks->isEmpty())
        <div class="empty-state">
          <p>No social links registered. Use the form to add LinkedIn, GitHub, X, etc.</p>
        </div>
      @else
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Platform</th>
                <th>Label & URL</th>
                <th>Status</th>
                <th style="text-align: right;">Action</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($socialLinks as $link)
                <tr>
                  <td>
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                      <x-icon :name="$link->icon" class="table-action-icon" style="color: var(--navy-primary);" />
                      <strong>{{ $link->platform }}</strong>
                    </div>
                    <div style="font-size: 0.75rem; color: #94a3b8; margin-top: 0.25rem;">
                      Order: {{ $link->order_index }}
                    </div>
                  </td>
                  <td>
                    <div>{{ $link->label }}</div>
                    <a href="{{ $link->url }}" target="_blank" rel="noopener noreferrer" style="font-size: 0.78rem; color: #3b82f6;">
                      {{ $link->url }}
                    </a>
                  </td>
                  <td>
                    @if ($link->is_active)
                      <span class="status-pill status-pill--active">Active</span>
                    @else
                      <span class="status-pill" style="background: #f1f5f9; color: #475569;">Disabled</span>
                    @endif
                  </td>
                  <td style="text-align: right;">
                    <div style="display: flex; gap: 0.35rem; justify-content: flex-end; align-items: center; flex-wrap: wrap;">
                      <form method="POST" action="{{ route('admin.settings.social.toggle', $link) }}" style="display: inline;">
                        @csrf
                        <button type="submit" class="secondary-button" style="padding: 0.35rem 0.65rem; font-size: 0.8rem;">
                          {{ $link->is_active ? 'Disable' : 'Enable' }}
                        </button>
                      </form>

                      <form method="POST" action="{{ route('admin.settings.social.destroy', $link) }}" onsubmit="return confirm('Remove {{ $link->label }}?');" style="display: inline;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="secondary-button" style="padding: 0.35rem 0.65rem; font-size: 0.8rem; color: #dc2626; border-color: #fca5a5;">
                          Remove
                        </button>
                      </form>
                    </div>

                    {{-- Collapsible Edit Form --}}
                    <details style="margin-top: 0.5rem; text-align: left;">
                      <summary style="font-size: 0.75rem; color: var(--navy-primary); cursor: pointer; text-decoration: underline;">
                        Edit Channel
                      </summary>
                      <form method="POST" action="{{ route('admin.settings.social.update', $link) }}" style="margin-top: 0.75rem; padding: 0.75rem; background: #f8fafc; border-radius: 6px; border: 1px solid #e2e8f0;">
                        @csrf
                        @method('PUT')

                        <div class="form-group" style="margin-bottom: 0.5rem;">
                          <label class="form-label" style="font-size: 0.75rem;">Platform Name <span class="required-indicator">*</span></label>
                          <input type="text" name="platform" class="form-input" style="font-size: 0.8rem; padding: 0.4rem;" value="{{ old('platform', $link->platform) }}" required />
                        </div>

                        <div class="form-group" style="margin-bottom: 0.5rem;">
                          <label class="form-label" style="font-size: 0.75rem;">Accessible Label <span class="required-indicator">*</span></label>
                          <input type="text" name="label" class="form-input" style="font-size: 0.8rem; padding: 0.4rem;" value="{{ old('label', $link->label) }}" required />
                        </div>

                        <div class="form-group" style="margin-bottom: 0.5rem;">
                          <label class="form-label" style="font-size: 0.75rem;">Profile / Channel URL (HTTPS) <span class="required-indicator">*</span></label>
                          <input type="url" name="url" class="form-input" style="font-size: 0.8rem; padding: 0.4rem;" value="{{ old('url', $link->url) }}" required />
                        </div>

                        <div class="form-row--2col" style="gap: 0.5rem;">
                          <div class="form-group" style="margin-bottom: 0.5rem;">
                            <label class="form-label" style="font-size: 0.75rem;">Icon <span class="required-indicator">*</span></label>
                            <select name="icon" class="form-input" style="font-size: 0.8rem; padding: 0.4rem;" required>
                              @foreach ($icons as $iconName)
                                <option value="{{ $iconName }}" {{ $link->icon === $iconName ? 'selected' : '' }}>{{ $iconName }}</option>
                              @endforeach
                            </select>
                          </div>

                          <div class="form-group" style="margin-bottom: 0.5rem;">
                            <label class="form-label" style="font-size: 0.75rem;">Order Index</label>
                            <input type="number" name="order_index" class="form-input" style="font-size: 0.8rem; padding: 0.4rem;" value="{{ old('order_index', $link->order_index) }}" min="0" />
                          </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 0.5rem;">
                          <label style="font-size: 0.75rem; display: flex; align-items: center; gap: 0.35rem;">
                            <input type="checkbox" name="is_active" value="1" {{ $link->is_active ? 'checked' : '' }} />
                            <span>Active / Publicly Visible</span>
                          </label>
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
      <h2 class="panel-title">Add New Social Link</h2>
    </div>
    <div class="panel-body">
      <form method="POST" action="{{ route('admin.settings.social.store') }}">
        @csrf

        <div class="form-group">
          <label class="form-label" for="platform">Platform Identifier <span class="required-indicator">*</span></label>
          <input type="text" id="platform" name="platform" class="form-input" placeholder="e.g. LinkedIn, GitHub, X, YouTube" value="{{ old('platform') }}" required />
        </div>

        <div class="form-group">
          <label class="form-label" for="label">Display Label <span class="required-indicator">*</span></label>
          <input type="text" id="label" name="label" class="form-input" placeholder="e.g. Follow us on LinkedIn" value="{{ old('label') }}" required />
        </div>

        <div class="form-group">
          <label class="form-label" for="url">Profile / Channel URL (HTTPS) <span class="required-indicator">*</span></label>
          <input type="url" id="url" name="url" class="form-input" placeholder="https://linkedin.com/company/thetechcraft" value="{{ old('url') }}" required />
          <small style="font-size: 0.75rem; color: #64748b;">Must begin with https://</small>
        </div>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="icon">Icon <span class="required-indicator">*</span></label>
            <select id="icon" name="icon" class="form-input" required>
              <option value="link">link</option>
              @foreach ($icons as $iconName)
                <option value="{{ $iconName }}" {{ old('icon') === $iconName ? 'selected' : '' }}>{{ $iconName }}</option>
              @endforeach
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="order_index">Order Index</label>
            <input type="number" id="order_index" name="order_index" class="form-input" value="{{ old('order_index', 0) }}" min="0" />
          </div>
        </div>

        <div class="form-group">
          <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.88rem; cursor: pointer;">
            <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} />
            <span>Active (Publicly Visible)</span>
          </label>
        </div>

        <div style="margin-top: 1.5rem;">
          <button type="submit" class="primary-button">
            <x-icon name="check" class="btn-icon" />
            <span>Add Social Link</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
