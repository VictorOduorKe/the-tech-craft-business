@extends('layouts.admin')

@section('title', 'Edit Managed Icon: ' . $icon->name)

@section('content')
@php
  $inUseCount = $icon->usageCount();
@endphp

<x-breadcrumbs :items="[
  ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
  ['label' => 'Icon Gallery', 'url' => route('admin.icons.index')],
  ['label' => $icon->name],
  ['label' => 'Edit'],
]" />

<div class="content-header" style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; margin-top: 1rem; margin-bottom: 2rem;">
  <div>
    <a href="{{ route('admin.icons.index') }}" class="secondary-button" style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.35rem 0.75rem; font-size: 0.85rem; margin-bottom: 0.75rem;">
      <x-icon name="arrow_back" class="btn-icon" />
      <span>Back to Icon Gallery</span>
    </a>
    <h1 class="page-title" style="margin: 0; font-size: 1.75rem; color: var(--navy-primary);">Edit Icon: {{ $icon->name }}</h1>
    <p class="page-subtitle" style="margin: 0.35rem 0 0 0; color: #64748b; font-size: 0.95rem;">
      Modify metadata, category, and vector markup for this managed icon.
    </p>
  </div>

  <div>
    @if ($inUseCount === 0)
      <form method="POST" action="{{ route('admin.icons.destroy', $icon) }}" onsubmit="return confirm('Permanently delete icon \'{{ addslashes($icon->name) }}\'? This cannot be undone.');">
        @csrf
        @method('DELETE')
        <button type="submit" class="secondary-button" style="color: #dc2626; border-color: #fca5a5;">
          <x-icon name="delete" class="btn-icon" style="fill: #dc2626;" />
          <span>Delete Icon</span>
        </button>
      </form>
    @else
      <button type="button" class="secondary-button" style="opacity: 0.6; cursor: not-allowed;" title="Cannot delete icon: currently assigned to {{ $inUseCount }} link(s). You can deactivate it instead.">
        <x-icon name="delete" class="btn-icon" style="fill: #94a3b8;" />
        <span>Delete Blocked (In Use by {{ $inUseCount }})</span>
      </button>
    @endif
  </div>
</div>

