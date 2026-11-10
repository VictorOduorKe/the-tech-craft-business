@extends('layouts.admin')

@section('title', 'Register New Icon')

@section('content')
<div class="content-header" style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; margin-bottom: 2rem;">
  <div>
    <a href="{{ route('admin.icons.index') }}" class="secondary-button" style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.35rem 0.75rem; font-size: 0.85rem; margin-bottom: 0.75rem;">
      <x-icon name="arrow_back" class="btn-icon" />
      <span>Back to Icon Gallery</span>
    </a>
    <h1 class="page-title" style="margin: 0; font-size: 1.75rem; color: var(--navy-primary);">Register New Icon</h1>
    <p class="page-subtitle" style="margin: 0.35rem 0 0 0; color: #64748b; font-size: 0.95rem;">
      Register a built-in library identifier or upload a sanitized custom SVG vector icon.
    </p>
  </div>
</div>

<div class="form-layout-split">
  {{-- Left: Registration Form --}}
  <div class="content-panel" style="background: #ffffff; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
    <div class="panel-header" style="padding: 1.25rem 1.5rem; border-bottom: 1px solid #f1f5f9; background: #fafbfc;">
      <h2 class="panel-title" style="margin: 0; font-size: 1.15rem; color: var(--navy-primary);">Icon Source & Metadata</h2>
    </div>

    <div class="panel-body" style="padding: 1.5rem;">
      <form method="POST" action="{{ route('admin.icons.store') }}" enctype="multipart/form-data" id="icon-form">
        @csrf

        {{-- Source Type Selector --}}
        <div class="form-group" style="margin-bottom: 1.5rem;">
          <label class="form-label" style="font-weight: 700; margin-bottom: 0.5rem;">Icon Source Method <span class="required-indicator">*</span></label>
          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
            <label style="border: 2px solid #e2e8f0; border-radius: 8px; padding: 1rem; cursor: pointer; display: flex; align-items: flex-start; gap: 0.75rem; transition: all 0.15s ease;" id="source-label-library">
              <input type="radio" name="source_type" value="library" {{ old('source_type', 'library') === 'library' ? 'checked' : '' }} onchange="toggleSourceType('library')" style="margin-top: 0.2rem;" />
              <div>
                <strong style="color: var(--navy-primary); font-size: 0.95rem;">Built-in Library</strong>
                <p style="margin: 0.25rem 0 0 0; font-size: 0.8rem; color: #64748b;">Select an official vector icon from the application's supported SVG catalogue.</p>
              </div>
            </label>

            <label style="border: 2px solid #e2e8f0; border-radius: 8px; padding: 1rem; cursor: pointer; display: flex; align-items: flex-start; gap: 0.75rem; transition: all 0.15s ease;" id="source-label-custom">
              <input type="radio" name="source_type" value="custom_svg" {{ old('source_type') === 'custom_svg' ? 'checked' : '' }} onchange="toggleSourceType('custom_svg')" style="margin-top: 0.2rem;" />
              <div>
                <strong style="color: var(--navy-primary); font-size: 0.95rem;">Custom SVG Upload</strong>
                <p style="margin: 0.25rem 0 0 0; font-size: 0.8rem; color: #64748b;">Upload an SVG vector file or paste sanitized XML markup (max 64 KB).</p>
              </div>
            </label>
          </div>
        </div>

        {{-- Section A: Library Icon Selector --}}
        <div id="section-library" style="display: block; margin-bottom: 1.5rem; background: #f8fafc; padding: 1.25rem; border-radius: 8px; border: 1px solid #e2e8f0;">
          <div class="form-group">
            <label class="form-label" for="icon_identifier">Select Library Identifier <span class="required-indicator">*</span></label>
            <select id="icon_identifier" name="icon_identifier" class="form-input" onchange="handleLibraryIconSelect(this)">
              <option value="">-- Choose Library Icon --</option>
              @foreach ($libraryIcons as $libIcon)
                <option value="{{ $libIcon }}" {{ old('icon_identifier') === $libIcon ? 'selected' : '' }}>
                  {{ $libIcon }} ({{ Str::headline($libIcon) }})
                </option>
              @endforeach
            </select>
            <span class="form-help">Select from the pre-verified vector icons currently compiled in the application catalogue.</span>
          </div>
        </div>

        {{-- Section B: Custom SVG Inputs --}}
        <div id="section-custom" style="display: none; margin-bottom: 1.5rem; background: #f8fafc; padding: 1.25rem; border-radius: 8px; border: 1px solid #e2e8f0;">
          <div class="form-group">
            <label class="form-label" for="svg_file">Upload SVG File</label>
            <input type="file" id="svg_file" name="svg_file" accept=".svg,image/svg+xml" class="form-input" onchange="handleSvgFileUpload(event)" style="padding: 0.4rem;" />
            <span class="form-help">SVG files only. Max size 64 KB. Will be deeply sanitized before saving.</span>
          </div>

          <div class="form-group" style="margin-top: 1rem;">
            <label class="form-label" for="svg_markup">Or Paste SVG Markup Directly</label>
            <textarea id="svg_markup" name="svg_markup" class="form-input" rows="4" placeholder="<svg viewBox='0 0 24 24'>...</svg>" style="font-family: monospace; font-size: 0.82rem;" oninput="handleSvgMarkupInput(this)">{{ old('svg_markup') }}</textarea>
            <span class="form-help">Safe tags allowed: svg, path, circle, rect, g, polygon, polyline, line. Scripts and event handlers are automatically removed.</span>
          </div>
        </div>

        {{-- Basic Metadata --}}
        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="name">Icon Name <span class="required-indicator">*</span></label>
            <input type="text" id="name" name="name" class="form-input" placeholder="e.g. Stripe Payments" value="{{ old('name') }}" required />
            <span class="form-help">Human-readable name shown in selectors and galleries.</span>
          </div>

          <div class="form-group">
            <label class="form-label" for="slug">Programmatic Slug</label>
            <input type="text" id="slug" name="slug" class="form-input" placeholder="e.g. stripe-payments" value="{{ old('slug') }}" />
            <span class="form-help">Optional unique identifier. Auto-generated from name if blank.</span>
          </div>
        </div>

        {{-- Category & Sort Order --}}
        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="category_select">Category <span class="required-indicator">*</span></label>
            <select id="category_select" name="category" class="form-input" required onchange="handleCategoryChange(this)">
              @foreach ($categories as $catKey => $catLabel)
                <option value="{{ $catKey }}" {{ old('category', 'general') === $catKey ? 'selected' : '' }}>
                  {{ $catLabel }}
                </option>
              @endforeach
              <option value="__custom__">+ Enter Custom Category...</option>
            </select>
            <div id="custom_category_container" style="display: none; margin-top: 0.5rem;">
              <input type="text" id="custom_category_input" placeholder="Enter custom category name..." class="form-input" />
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="sort_order">Display Sort Sequence</label>
            <input type="number" id="sort_order" name="sort_order" class="form-input" value="{{ old('sort_order', 0) }}" min="0" />
            <span class="form-help">Determines ordering in icon selectors and galleries.</span>
          </div>
        </div>

        {{-- Description --}}
        <div class="form-group">
          <label class="form-label" for="description">Description / Notes</label>
          <textarea id="description" name="description" class="form-input" rows="2" placeholder="Optional explanation of where this icon should be used...">{{ old('description') }}</textarea>
        </div>

        {{-- Active Checkbox --}}
        <div class="form-group">
          <label class="form-check">
            <input type="checkbox" name="is_active" value="1" id="is_active" {{ old('is_active', true) ? 'checked' : '' }} />
            <div>
              <span>Active (Available for Link Assignments)</span>
              <div style="font-size: 0.78rem; color: #64748b; font-weight: normal; margin-top: 0.15rem;">
                When active, this icon is immediately selectable in Link Management forms.
              </div>
            </div>
          </label>
        </div>

        {{-- Actions --}}
        <div class="form-actions">
          <button type="submit" class="primary-button">
            <x-icon name="check" class="btn-icon" />
            <span>Register Icon</span>
          </button>
          <a href="{{ route('admin.icons.index') }}" class="secondary-button">Cancel</a>
        </div>
      </form>
    </div>
  </div>

  {{-- Right: Live Interactive Icon Preview --}}
  <div>
    <div class="content-panel" style="background: #ffffff; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05); position: sticky; top: 1.5rem;">
      <div class="panel-header" style="padding: 1rem 1.25rem; border-bottom: 1px solid #f1f5f9; background: #fafbfc;">
        <h3 class="panel-title" style="margin: 0; font-size: 1rem; color: var(--navy-primary); display: flex; align-items: center; gap: 0.5rem;">
          <x-icon name="devices" style="width: 18px; height: 18px; fill: var(--navy-primary);" />
          <span>Live Icon Preview</span>
        </h3>
      </div>

      <div class="panel-body" style="padding: 1.25rem;">
        <p style="font-size: 0.82rem; color: #64748b; margin-top: 0; margin-bottom: 1.25rem;">
          Real-time preview across different sizing contexts (large, medium, inline):
        </p>

        {{-- Large Box Preview --}}
        <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 1.5rem; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 1.25rem;">
          <div id="preview-large-box" style="width: 48px; height: 48px; display: flex; align-items: center; justify-content: center; color: var(--navy-primary, #141a70);">
            <svg id="preview-svg-large" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width: 48px; height: 48px;">
              <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2z"/>
            </svg>
          </div>
          <span style="font-size: 0.75rem; color: #94a3b8; margin-top: 0.75rem; text-transform: uppercase; font-weight: 700;">48px Display</span>
        </div>

        {{-- Multi-size Preview Bar --}}
        <div style="display: flex; align-items: center; justify-content: space-around; padding: 0.85rem; background: #ffffff; border-radius: 8px; border: 1px solid #f1f5f9; margin-bottom: 1.25rem;">
          <div style="text-align: center;">
            <div id="preview-med-box" style="width: 24px; height: 24px; margin: 0 auto; color: var(--navy-primary);">
              <svg id="preview-svg-med" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width: 24px; height: 24px;">
                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2z"/>
              </svg>
            </div>
            <span style="font-size: 0.72rem; color: #64748b; margin-top: 0.35rem; display: block;">24px (Standard)</span>
          </div>

          <div style="text-align: center;">
            <div id="preview-small-box" style="width: 16px; height: 16px; margin: 0 auto; color: var(--navy-primary);">
              <svg id="preview-svg-small" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width: 16px; height: 16px;">
                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2z"/>
              </svg>
            </div>
            <span style="font-size: 0.72rem; color: #64748b; margin-top: 0.35rem; display: block;">16px (Buttons)</span>
          </div>
        </div>

        {{-- Metadata breakdown --}}
        <div style="font-size: 0.8rem; color: #475569; border-top: 1px solid #f1f5f9; padding-top: 0.75rem;">
          <div style="margin-bottom: 0.35rem;">
            <strong>Name:</strong> <span id="preview-meta-name" style="font-weight: 600;">Icon Name</span>
          </div>
          <div style="margin-bottom: 0.35rem;">
            <strong>Category:</strong> <span id="preview-meta-category" style="font-weight: 600; color: #0369a1;">General</span>
          </div>
          <div style="margin-bottom: 0.35rem;">
            <strong>Source:</strong> <span id="preview-meta-source" style="font-weight: 600; color: #6d28d9;">Library</span>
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
let currentSource = '{{ old("source_type", "library") }}';

