@extends('layouts.portal')

@section('title', 'Joint Initiatives')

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
    <h1 class="page-heading">Joint Venture Projects & Initiatives</h1>
    <p class="page-subheading">Review collaborative enterprise delivery engagements where your organization is a key consortium partner.</p>
  </div>
</div>

<div class="content-panel">
  <div class="panel-body">
    @if ($assignments->isEmpty())
      <div class="empty-state">
        <p>No active joint initiatives are currently recorded for your organization.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Initiative Name</th>
              <th>Client / Market</th>
              <th>Consortium Role</th>
              <th>Status</th>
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
                <td>
                  <div>{{ $asgn->project->client ? $asgn->project->client->company_name : 'Enterprise Engagement' }}</div>
                  <small style="color: #64748b;">{{ $asgn->project->industry }}</small>
                </td>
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
