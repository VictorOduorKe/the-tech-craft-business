@extends('layouts.admin')

@section('title', 'Centralized Link Management')

@section('content')
<div class="content-header" style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; margin-bottom: 2rem;">
  <div>
    <h1 class="page-title" style="margin: 0; font-size: 1.75rem; color: var(--navy-primary);">Link Management</h1>
    <p class="page-subtitle" style="margin: 0.35rem 0 0 0; color: #64748b; font-size: 0.95rem;">
      Centrally register, organize, activate, and manage reusable website, social media, and navigation links.
    </p>
  </div>
  <div style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
    <a href="{{ route('admin.links.create') }}" class="primary-button">
      <x-icon name="add" class="btn-icon" />
      <span>Add New Link</span>
    </a>
  </div>
</div>

{{-- Quick Statistics Grid --}}
<div class="metrics-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
  <div class="metric-card" style="background: #ffffff; padding: 1.25rem; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
    <div style="display: flex; justify-content: space-between; align-items: center;">
      <span style="font-size: 0.82rem; font-weight: 600; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em;">Total Links</span>
      <x-icon name="link" style="width: 20px; height: 20px; fill: #64748b;" />
    </div>
    <div style="font-size: 1.75rem; font-weight: 700; color: var(--navy-primary); margin-top: 0.5rem;">
      {{ $metrics['total'] }}
    </div>
  </div>

  <div class="metric-card" style="background: #ffffff; padding: 1.25rem; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
    <div style="display: flex; justify-content: space-between; align-items: center;">
      <span style="font-size: 0.82rem; font-weight: 600; text-transform: uppercase; color: #16a34a; letter-spacing: 0.05em;">Active / Visible</span>
      <x-icon name="check-circle" style="width: 20px; height: 20px; fill: #16a34a;" />
    </div>
    <div style="font-size: 1.75rem; font-weight: 700; color: #16a34a; margin-top: 0.5rem;">
      {{ $metrics['active'] }}
    </div>
  </div>

  <div class="metric-card" style="background: #ffffff; padding: 1.25rem; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
    <div style="display: flex; justify-content: space-between; align-items: center;">
      <span style="font-size: 0.82rem; font-weight: 600; text-transform: uppercase; color: #dc2626; letter-spacing: 0.05em;">Inactive / Hidden</span>
      <x-icon name="close" style="width: 20px; height: 20px; fill: #dc2626;" />
    </div>
    <div style="font-size: 1.75rem; font-weight: 700; color: #dc2626; margin-top: 0.5rem;">
      {{ $metrics['inactive'] }}
    </div>
  </div>

  <div class="metric-card" style="background: #ffffff; padding: 1.25rem; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
    <div style="display: flex; justify-content: space-between; align-items: center;">
      <span style="font-size: 0.82rem; font-weight: 600; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em;">Categories</span>
      <x-icon name="folder" style="width: 20px; height: 20px; fill: #64748b;" />
    </div>
    <div style="font-size: 1.75rem; font-weight: 700; color: var(--navy-primary); margin-top: 0.5rem;">
      {{ $metrics['categories_count'] }}
    </div>
  </div>
</div>

{{-- Filters Panel --}}
<div class="content-panel" style="margin-bottom: 2rem; background: #ffffff; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
  <div class="panel-body" style="padding: 1.25rem;">
    <form method="GET" action="{{ route('admin.links.index') }}" style="display: flex; flex-wrap: wrap; gap: 1rem; align-items: flex-end;">
      <div style="flex: 2; min-width: 240px;">
        <label for="filter_q" class="form-label" style="font-size: 0.85rem; margin-bottom: 0.35rem;">Search Links</label>
        <div style="position: relative;">
          <input type="text" id="filter_q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-input" placeholder="Search by link title, URL, slug or label..." style="padding-left: 2.2rem; min-height: 42px;" />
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
          <span>Apply Filter</span>
        </button>
        @if (!empty($filters['q']) || (!empty($filters['category']) && $filters['category'] !== 'all') || (!empty($filters['status']) && $filters['status'] !== 'all'))
          <a href="{{ route('admin.links.index') }}" class="secondary-button" style="min-height: 42px; padding: 0 0.85rem; color: #dc2626;" title="Reset Filters">
            <x-icon name="close" class="btn-icon" />
            <span>Reset</span>
          </a>
        @endif
      </div>
    </form>
  </div>
