@extends('layouts.portal')

@section('title', 'Assigned Projects')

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
    <h1 class="page-heading">My Assigned Client Projects</h1>
    <p class="page-subheading">View project specifications, deliverables, and log your milestone updates.</p>
  </div>
</div>

<div class="content-panel">
  <div class="panel-body">
    @if ($assignments->isEmpty())
      <div class="empty-state">
        <p>No project assignments currently assigned to your account.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Project Name</th>
              <th>Client / Industry</th>
              <th>Role on Team</th>
              <th>Engagement Status</th>
              <th>Project Stage</th>
              <th style="text-align: right;">Action</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($assignments as $asgn)
              <tr>
                <td>
                  <strong>{{ $asgn->project->name }}</strong>
                </td>
                <td>
                  <div>{{ $asgn->project->client ? $asgn->project->client->company_name : 'Enterprise Client' }}</div>
                  <small style="color: #64748b;">{{ $asgn->project->industry }}</small>
                </td>
                <td>
                  <span style="font-weight: 600; color: var(--navy-primary);">{{ $asgn->role_in_project }}</span>
                </td>
                <td>
                  <span class="status-pill status-pill--active">{{ ucfirst($asgn->status) }}</span>
                </td>
                <td>
                  <span class="status-pill" style="background: #e0f2fe; color: #0369a1;">
                    {{ ucwords(str_replace('_', ' ', $asgn->project->status)) }}
                  </span>
                </td>
                <td style="text-align: right;">
                  <a href="{{ route('collaborator.projects.show', $asgn->project) }}" class="secondary-button" style="padding: 0.35rem 0.75rem; font-size: 0.82rem;">
                    Workspace & Updates &rarr;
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