<div class="form-layout-split">
  {{-- Left: Edit Form --}}
  <div class="content-panel" style="background: #ffffff; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
    <div class="panel-header" style="padding: 1.25rem 1.5rem; border-bottom: 1px solid #f1f5f9; background: #fafbfc; display: flex; justify-content: space-between; align-items: center;">
      <h2 class="panel-title" style="margin: 0; font-size: 1.15rem; color: var(--navy-primary);">Icon Metadata</h2>
      <span style="font-size: 0.78rem; font-weight: 600; padding: 0.2rem 0.65rem; border-radius: 9999px; {{ $icon->isLibrary() ? 'background: #ede9fe; color: #6d28d9;' : 'background: #ccfbf1; color: #0f766e;' }}">
        {{ $icon->source_label }}
      </span>
    </div>

    <div class="panel-body" style="padding: 1.5rem;">
      <form method="POST" action="{{ route('admin.icons.update', $icon) }}" enctype="multipart/form-data" id="icon-form">
        @csrf
        @method('PUT')

        {{-- If Custom SVG, allow replacing file or markup --}}
        @if ($icon->isCustomSvg())
          <div style="margin-bottom: 1.5rem; background: #f8fafc; padding: 1.25rem; border-radius: 8px; border: 1px solid #e2e8f0;">
            <h3 style="margin: 0 0 0.75rem 0; font-size: 0.95rem; color: var(--navy-primary);">Update Custom SVG Vector</h3>

            <div class="form-group">
              <label class="form-label" for="svg_file">Upload New SVG File (Optional)</label>
              <input type="file" id="svg_file" name="svg_file" accept=".svg,image/svg+xml" class="form-input" onchange="handleSvgFileUpload(event)" style="padding: 0.4rem;" />
              <span class="form-help">SVG files only. Max 64 KB. Leave empty to keep existing vector markup.</span>
            </div>

            <div class="form-group" style="margin-top: 1rem;">
              <label class="form-label" for="svg_markup">Or Edit SVG Vector Markup</label>
              <textarea id="svg_markup" name="svg_markup" class="form-input" rows="4" style="font-family: monospace; font-size: 0.82rem;" oninput="handleSvgMarkupInput(this)">{{ old('svg_markup', $icon->svg_content) }}</textarea>
            </div>
          </div>
        @else
          <div style="margin-bottom: 1.5rem; background: #f8fafc; padding: 1rem 1.25rem; border-radius: 8px; border: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between;">
            <div>
              <strong style="font-size: 0.88rem; color: #334155;">Library Identifier:</strong>
              <code style="background: #e2e8f0; padding: 0.15rem 0.45rem; border-radius: 4px; font-size: 0.85rem; margin-left: 0.35rem;">{{ $icon->icon_identifier }}</code>
            </div>
            <span style="font-size: 0.8rem; color: #64748b;">Built-in application vector</span>
          </div>
        @endif

        {{-- Basic Metadata --}}
        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="name">Icon Name <span class="required-indicator">*</span></label>
            <input type="text" id="name" name="name" class="form-input" value="{{ old('name', $icon->name) }}" required />
            <span class="form-help">Human-readable name shown in selectors and galleries.</span>
          </div>

          <div class="form-group">
            <label class="form-label" for="slug">Programmatic Slug <span class="required-indicator">*</span></label>
            <input type="text" id="slug" name="slug" class="form-input" value="{{ old('slug', $icon->slug) }}" required />
            <span class="form-help">Unique identifier for referencing this icon in code.</span>
          </div>
        </div>

        {{-- Category & Sort Order --}}
        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="category_select">Category <span class="required-indicator">*</span></label>
            <select id="category_select" name="category" class="form-input" required onchange="handleCategoryChange(this)">
              @foreach ($categories as $catKey => $catLabel)
                <option value="{{ $catKey }}" {{ old('category', $icon->category) === $catKey ? 'selected' : '' }}>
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
            <input type="number" id="sort_order" name="sort_order" class="form-input" value="{{ old('sort_order', $icon->sort_order) }}" min="0" />
            <span class="form-help">Determines ordering in icon selectors and galleries.</span>
          </div>
        </div>

        {{-- Description --}}
        <div class="form-group">
          <label class="form-label" for="description">Description / Notes</label>
          <textarea id="description" name="description" class="form-input" rows="2">{{ old('description', $icon->description) }}</textarea>
        </div>

        {{-- Active Checkbox --}}
        <div class="form-group">
          <label class="form-check">
            <input type="checkbox" name="is_active" value="1" id="is_active" {{ old('is_active', $icon->is_active) ? 'checked' : '' }} />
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
            <span>Update Managed Icon</span>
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
          Preview across standard sizing contexts:
        </p>

        {{-- Large Box Preview --}}
        <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 1.5rem; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 1.25rem;">
          <div id="preview-large-box" style="width: 48px; height: 48px; display: flex; align-items: center; justify-content: center;">
            <x-managed-icon :icon="$icon" size="48" />
          </div>
          <span style="font-size: 0.75rem; color: #94a3b8; margin-top: 0.75rem; text-transform: uppercase; font-weight: 700;">48px Display</span>
        </div>

        {{-- Multi-size Preview Bar --}}
        <div style="display: flex; align-items: center; justify-content: space-around; padding: 0.85rem; background: #ffffff; border-radius: 8px; border: 1px solid #f1f5f9; margin-bottom: 1.25rem;">
          <div style="text-align: center;">
            <div id="preview-med-box" style="width: 24px; height: 24px; margin: 0 auto; display: flex; align-items: center; justify-content: center;">
              <x-managed-icon :icon="$icon" size="24" />
            </div>
            <span style="font-size: 0.72rem; color: #64748b; margin-top: 0.35rem; display: block;">24px (Standard)</span>
          </div>

          <div style="text-align: center;">
            <div id="preview-small-box" style="width: 16px; height: 16px; margin: 0 auto; display: flex; align-items: center; justify-content: center;">
              <x-managed-icon :icon="$icon" size="16" />
            </div>
            <span style="font-size: 0.72rem; color: #64748b; margin-top: 0.35rem; display: block;">16px (Buttons)</span>
          </div>
        </div>

        {{-- Metadata breakdown --}}
        <div style="font-size: 0.8rem; color: #475569; border-top: 1px solid #f1f5f9; padding-top: 0.75rem;">
          <div style="margin-bottom: 0.35rem;">
            <strong>Name:</strong> <span id="preview-meta-name" style="font-weight: 600;">{{ $icon->name }}</span>
          </div>
          <div style="margin-bottom: 0.35rem;">
            <strong>Category:</strong> <span id="preview-meta-category" style="font-weight: 600; color: #0369a1;">{{ $icon->category_label }}</span>
          </div>
          <div style="margin-bottom: 0.35rem;">
            <strong>Source:</strong> <span style="font-weight: 600; color: #6d28d9;">{{ $icon->source_label }}</span>
          </div>
          <div style="margin-bottom: 0.35rem;">
            <strong>Assignments:</strong>
            @if ($inUseCount > 0)
              <span style="color: #16a34a; font-weight: 600;">Used by {{ $inUseCount }} link(s)</span>
            @else
              <span style="color: #94a3b8;">Not currently assigned</span>
            @endif
          </div>
          <div>
            <strong>Status:</strong> <span id="preview-meta-status" style="color: {{ $icon->is_active ? '#16a34a' : '#dc2626' }}; font-weight: 600;">{{ $icon->is_active ? 'Active' : 'Inactive' }}</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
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
    const markupEl = document.getElementById('svg_markup');
    if (markupEl) markupEl.value = content;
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
  document.getElementById('name').addEventListener('input', updateMetadata);
  document.getElementById('category_select').addEventListener('change', updateMetadata);
  document.getElementById('is_active').addEventListener('change', updateMetadata);

  updateMetadata();
});
</script>
@endsection
