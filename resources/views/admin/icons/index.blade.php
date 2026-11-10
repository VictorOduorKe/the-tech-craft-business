@extends('layouts.admin')

@section('title', 'Centralized Icon Management')

@section('content')
<div class="content-header" style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; margin-bottom: 2rem;">
  <div>
    <h1 class="page-title" style="margin: 0; font-size: 1.75rem; color: var(--navy-primary);">Icon Management</h1>
    <p class="page-subtitle" style="margin: 0.35rem 0 0 0; color: #64748b; font-size: 0.95rem;">
      Browse, search, register and manage vector icons for links, navigation, and website components.
    </p>
  </div>
  <div style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
    <a href="{{ route('admin.links.index') }}" class="secondary-button">
      <x-icon name="link" class="btn-icon" />
      <span>View Links</span>
    </a>
    <a href="{{ route('admin.icons.create') }}" class="primary-button">
      <x-icon name="add" class="btn-icon" />
      <span>Add New Icon</span>
    </a>
  </div>
</div>

{{-- Quick Statistics Grid --}}
<div class="metrics-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
  <div class="metric-card" style="background: #ffffff; padding: 1.25rem; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
    <div style="display: flex; justify-content: space-between; align-items: center;">
      <span style="font-size: 0.82rem; font-weight: 600; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em;">Total Icons</span>
      <x-icon name="devices" style="width: 20px; height: 20px; fill: #64748b;" />
    </div>
    <div style="font-size: 1.75rem; font-weight: 700; color: var(--navy-primary); margin-top: 0.5rem;">
      {{ $metrics['total'] }}
    </div>
  </div>

  <div class="metric-card" style="background: #ffffff; padding: 1.25rem; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
    <div style="display: flex; justify-content: space-between; align-items: center;">
      <span style="font-size: 0.82rem; font-weight: 600; text-transform: uppercase; color: #16a34a; letter-spacing: 0.05em;">Active Icons</span>
      <x-icon name="check-circle" style="width: 20px; height: 20px; fill: #16a34a;" />
    </div>
    <div style="font-size: 1.75rem; font-weight: 700; color: #16a34a; margin-top: 0.5rem;">
      {{ $metrics['active'] }}
    </div>
  </div>

  <div class="metric-card" style="background: #ffffff; padding: 1.25rem; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
    <div style="display: flex; justify-content: space-between; align-items: center;">
      <span style="font-size: 0.82rem; font-weight: 600; text-transform: uppercase; color: #4f46e5; letter-spacing: 0.05em;">Built-in Library</span>
      <x-icon name="folder" style="width: 20px; height: 20px; fill: #4f46e5;" />
    </div>
    <div style="font-size: 1.75rem; font-weight: 700; color: #4f46e5; margin-top: 0.5rem;">
      {{ $metrics['library'] }}
    </div>
  </div>

  <div class="metric-card" style="background: #ffffff; padding: 1.25rem; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
    <div style="display: flex; justify-content: space-between; align-items: center;">
      <span style="font-size: 0.82rem; font-weight: 600; text-transform: uppercase; color: #0d9488; letter-spacing: 0.05em;">Custom SVG Uploads</span>
      <x-icon name="cloud_upload" style="width: 20px; height: 20px; fill: #0d9488;" />
    </div>
    <div style="font-size: 1.75rem; font-weight: 700; color: #0d9488; margin-top: 0.5rem;">
      {{ $metrics['custom'] }}
    </div>
  </div>
</div>

