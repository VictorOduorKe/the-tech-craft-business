@extends('layouts.portal')

@section('title', 'Partner Dashboard')

@section('portal_nav')
<div class="sidebar-group">
  <span class="sidebar-group-title">Partner Portal</span>
  <a href="{{ route('partner.dashboard') }}" class="sidebar-link {{ request()->routeIs('partner.dashboard') ? 'sidebar-link--active' : '' }}">
    <x-icon name="dashboard" class="sidebar-icon" />
    <span>Dashboard</span>
  </a>
  <a href="{{ route('partner.projects') }}" class="sidebar-link {{ request()->routeIs('partner.projects*') ? 'sidebar-link--active' : '' }}">
    <x-icon name="handshake" class="sidebar-icon" />
    <span>Joint Initiatives</span>
  </a>
  <a href="{{ route('partner.profile') }}" class="sidebar-link {{ request()->routeIs('partner.profile*') ? 'sidebar-link--active' : '' }}">
    <x-icon name="business" class="sidebar-icon" />
    <span>Organization Profile</span>
  </a>
</div>
@endsection

@section('content')
<div class="dashboard-header-block">
  <div>
    <h1 class="page-heading">Partner Consortium Workspace</h1>
    <p class="page-subheading">Welcome back, {{ $user->name }} ({{ $profile->organization_name ?: 'Partner Organization' }}). Manage your joint ventures, enterprise bids, and strategic engagements.</p>
  </div>
  <a href="{{ route('partner.profile') }}" class="secondary-button">
    <x-icon name="edit" class="btn-icon" />
    <span>Update Organization Profile</span>
  </a>
</div>

<div class="metrics-grid">
  <div class="metric-card">
    <div class="metric-card__header">
      <span class="metric-card__label">Active Joint Projects</span>
      <x-icon name="handshake" class="metric-card__icon" />
    </div>
    <div class="metric-card__value">{{ $stats['active_projects'] }}</div>
    <span class="metric-card__subtext">Collaborative delivery</span>
  </div>

  <div class="metric-card">
    <div class="metric-card__header">
      <span class="metric-card__label">Total Engagements</span>
      <x-icon name="folder" class="metric-card__icon" />
    </div>
    <div class="metric-card__value">{{ $stats['total_initiatives'] }}</div>
    <span class="metric-card__subtext">Consortium initiatives</span>
  </div>

  <div class="metric-card">
    <div class="metric-card__header">
      <span class="metric-card__label">Organization Status</span>
      <x-icon name="security" class="metric-card__icon" />
    </div>
    <div class="metric-card__value" style="font-size: 1.35rem; font-weight: 700; color: #15803d;">
      Verified Partner
    </div>
    <span class="metric-card__subtext">Accredited network member</span>
  </div>
</div>

<div class="content-panel">
  <div class="panel-header">
    <h2 class="panel-title">Active Joint Initiatives</h2>
    <a href="{{ route('partner.projects') }}" class="panel-action-link">View All</a>
  </div>
  <div class="panel-body">
    @if ($assignments->isEmpty())
      <div class="empty-state">
        <p>No joint venture projects are currently active for your organization. When an enterprise joint venture or project is commissioned, it will appear here.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Initiative</th>
              <th>Client / Market</th>
              <th>Consortium Role</th>
              <th>Project Status</th>
              <th>Commissioned</th>
              <th style="text-align: right;">Action</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($assignments as $asgn)
              <tr>
                <td>
                  <strong>{{ $asgn->project->name }}</strong>
                </td>
                <td>{{ $asgn->project->client ? $asgn->project->client->company_name : 'Enterprise Engagement' }}</td>
                <td>
                  <span style="font-weight: 600; color: var(--navy-primary);">{{ $asgn->role_in_project }}</span>
                </td>
                <td>
                  <span class="status-pill status-pill--active">{{ ucwords(str_replace('_', ' ', $asgn->project->status)) }}</span>
                </td>
                <td>{{ $asgn->assigned_at ? $asgn->assigned_at->format('M d, Y') : $asgn->created_at->format('M d, Y') }}</td>
                <td style="text-align: right;">
                  <a href="{{ route('partner.projects.show', $asgn->project) }}" class="secondary-button" style="padding: 0.35rem 0.75rem; font-size: 0.82rem;">
                    View Scope &rarr;
                  </a>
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