</div>

{{-- Managed Links Table --}}
<div class="content-panel" style="background: #ffffff; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05); overflow: hidden;">
  <div class="panel-header" style="display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.5rem; border-bottom: 1px solid #f1f5f9; background: #fafbfc;">
    <h2 class="panel-title" style="margin: 0; font-size: 1.15rem; color: var(--navy-primary);">
      Registered Links ({{ $links->count() }})
    </h2>
    <span style="font-size: 0.82rem; color: #64748b;">
      Changes sync automatically across website headers, footers and pages.
    </span>
  </div>

  <div class="panel-body" style="padding: 0;">
    @if ($links->isEmpty())
      <div style="text-align: center; padding: 4rem 1.5rem;">
        <x-icon name="link" style="width: 48px; height: 48px; fill: #cbd5e1; margin-bottom: 1rem;" />
        <h3 style="font-size: 1.2rem; color: #1e293b; margin: 0 0 0.5rem 0;">No links found</h3>
        <p style="color: #64748b; font-size: 0.95rem; max-width: 450px; margin: 0 auto 1.5rem auto;">
          @if (!empty($filters['q']) || !empty($filters['category']) || !empty($filters['status']))
            No links match your current search criteria. Try clearing filters or searching with different keywords.
          @else
            No centralized links have been registered yet. Create your first link to use across website components.
          @endif
        </p>
        <a href="{{ route('admin.links.create') }}" class="primary-button">
          <x-icon name="add" class="btn-icon" />
          <span>Register New Link</span>
        </a>
      </div>
    @else
      <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.9rem;">
          <thead>
            <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #475569; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em;">
              <th style="padding: 0.85rem 1rem; width: 60px;">Order</th>
              <th style="padding: 0.85rem 1rem;">Link Details</th>
              <th style="padding: 0.85rem 1rem;">Destination URL</th>
              <th style="padding: 0.85rem 1rem;">Category</th>
              <th style="padding: 0.85rem 1rem; text-align: center;">Target</th>
              <th style="padding: 0.85rem 1rem; text-align: center;">Status</th>
              <th style="padding: 0.85rem 1rem; text-align: right;">Actions</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($links as $link)
              <tr style="border-bottom: 1px solid #f1f5f9; transition: background-color 0.15s ease;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
                {{-- Sort Order --}}
                <td style="padding: 1rem; font-weight: 600; color: #64748b; text-align: center;">
                  <span style="display: inline-block; padding: 0.2rem 0.55rem; background: #f1f5f9; border-radius: 6px; font-size: 0.82rem;">
                    {{ $link->sort_order }}
                  </span>
                </td>

                {{-- Link Details --}}
                <td style="padding: 1rem;">
                  <div style="display: flex; align-items: flex-start; gap: 0.75rem;">
                    <div style="width: 36px; height: 36px; border-radius: 8px; background: #eef2ff; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 0.15rem;">
                      <x-icon :name="$link->icon ?: 'link'" style="width: 18px; height: 18px; fill: var(--navy-primary);" />
                    </div>
                    <div style="min-width: 0;">
                      <div style="font-weight: 600; color: #1e293b; font-size: 0.95rem;">
                        {{ $link->name }}
                      </div>
                      @if (!empty($link->display_label) && $link->display_label !== $link->name)
                        <div style="font-size: 0.8rem; color: #64748b; margin-top: 0.15rem;">
                          Label: <span style="font-style: italic;">"{{ $link->display_label }}"</span>
                        </div>
                      @endif
                      <div style="font-size: 0.75rem; color: #94a3b8; font-family: monospace; margin-top: 0.25rem;">
                        slug: {{ $link->slug }}
                      </div>
                      @if (!empty($link->description))
                        <div style="font-size: 0.78rem; color: #64748b; margin-top: 0.35rem; line-height: 1.4;">
                          {{ Str::limit($link->description, 80) }}
                        </div>
                      @endif
                    </div>
                  </div>
                </td>

                {{-- Destination URL --}}
                <td style="padding: 1rem; max-width: 280px;">
                  <div style="display: flex; align-items: center; gap: 0.4rem; overflow: hidden;">
                    <a href="{{ $link->safe_url }}" target="_blank" rel="noopener noreferrer" style="color: #2563eb; text-decoration: none; word-break: break-all; font-family: monospace; font-size: 0.82rem;" title="{{ $link->url }}">
                      {{ Str::limit($link->url, 45) }}
                    </a>
                    <a href="{{ $link->safe_url }}" target="_blank" rel="noopener noreferrer" style="color: #64748b; display: inline-flex; align-items: center;" title="Open in new window">
                      <x-icon name="open_in_new" style="width: 14px; height: 14px; fill: #94a3b8;" />
                    </a>
                  </div>
                </td>

                {{-- Category --}}
                <td style="padding: 1rem;">
                  <span style="display: inline-block; padding: 0.25rem 0.65rem; border-radius: 9999px; font-size: 0.78rem; font-weight: 600; text-transform: capitalize; background: #e0f2fe; color: #0369a1;">
                    {{ $link->category_label }}
                  </span>
                </td>

                {{-- Target --}}
                <td style="padding: 1rem; text-align: center;">
                  @if ($link->open_in_new_tab)
                    <span style="font-size: 0.75rem; color: #475569; background: #f1f5f9; padding: 0.2rem 0.5rem; border-radius: 4px;" title="Opens in new tab with noopener">
                      New Tab
                    </span>
                  @else
                    <span style="font-size: 0.75rem; color: #94a3b8; background: #f8fafc; padding: 0.2rem 0.5rem; border-radius: 4px;">
                      Same Tab
                    </span>
                  @endif
                </td>

                {{-- Status --}}
                <td style="padding: 1rem; text-align: center;">
                  <form method="POST" action="{{ route('admin.links.toggle', $link) }}" style="display: inline;">
                    @csrf
                    <button type="submit" style="background: none; border: none; cursor: pointer; padding: 0;" title="Click to {{ $link->is_active ? 'deactivate' : 'activate' }}">
                      @if ($link->is_active)
                        <span style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.25rem 0.65rem; border-radius: 9999px; font-size: 0.78rem; font-weight: 600; background: #dcfce7; color: #15803d;">
                          <span style="width: 6px; height: 6px; border-radius: 50%; background: #16a34a;"></span>
                          Active
                        </span>
                      @else
                        <span style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.25rem 0.65rem; border-radius: 9999px; font-size: 0.78rem; font-weight: 600; background: #fee2e2; color: #b91c1c;">
                          <span style="width: 6px; height: 6px; border-radius: 50%; background: #dc2626;"></span>
                          Inactive
                        </span>
                      @endif
                    </button>
                  </form>
                </td>

                {{-- Actions --}}
                <td style="padding: 1rem; text-align: right;">
                  <div style="display: flex; gap: 0.5rem; justify-content: flex-end; align-items: center;">
                    <a href="{{ route('admin.links.edit', $link) }}" class="secondary-button" style="padding: 0.35rem 0.75rem; font-size: 0.8rem;" title="Edit Link">
                      <x-icon name="edit" class="btn-icon" style="width: 14px; height: 14px;" />
                      <span>Edit</span>
                    </a>

                    <form method="POST" action="{{ route('admin.links.destroy', $link) }}" onsubmit="return confirm('Permanently delete link \'{{ addslashes($link->name) }}\'? This action cannot be undone.');" style="display: inline;">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="secondary-button" style="padding: 0.35rem 0.65rem; font-size: 0.8rem; color: #dc2626; border-color: #fca5a5;" title="Delete Link">
                        <x-icon name="delete" class="btn-icon" style="width: 14px; height: 14px; fill: #dc2626;" />
                        <span>Delete</span>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>
</div>
@endsection