{{-- Filters Panel --}}
<div class="content-panel" style="margin-bottom: 2rem; background: #ffffff; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
  <div class="panel-body" style="padding: 1.25rem;">
    <form method="GET" action="{{ route('admin.icons.index') }}" style="display: flex; flex-wrap: wrap; gap: 1rem; align-items: flex-end;">
      <div style="flex: 2; min-width: 240px;">
        <label for="filter_q" class="form-label" style="font-size: 0.85rem; margin-bottom: 0.35rem;">Search Icons</label>
        <div style="position: relative;">
          <input type="text" id="filter_q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-input" placeholder="Search by name, slug or description..." style="padding-left: 2.2rem; min-height: 42px;" />
          <x-icon name="search" style="position: absolute; left: 0.75rem; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; fill: #94a3b8;" />
        </div>
      </div>

      <div style="flex: 1; min-width: 170px;">
        <label for="filter_category" class="form-label" style="font-size: 0.85rem; margin-bottom: 0.35rem;">Category</label>
        <select id="filter_category" name="category" class="form-input" style="min-height: 42px;">
          <option value="all">All Categories</option>
          @foreach ($categories as $catKey => $catLabel)
            <option value="{{ $catKey }}" {{ ($filters['category'] ?? '') === $catKey ? 'selected' : '' }}>
              {{ $catLabel }}
            </option>
          @endforeach
        </select>
      </div>

      <div style="flex: 1; min-width: 150px;">
        <label for="filter_source" class="form-label" style="font-size: 0.85rem; margin-bottom: 0.35rem;">Source Type</label>
        <select id="filter_source" name="source" class="form-input" style="min-height: 42px;">
          <option value="all" {{ ($filters['source'] ?? '') === 'all' ? 'selected' : '' }}>All Sources</option>
          <option value="library" {{ ($filters['source'] ?? '') === 'library' ? 'selected' : '' }}>Built-in Library</option>
          <option value="custom_svg" {{ ($filters['source'] ?? '') === 'custom_svg' ? 'selected' : '' }}>Custom SVG</option>
        </select>
      </div>

      <div style="flex: 1; min-width: 140px;">
        <label for="filter_status" class="form-label" style="font-size: 0.85rem; margin-bottom: 0.35rem;">Status</label>
        <select id="filter_status" name="status" class="form-input" style="min-height: 42px;">
          <option value="all" {{ ($filters['status'] ?? '') === 'all' ? 'selected' : '' }}>All Statuses</option>
          <option value="active" {{ ($filters['status'] ?? '') === 'active' ? 'selected' : '' }}>Active Only</option>
          <option value="inactive" {{ ($filters['status'] ?? '') === 'inactive' ? 'selected' : '' }}>Inactive Only</option>
        </select>
      </div>

      <div style="display: flex; gap: 0.5rem; align-items: center;">
        <button type="submit" class="secondary-button" style="min-height: 42px; padding: 0 1.25rem;">
          <x-icon name="search" class="btn-icon" />
          <span>Filter</span>
        </button>
        @if (!empty($filters['q']) || (!empty($filters['category']) && $filters['category'] !== 'all') || (!empty($filters['source']) && $filters['source'] !== 'all') || (!empty($filters['status']) && $filters['status'] !== 'all'))
          <a href="{{ route('admin.icons.index') }}" class="secondary-button" style="min-height: 42px; padding: 0 0.85rem; color: #dc2626;" title="Reset Filters">
            <x-icon name="close" class="btn-icon" />
            <span>Reset</span>
          </a>
        @endif
      </div>
    </form>
  </div>
</div>