function toggleSourceType(source) {
  currentSource = source;
  const secLib = document.getElementById('section-library');
  const secCustom = document.getElementById('section-custom');
  const labelLib = document.getElementById('source-label-library');
  const labelCustom = document.getElementById('source-label-custom');

  if (source === 'library') {
    secLib.style.display = 'block';
    secCustom.style.display = 'none';
    labelLib.style.borderColor = 'var(--navy-primary)';
    labelCustom.style.borderColor = '#e2e8f0';
    document.getElementById('preview-meta-source').innerText = 'Library';
  } else {
    secLib.style.display = 'none';
    secCustom.style.display = 'block';
    labelCustom.style.borderColor = 'var(--navy-primary)';
    labelLib.style.borderColor = '#e2e8f0';
    document.getElementById('preview-meta-source').innerText = 'Custom SVG';
  }
}

function handleLibraryIconSelect(select) {
  const val = select.value;
  if (!val) return;

  const nameInput = document.getElementById('name');
  if (!nameInput.value.trim()) {
    nameInput.value = val.charAt(0).toUpperCase() + val.slice(1).replace(/[_-]/g, ' ');
  }

  updateSvgPreview('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2z"/></svg>');
  updateMetadata();
}

function handleSvgMarkupInput(textarea) {
  const val = textarea.value.trim();
  if (val.includes('<svg') || val.includes('<path')) {
    updateSvgPreview(val);
  }
}

