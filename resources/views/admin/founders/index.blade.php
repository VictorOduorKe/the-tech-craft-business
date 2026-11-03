@extends('layouts.admin')

@section('title', 'Founders & Leadership Management')

@section('content')
<div class="dashboard-header-block">
  <div>
    <h1 class="page-heading">Founders & Leadership Profiles</h1>
    <p class="page-subheading">Manage dynamic executive leadership and founder profiles displayed on the public About page.</p>
  </div>
  <a href="{{ route('admin.founders.create') }}" class="primary-button">
    <x-icon name="add" class="btn-icon" />
    <span>Add Founder Profile</span>
  </a>
</div>

<div class="metrics-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); margin-bottom: 1.5rem;">
  <div class="metric-card">
    <div class="metric-card__header">
      <span class="metric-card__label">Total Profiles</span>
      <x-icon name="groups" class="metric-card__icon" />
    </div>
    <div class="metric-card__value">{{ $stats['total'] }}</div>
    <div class="metric-card__subtext">Founders & Leadership configured</div>
  </div>

  <div class="metric-card">
    <div class="metric-card__header">
      <span class="metric-card__label">Active (Public)</span>
      <x-icon name="check" class="metric-card__icon" style="color: #10b981;" />
    </div>
    <div class="metric-card__value" style="color: #10b981;">{{ $stats['active'] }}</div>
    <div class="metric-card__subtext">Visible on the About page</div>
  </div>

  <div class="metric-card">
    <div class="metric-card__header">
      <span class="metric-card__label">Inactive (Hidden)</span>
      <x-icon name="close" class="metric-card__icon" style="color: #64748b;" />
    </div>
    <div class="metric-card__value" style="color: #64748b;">{{ $stats['inactive'] }}</div>
    <div class="metric-card__subtext">Hidden from public view</div>
  </div>
</div>

<div class="content-panel">
  <div class="panel-body">
    @if ($founders->isEmpty())
      <div class="empty-state">
        <p>No founder or leadership profiles recorded yet. Click "Add Founder Profile" to create the first profile.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th style="width: 70px;">Avatar</th>
              <th>Name & Designation</th>
              <th>Biography Excerpt</th>
              <th>Links</th>
              <th>Sort Order</th>
              <th>Status</th>
              <th style="text-align: right; min-width: 180px;">Actions</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($founders as $founder)
              <tr>
                <td>
                  @if ($founder->image_url)
                    <img src="{{ $founder->image_url }}" alt="{{ $founder->name }}" style="width: 48px; height: 48px; border-radius: 50%; object-fit: cover; border: 2px solid #e2e8f0;" />
                  @else
                    <div style="width: 48px; height: 48px; border-radius: 50%; background: #141a70; color: #ffffff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.95rem; border: 2px solid #e2e8f0;">
                      {{ $founder->initials }}
                    </div>
                  @endif
                </td>
                <td>
                  <strong>{{ $founder->name }}</strong>
                  <div style="font-size: 0.82rem; color: #e97926; font-weight: 600;">
                    {{ $founder->role }}
                  </div>
                </td>
                <td style="max-width: 280px;">
                  <span style="font-size: 0.85rem; color: #475569; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                    {{ $founder->short_description }}
                  </span>
                </td>
                <td>
                  <div style="display: flex; gap: 0.35rem; flex-wrap: wrap;">
                    <span class="status-pill" style="background: #eff6ff; color: #1d4ed8; font-size: 0.75rem;" title="Social Links">
                      {{ $founder->social_links_count }} Social
                    </span>
                    <span class="status-pill" style="background: #fdf2f8; color: #be185d; font-size: 0.75rem;" title="Portfolio Links">
                      {{ $founder->portfolio_links_count }} Portfolio
                    </span>
                  </div>
                </td>
                <td>
                  <span style="font-weight: 600; color: #334155;">{{ $founder->display_order }}</span>
                </td>
                <td>
                  <form method="POST" action="{{ route('admin.founders.toggle', $founder) }}" style="display: inline;">
                    @csrf
                    <button type="submit" class="status-pill {{ $founder->is_active ? 'status-pill--active' : '' }}" style="cursor: pointer; border: none; font-size: 0.78rem;" title="Click to toggle visibility">
                      {{ $founder->is_active ? 'Active' : 'Hidden' }}
                    </button>
                  </form>
                </td>
                <td style="text-align: right;">
                  <div style="display: inline-flex; gap: 0.4rem; align-items: center;">
                    <a href="{{ route('admin.founders.edit', $founder) }}" class="secondary-button" style="padding: 0.35rem 0.65rem; font-size: 0.8rem;">
                      Edit
                    </a>
                    <form method="POST" action="{{ route('admin.founders.destroy', $founder) }}" onsubmit="return confirm('Are you sure you want to delete {{ addslashes($founder->name) }}? This action cannot be undone.');" style="display: inline;">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="secondary-button" style="padding: 0.35rem 0.65rem; font-size: 0.8rem; color: #dc2626; border-color: #fca5a5;">
                        Delete
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <div style="margin-top: 1.5rem;">
        {{ $founders->links() }}
      </div>
    @endif
  </div>
</div>
@endsection

