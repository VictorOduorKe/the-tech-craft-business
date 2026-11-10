@extends('layouts.admin')

@section('title', 'Register New Managed Link')

@section('content')
<div class="content-header" style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; margin-bottom: 2rem;">
  <div>
    <a href="{{ route('admin.links.index') }}" class="secondary-button" style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.35rem 0.75rem; font-size: 0.85rem; margin-bottom: 0.75rem;">
      <x-icon name="arrow_back" class="btn-icon" />
      <span>Back to All Links</span>
    </a>
    <h1 class="page-title" style="margin: 0; font-size: 1.75rem; color: var(--navy-primary);">Register New Link</h1>
    <p class="page-subtitle" style="margin: 0.35rem 0 0 0; color: #64748b; font-size: 0.95rem;">
      Define a reusable destination link, category, icon, and presentation settings.
    </p>
  </div>
</div>

<div class="form-layout-split">
  {{-- Left: Registration Form --}}
  <div class="content-panel" style="background: #ffffff; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
    <div class="panel-header" style="padding: 1.25rem 1.5rem; border-bottom: 1px solid #f1f5f9; background: #fafbfc;">
      <h2 class="panel-title" style="margin: 0; font-size: 1.15rem; color: var(--navy-primary);">Link Details</h2>
    </div>

    <div class="panel-body" style="padding: 1.5rem;">
      <form method="POST" action="{{ route('admin.links.store') }}" id="managed-link-form">
        @csrf

        {{-- Basic Information --}}
        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="name">Link Name <span class="required-indicator">*</span></label>
            <input type="text" id="name" name="name" class="form-input" placeholder="e.g. LinkedIn Company Page" value="{{ old('name') }}" required />
            <span class="form-help">Human-readable internal administrative name.</span>
          </div>

          <div class="form-group">
            <label class="form-label" for="slug">Programmatic Slug</label>
            <input type="text" id="slug" name="slug" class="form-input" placeholder="e.g. social-linkedin" value="{{ old('slug') }}" />
            <span class="form-help">Optional unique identifier. Auto-generated if left blank.</span>
          </div>
        </div>

        {{-- Destination URL --}}
        <div class="form-group">
          <label class="form-label" for="url">Destination URL <span class="required-indicator">*</span></label>
          <input type="text" id="url" name="url" class="form-input" placeholder="https://..., mailto:..., tel:..., or /internal-route" value="{{ old('url') }}" required />
          <span class="form-help">Supports full URLs (https://, http://), mail links (mailto:info@...), phone links (tel:+254...), or root-relative paths (/solutions).</span>
        </div>

        {{-- Category & Display Label --}}
        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="category_select">Category <span class="required-indicator">*</span></label>
            <select id="category_select" name="category" class="form-input" required onchange="handleCategoryChange(this)">
              @foreach ($categories as $catKey => $catLabel)
                <option value="{{ $catKey }}" {{ old('category', 'website') === $catKey ? 'selected' : '' }}>
                  {{ $catLabel }}
                </option>
              @endforeach
              <option value="__custom__">+ Enter Custom Category...</option>
            </select>
            <div id="custom_category_container" style="display: none; margin-top: 0.5rem;">
              <input type="text" id="custom_category_input" placeholder="Enter custom category name..." class="form-input" />
            </div>
            <span class="form-help">Organizes where and how the link is grouped.</span>
          </div>

          <div class="form-group">
            <label class="form-label" for="display_label">Frontend Display Label</label>
            <input type="text" id="display_label" name="display_label" class="form-input" placeholder="e.g. Follow us on LinkedIn" value="{{ old('display_label') }}" />
            <span class="form-help">Label shown to website visitors. Defaults to link name if omitted.</span>
          </div>
        </div>

        {{-- Icon & Sort Order --}}
        <div class="form-row--2col">
          <div class="form-group">
            <x-icon-picker name="icon" :value="old('icon')" :icons="$managedIcons" label="Associated Icon" help="Choose from managed icons or register a new one." />
          </div>

          <div class="form-group">
            <label class="form-label" for="sort_order">Display Order Sequence</label>
            <input type="number" id="sort_order" name="sort_order" class="form-input" value="{{ old('sort_order', 0) }}" min="0" />
            <span class="form-help">Lower values appear earlier when listed.</span>
          </div>
        </div>

        {{-- Description --}}
        <div class="form-group">
          <label class="form-label" for="description">Administrative Description / Notes</label>
          <textarea id="description" name="description" class="form-input" rows="3" placeholder="Optional context on where this link is embedded or why it exists...">{{ old('description') }}</textarea>
        </div>

        {{-- Checkboxes --}}
        <div class="form-row--2col" style="margin-top: 0.5rem;">
          <div class="form-group">
            <label class="form-check">
              <input type="checkbox" name="open_in_new_tab" value="1" id="open_in_new_tab" {{ old('open_in_new_tab', true) ? 'checked' : '' }} />
              <div>
                <span>Open in New Browser Tab</span>
                <div style="font-size: 0.78rem; color: #64748b; font-weight: normal; margin-top: 0.15rem;">
                  Adds target="_blank" and rel="noopener noreferrer" for security.
                </div>
              </div>
            </label>
          </div>

          <div class="form-group">
            <label class="form-check">
              <input type="checkbox" name="is_active" value="1" id="is_active" {{ old('is_active', true) ? 'checked' : '' }} />
              <div>
                <span>Active / Publicly Visible</span>
                <div style="font-size: 0.78rem; color: #64748b; font-weight: normal; margin-top: 0.15rem;">
                  When unchecked, the link is hidden everywhere across the public site.
                </div>
              </div>
            </label>
          </div>
        </div>

        {{-- Actions --}}
        <div class="form-actions">
          <button type="submit" class="primary-button">
            <x-icon name="check" class="btn-icon" />
            <span>Save Managed Link</span>
          </button>
          <a href="{{ route('admin.links.index') }}" class="secondary-button">Cancel</a>
        </div>
      </form>
    </div>
  </div>

  {{-- Right: Live Interactive Preview --}}
  <div>
    <div class="content-panel" style="background: #ffffff; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05); position: sticky; top: 1.5rem;">
      <div class="panel-header" style="padding: 1rem 1.25rem; border-bottom: 1px solid #f1f5f9; background: #fafbfc;">
        <h3 class="panel-title" style="margin: 0; font-size: 1rem; color: var(--navy-primary); display: flex; align-items: center; gap: 0.5rem;">
          <x-icon name="devices" style="width: 18px; height: 18px; fill: var(--navy-primary);" />
          <span>Live Link Preview</span>
        </h3>
      </div>

      <div class="panel-body" style="padding: 1.25rem;">
        <p style="font-size: 0.82rem; color: #64748b; margin-top: 0; margin-bottom: 1rem;">
          How this link will appear on frontend navigation menus, footers and button components:
        </p>

        {{-- Button Style Preview --}}
        <div style="margin-bottom: 1.25rem; padding: 1rem; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;">
          <div style="font-size: 0.75rem; text-transform: uppercase; font-weight: 700; color: #94a3b8; margin-bottom: 0.5rem;">Button Component Preview</div>
          <a href="#" id="preview-btn" class="primary-button" style="display: inline-flex; align-items: center; gap: 0.5rem; text-decoration: none; pointer-events: none;">
            <x-icon name="link" id="preview-btn-icon" style="width: 16px; height: 16px; fill: #ffffff;" />
            <span id="preview-btn-label">Link Label</span>
          </a>
        </div>

        {{-- Footer List Style Preview --}}
        <div style="margin-bottom: 1.25rem; padding: 1rem; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;">
          <div style="font-size: 0.75rem; text-transform: uppercase; font-weight: 700; color: #94a3b8; margin-bottom: 0.5rem;">Navigation / Footer Style</div>
          <a href="#" id="preview-nav" style="display: inline-flex; align-items: center; gap: 0.5rem; color: var(--navy-primary); text-decoration: none; font-weight: 500; font-size: 0.92rem; pointer-events: none;">
            <x-icon name="link" id="preview-nav-icon" style="width: 16px; height: 16px; fill: var(--navy-primary);" />
            <span id="preview-nav-label">Link Label</span>
          </a>
        </div>

        {{-- Metadata Breakdown --}}
        <div style="font-size: 0.8rem; color: #475569; border-top: 1px solid #f1f5f9; padding-top: 0.75rem;">
          <div style="margin-bottom: 0.35rem;">
            <strong>Target:</strong> <span id="preview-meta-target" style="font-family: monospace;">_blank (new window)</span>
          </div>
          <div style="margin-bottom: 0.35rem;">
            <strong>Category:</strong> <span id="preview-meta-category" style="font-weight: 600; color: #0369a1;">Website</span>
          </div>
          <div style="margin-bottom: 0.35rem; word-break: break-all;">
            <strong>Destination:</strong> <span id="preview-meta-url" style="font-family: monospace; color: #2563eb;">https://...</span>
          </div>
          <div>
            <strong>Status:</strong> <span id="preview-meta-status" style="color: #16a34a; font-weight: 600;">Active</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const nameInput = document.getElementById('name');
  const labelInput = document.getElementById('display_label');
  const urlInput = document.getElementById('url');
  const iconSelect = document.getElementById('icon');
  const categorySelect = document.getElementById('category_select');
  const newTabCheck = document.getElementById('open_in_new_tab');
  const activeCheck = document.getElementById('is_active');

  const previewBtnLabel = document.getElementById('preview-btn-label');
  const previewNavLabel = document.getElementById('preview-nav-label');
  const previewMetaTarget = document.getElementById('preview-meta-target');
  const previewMetaCategory = document.getElementById('preview-meta-category');
  const previewMetaUrl = document.getElementById('preview-meta-url');
  const previewMetaStatus = document.getElementById('preview-meta-status');

  function updatePreview() {
    const label = labelInput.value.trim() || nameInput.value.trim() || 'Link Label';
    previewBtnLabel.innerText = label;
    previewNavLabel.innerText = label;

    const url = urlInput.value.trim() || 'https://...';
    previewMetaUrl.innerText = url;

    const catOption = categorySelect.options[categorySelect.selectedIndex];
    previewMetaCategory.innerText = catOption ? catOption.text : 'Custom';

    const isNewTab = newTabCheck.checked;
    previewMetaTarget.innerText = isNewTab ? '_blank (new window, noopener)' : '_self (same window)';

    const isActive = activeCheck.checked;
    previewMetaStatus.innerText = isActive ? 'Active (Visible)' : 'Inactive (Hidden)';
    previewMetaStatus.style.color = isActive ? '#16a34a' : '#dc2626';
  }

  nameInput.addEventListener('input', updatePreview);
  labelInput.addEventListener('input', updatePreview);
  urlInput.addEventListener('input', updatePreview);
  categorySelect.addEventListener('change', updatePreview);
  newTabCheck.addEventListener('change', updatePreview);
  activeCheck.addEventListener('change', updatePreview);

  document.addEventListener('icon-changed', function (e) {
    const detail = e.detail;
    const btnIcon = document.getElementById('preview-btn-icon');
    const navIcon = document.getElementById('preview-nav-icon');
    const defaultSvg = '<path d="M3.9 12c0-1.71 1.39-3.1 3.1-3.1h4V7H7c-2.76 0-5 2.24-5 5s2.24 5 5 5h4v-1.9H7c-1.71 0-3.1-1.39-3.1-3.1zM8 13h8v-2H8v2zm9-6h-4v1.9h4c1.71 0 3.1 1.39 3.1 3.1s-1.39 3.1-3.1 3.1h-4V17h4c2.76 0 5-2.24 5-5s-2.24-5-5-5z"/>';

    if (detail.source === 'custom_svg' && detail.url) {
      const imgBtn = '<img id="preview-btn-icon" src="' + detail.url + '" style="width: 16px; height: 16px; object-fit: contain; vertical-align: middle;" alt="' + (detail.name || 'Icon') + '">';
      const imgNav = '<img id="preview-nav-icon" src="' + detail.url + '" style="width: 16px; height: 16px; object-fit: contain; vertical-align: middle;" alt="' + (detail.name || 'Icon') + '">';
      if (btnIcon) btnIcon.outerHTML = imgBtn;
      if (navIcon) navIcon.outerHTML = imgNav;
    } else {
      const svgInner = detail.svg || defaultSvg;
      const svgBtn = '<svg id="preview-btn-icon" viewBox="0 0 24 24" style="width: 16px; height: 16px; fill: #ffffff;" aria-hidden="true">' + svgInner + '</svg>';
      const svgNav = '<svg id="preview-nav-icon" viewBox="0 0 24 24" style="width: 16px; height: 16px; fill: var(--navy-primary);" aria-hidden="true">' + svgInner + '</svg>';
      if (btnIcon) btnIcon.outerHTML = svgBtn;
      if (navIcon) navIcon.outerHTML = svgNav;
    }
  });

  updatePreview();
});

function handleCategoryChange(select) {
  const customContainer = document.getElementById('custom_category_container');
  const customInput = document.getElementById('custom_category_input');

  if (select.value === '__custom__') {
    customContainer.style.display = 'block';
    customInput.required = true;
    customInput.focus();

    customInput.addEventListener('input', function () {
      select.value = customInput.value.toLowerCase().replace(/[^a-z0-9_-]/g, '-');
    });
  } else {
    customContainer.style.display = 'none';
    customInput.required = false;
  }
}
</script>
@endsection