function handleSvgFileUpload(event) {
  const file = event.target.files[0];
  if (!file) return;

  const reader = new FileReader();
  reader.onload = function(e) {
    const content = e.target.result;
    document.getElementById('svg_markup').value = content;
    updateSvgPreview(content);
  };
  reader.readAsText(file);
}

function updateSvgPreview(svgSnippet) {
  const largeBox = document.getElementById('preview-large-box');
  const medBox = document.getElementById('preview-med-box');
  const smallBox = document.getElementById('preview-small-box');
  if (!largeBox || !medBox || !smallBox) return;

  let snippet = svgSnippet.trim();
  if (!snippet.toLowerCase().startsWith('<svg')) {
    snippet = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">' + snippet + '</svg>';
  }

  function renderSizedSvg(size) {
    return '<div style="width: ' + size + 'px; height: ' + size + 'px; display: flex; align-items: center; justify-content: center; overflow: hidden;">' +
      snippet.replace(/<svg\b([^>]*)>/i, function(match, attrs) {
        return '<svg ' + attrs + ' style="width: 100%; height: 100%; max-width: ' + size + 'px; max-height: ' + size + 'px; object-fit: contain;">';
      }) +
      '</div>';
  }

  largeBox.innerHTML = renderSizedSvg(48);
  medBox.innerHTML = renderSizedSvg(24);
  smallBox.innerHTML = renderSizedSvg(16);
}

function updateMetadata() {
  const name = document.getElementById('name').value.trim() || 'Icon Name';
  document.getElementById('preview-meta-name').innerText = name;

  const catSelect = document.getElementById('category_select');
  const catText = catSelect.options[catSelect.selectedIndex]?.text || 'General';
  document.getElementById('preview-meta-category').innerText = catText;

  const isActive = document.getElementById('is_active').checked;
  const statusEl = document.getElementById('preview-meta-status');
  statusEl.innerText = isActive ? 'Active' : 'Inactive';
  statusEl.style.color = isActive ? '#16a34a' : '#dc2626';
}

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
  updateMetadata();
}

document.addEventListener('DOMContentLoaded', function() {
  toggleSourceType(currentSource);

  document.getElementById('name').addEventListener('input', updateMetadata);
  document.getElementById('category_select').addEventListener('change', updateMetadata);
  document.getElementById('is_active').addEventListener('change', updateMetadata);

  updateMetadata();
});
</script>
@endsection
