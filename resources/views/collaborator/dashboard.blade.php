@extends('layouts.portal')

@section('title', 'Collaborator Dashboard')

@section('portal_nav')
<div class="sidebar-group">
  <span class="sidebar-group-title">Collaborator Workspace</span>
  <a href="{{ route('collaborator.dashboard') }}" class="sidebar-link {{ request()->routeIs('collaborator.dashboard') ? 'sidebar-link--active' : '' }}">
    <x-icon name="dashboard" class="sidebar-icon" />
    <span>Dashboard</span>
  </a>
  <a href="{{ route('collaborator.projects') }}" class="sidebar-link {{ request()->routeIs('collaborator.projects*') ? 'sidebar-link--active' : '' }}">
    <x-icon name="work" class="sidebar-icon" />
    <span>Assigned Projects</span>
  </a>
  <a href="{{ route('collaborator.profile') }}" class="sidebar-link {{ request()->routeIs('collaborator.profile*') ? 'sidebar-link--active' : '' }}">
    <x-icon name="person" class="sidebar-icon" />
    <span>My Profile & Skills</span>
  </a>
</div>
@endsection

@section('content')
<div class="dashboard-header-block">
  <div>
    <h1 class="page-heading">Collaborator Workspace</h1>
    <p class="page-subheading">Welcome back, {{ $user->name }}. Manage your engineering profile, availability, and active client deliverables.</p>
  </div>
  <a href="{{ route('collaborator.profile') }}" class="secondary-button">
    <x-icon name="edit" class="btn-icon" />
    <span>Update Profile</span>
  </a>
</div>

<div class="metrics-grid">
  <div class="metric-card">
    <div class="metric-card__header">
      <span class="metric-card__label">Active Projects</span>
      <x-icon name="work" class="metric-card__icon" />
    </div>
    <div class="metric-card__value">{{ $stats['active_assignments'] }}</div>
    <span class="metric-card__subtext">Engagements in delivery</span>
  </div>

  <div class="metric-card">
    <div class="metric-card__header">
      <span class="metric-card__label">Total Initiatives</span>
      <x-icon name="folder" class="metric-card__icon" />
    </div>
    <div class="metric-card__value">{{ $stats['total_assignments'] }}</div>
    <span class="metric-card__subtext">Lifetime assigned projects</span>
  </div>

  <div class="metric-card">
    <div class="metric-card__header">
      <span class="metric-card__label">Availability</span>
      <x-icon name="schedule" class="metric-card__icon" />
    </div>
    <div class="metric-card__value" style="font-size: 1.35rem; font-weight: 700; text-transform: capitalize; color: #15803d;">
      {{ ucwords(str_replace('_', ' ', $profile->availability_status ?? 'available')) }}
    </div>
    <span class="metric-card__subtext">Current engagement status</span>
  </div>
</div>

<div class="content-panel">
  <div class="panel-header">
    <h2 class="panel-title">Assigned Client Projects</h2>
    <a href="{{ route('collaborator.projects') }}" class="panel-action-link">View All</a>
  </div>
  <div class="panel-body">
    @if ($assignments->isEmpty())
      <div class="empty-state">
        <p>You do not currently have any active project assignments. You will be notified when an administrator assigns you to a client engagement.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Project</th>
              <th>Client</th>
              <th>Your Role</th>
              <th>Status</th>
              <th>Assigned On</th>
              <th style="text-align: right;">Action</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($assignments as $asgn)
              <tr>
                <td>
                  <strong>{{ $asgn->project->name }}</strong>
                </td>
                <td>{{ $asgn->project->client ? $asgn->project->client->company_name : 'Enterprise Client' }}</td>
                <td>
                  <span style="font-weight: 600; color: var(--navy-primary);">{{ $asgn->role_in_project }}</span>
                </td>
                <td>
                  <span class="status-pill status-pill--active">{{ ucfirst($asgn->status) }}</span>
                </td>
                <td>{{ $asgn->assigned_at ? $asgn->assigned_at->format('M d, Y') : $asgn->created_at->format('M d, Y') }}</td>
                <td style="text-align: right;">
                  <a href="{{ route('collaborator.projects.show', $asgn->project) }}" class="secondary-button" style="padding: 0.35rem 0.75rem; font-size: 0.82rem;">
                    Workspace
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