{{-- Icons Gallery --}}
<div class="content-panel" style="background: #ffffff; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05); overflow: hidden;">
  <div class="panel-header" style="display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.5rem; border-bottom: 1px solid #f1f5f9; background: #fafbfc;">
    <h2 class="panel-title" style="margin: 0; font-size: 1.15rem; color: var(--navy-primary);">
      Icon Gallery ({{ $icons->count() }})
    </h2>
    <span style="font-size: 0.82rem; color: #64748b;">
      Click any icon to preview or manage assignments.
    </span>
  </div>

  <div class="panel-body" style="padding: 1.5rem;">
    @if ($icons->isEmpty())
      <div style="text-align: center; padding: 4rem 1.5rem;">
        <x-icon name="devices" style="width: 48px; height: 48px; fill: #cbd5e1; margin-bottom: 1rem;" />
        <h3 style="font-size: 1.2rem; color: #1e293b; margin: 0 0 0.5rem 0;">No icons match the search criteria</h3>
        <p style="color: #64748b; font-size: 0.95rem; max-width: 450px; margin: 0 auto 1.5rem auto;">
          Try resetting filters or register a new icon from the built-in library or via custom SVG upload.
        </p>
        <a href="{{ route('admin.icons.create') }}" class="primary-button">
          <x-icon name="add" class="btn-icon" />
          <span>Register New Icon</span>
        </a>
      </div>
    @else
      <div class="icon-gallery-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 1.25rem;">
        @foreach ($icons as $icon)
          @php
            $inUseCount = $icon->usageCount();
          @endphp
          <div class="icon-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1.25rem; display: flex; flex-direction: column; justify-content: space-between; box-shadow: 0 1px 2px rgba(0,0,0,0.03); transition: transform 0.15s ease, box-shadow 0.15s ease;" onmouseover="this.style.boxShadow='0 4px 6px -1px rgba(0,0,0,0.08)'; this.style.borderColor='#cbd5e1';" onmouseout="this.style.boxShadow='0 1px 2px rgba(0,0,0,0.03)'; this.style.borderColor='#e2e8f0';">
            <div>
              {{-- Icon Display Box --}}
              <div style="height: 70px; background: #f8fafc; border-radius: 8px; display: flex; align-items: center; justify-content: center; margin-bottom: 1rem; border: 1px solid #f1f5f9; padding: 0.5rem;">
                <x-managed-icon :icon="$icon" size="36" />
              </div>

              {{-- Name & Slug --}}
              <div style="font-weight: 700; color: #1e293b; font-size: 0.95rem; margin-bottom: 0.2rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $icon->name }}">
                {{ $icon->name }}
              </div>
              <div style="font-size: 0.75rem; color: #94a3b8; font-family: monospace; margin-bottom: 0.75rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $icon->slug }}">
                {{ $icon->slug }}
              </div>

              {{-- Badges --}}
              <div style="display: flex; flex-wrap: wrap; gap: 0.35rem; margin-bottom: 0.75rem;">
                <span style="font-size: 0.72rem; padding: 0.15rem 0.5rem; border-radius: 9999px; font-weight: 600; text-transform: capitalize; background: #e0f2fe; color: #0369a1;">
                  {{ $icon->category_label }}
                </span>

                @if ($icon->isLibrary())
                  <span style="font-size: 0.72rem; padding: 0.15rem 0.5rem; border-radius: 9999px; font-weight: 600; background: #ede9fe; color: #6d28d9;">
                    Library
                  </span>
                @else
                  <span style="font-size: 0.72rem; padding: 0.15rem 0.5rem; border-radius: 9999px; font-weight: 600; background: #ccfbf1; color: #0f766e;">
                    Custom SVG
                  </span>
                @endif
              </div>

              {{-- Usage status --}}
              <div style="font-size: 0.78rem; color: #64748b; margin-bottom: 0.75rem; display: flex; align-items: center; gap: 0.35rem;">
                @if ($inUseCount > 0)
                  <x-icon name="link" style="width: 14px; height: 14px; fill: #16a34a;" />
                  <span style="color: #16a34a; font-weight: 600;">Used by {{ $inUseCount }} link{{ $inUseCount > 1 ? 's' : '' }}</span>
                @else
                  <span style="color: #94a3b8;">Unused</span>
                @endif
              </div>
            </div>

            {{-- Footer actions --}}
            <div style="border-top: 1px solid #f1f5f9; padding-top: 0.75rem; display: flex; justify-content: space-between; align-items: center;">
              {{-- Active toggle --}}
              <form method="POST" action="{{ route('admin.icons.toggle', $icon) }}" style="display: inline;">
                @csrf
                <button type="submit" style="background: none; border: none; cursor: pointer; padding: 0;" title="Click to {{ $icon->is_active ? 'deactivate' : 'activate' }}">
                  @if ($icon->is_active)
                    <span style="display: inline-flex; align-items: center; gap: 0.3rem; font-size: 0.75rem; font-weight: 600; color: #16a34a;">
                      <span style="width: 6px; height: 6px; border-radius: 50%; background: #16a34a;"></span>
                      Active
                    </span>
                  @else
                    <span style="display: inline-flex; align-items: center; gap: 0.3rem; font-size: 0.75rem; font-weight: 600; color: #dc2626;">
                      <span style="width: 6px; height: 6px; border-radius: 50%; background: #dc2626;"></span>
                      Inactive
                    </span>
                  @endif
                </button>
              </form>

              <div style="display: flex; gap: 0.35rem; align-items: center;">
                <a href="{{ route('admin.icons.edit', $icon) }}" class="secondary-button" style="padding: 0.3rem 0.55rem; font-size: 0.75rem;" title="Edit icon metadata">
                  <x-icon name="edit" style="width: 13px; height: 13px;" />
                </a>

                @if ($inUseCount === 0)
                  <form method="POST" action="{{ route('admin.icons.destroy', $icon) }}" onsubmit="return confirm('Permanently delete icon \'{{ addslashes($icon->name) }}\'?');" style="display: inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="secondary-button" style="padding: 0.3rem 0.55rem; font-size: 0.75rem; color: #dc2626; border-color: #fca5a5;" title="Delete unused icon">
                      <x-icon name="delete" style="width: 13px; height: 13px; fill: #dc2626;" />
                    </button>
                  </form>
                @else
                  <button type="button" class="secondary-button" style="padding: 0.3rem 0.55rem; font-size: 0.75rem; opacity: 0.4; cursor: not-allowed;" title="Cannot delete: currently assigned to {{ $inUseCount }} link(s)">
                    <x-icon name="delete" style="width: 13px; height: 13px; fill: #94a3b8;" />
                  </button>
                @endif
              </div>
            </div>
          </div>
        @endforeach
      </div>
    @endif
  </div>
</div>
@endsection
