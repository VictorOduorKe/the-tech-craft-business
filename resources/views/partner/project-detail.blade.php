@extends('layouts.portal')

@section('title', 'Joint Project - ' . $project->name)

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
    <a href="{{ route('partner.projects') }}" class="back-link">
      &larr; Back to Joint Initiatives
    </a>
    <h1 class="page-heading" style="margin-top: 0.25rem;">{{ $project->name }}</h1>
    <p class="page-subheading">
      Consortium Role: <strong style="color: var(--navy-primary);">{{ $assignment->role_in_project }}</strong> &bull; Client: {{ $project->client ? $project->client->company_name : 'Enterprise Engagement' }}
    </p>
  </div>
</div>

<div class="dashboard-split-grid">
  <!-- Left Column: Scope & Deliverables -->
  <div>
    <div class="content-panel" style="margin-bottom: 1.5rem;">
      <div class="panel-header">
        <h2 class="panel-title">Initiative Architecture & Objectives</h2>
      </div>
      <div class="panel-body">
        <div style="margin-bottom: 1rem;">
          <h4 style="margin: 0 0 0.35rem 0; font-size: 0.88rem; color: #64748b; text-transform: uppercase;">Overview</h4>
          <p style="margin: 0; font-size: 0.95rem; line-height: 1.6; color: #1e293b;">{{ $project->summary }}</p>
        </div>

        @if ($project->problem_statement)
          <div style="margin-bottom: 1rem; border-top: 1px solid #f1f5f9; padding-top: 0.75rem;">
            <h4 style="margin: 0 0 0.35rem 0; font-size: 0.88rem; color: #64748b; text-transform: uppercase;">Enterprise Problem Statement</h4>
            <p style="margin: 0; font-size: 0.92rem; line-height: 1.6; color: #334155;">{{ $project->problem_statement }}</p>
          </div>
        @endif

        @if ($project->solution_delivered)
          <div style="margin-bottom: 1rem; border-top: 1px solid #f1f5f9; padding-top: 0.75rem;">
            <h4 style="margin: 0 0 0.35rem 0; font-size: 0.88rem; color: #64748b; text-transform: uppercase;">Consortium Solution & Delivery</h4>
            <p style="margin: 0; font-size: 0.92rem; line-height: 1.6; color: #334155;">{{ $project->solution_delivered }}</p>
          </div>
        @endif
      </div>
    </div>

    <!-- Milestones stream -->
    <div class="content-panel">
      <div class="panel-header">
        <h2 class="panel-title">Delivery Milestones & Status Feed</h2>
      </div>
      <div class="panel-body">
        @if ($project->updates->isEmpty())
          <p class="empty-state">No status milestones recorded yet.</p>
        @else
          <div class="activity-timeline">
            @foreach ($project->updates as $upd)
              <div class="activity-item">
                <div class="activity-dot"></div>
                <div class="activity-body">
                  <div class="activity-action" style="display: flex; justify-content: space-between; align-items: baseline;">
                    <span><strong>{{ $upd->title }}</strong> &bull; <small style="color: #64748b;">{{ $upd->user ? $upd->user->name : 'Team' }}</small></span>
                    <span style="font-size: 0.75rem; color: #94a3b8;">{{ $upd->created_at->format('M d, Y H:i') }}</span>
                  </div>
                  <div style="font-size: 0.88rem; color: #475569; margin-top: 0.35rem; line-height: 1.5; white-space: pre-wrap;">{{ $upd->update_text }}</div>
                </div>
              </div>
            @endforeach
          </div>
        @endif
      </div>
    </div>
  </div>

  <!-- Right Column: Metadata -->
  <div>
    <div class="content-panel">
      <div class="panel-header">
        <h2 class="panel-title">Consortium Meta</h2>
      </div>
      <div class="panel-body">
        <div style="display: flex; flex-direction: column; gap: 0.9rem;">
          <div>
            <div style="font-size: 0.75rem; color: #64748b; text-transform: uppercase; font-weight: 700;">Status</div>
            <div style="font-size: 0.95rem; font-weight: 600; text-transform: capitalize; color: #1e293b;">
              {{ ucwords(str_replace('_', ' ', $project->status)) }}
            </div>
          </div>

          <div>
            <div style="font-size: 0.75rem; color: #64748b; text-transform: uppercase; font-weight: 700;">Partner Organization</div>
            <div style="font-size: 0.95rem; font-weight: 600; color: #1e293b;">{{ auth()->user()->partnerProfile ? auth()->user()->partnerProfile->organization_name : auth()->user()->name }}</div>
          </div>

          <div>
            <div style="font-size: 0.75rem; color: #64748b; text-transform: uppercase; font-weight: 700;">Role in Initiative</div>
            <div style="font-size: 0.95rem; font-weight: 600; color: var(--navy-primary);">{{ $assignment->role_in_project }}</div>
          </div>

          @if ($assignment->notes)
            <div>
              <div style="font-size: 0.75rem; color: #64748b; text-transform: uppercase; font-weight: 700;">Consortium Agreement Notes</div>
              <div style="font-size: 0.88rem; color: #475569; background: #f8fafc; padding: 0.75rem; border-radius: 6px; border: 1px solid #e2e8f0; margin-top: 0.25rem;">
                {{ $assignment->notes }}
              </div>
            </div>
          @endif
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
