@extends('layouts.portal')

@section('title', 'Project - ' . $project->name)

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
    <a href="{{ route('collaborator.projects') }}" class="back-link">
      &larr; Back to Assigned Projects
    </a>
    <h1 class="page-heading" style="margin-top: 0.25rem;">{{ $project->name }}</h1>
    <p class="page-subheading">
      Your Assigned Role: <strong style="color: var(--navy-primary);">{{ $assignment->role_in_project }}</strong> &bull; Client: {{ $project->client ? $project->client->company_name : 'Enterprise Engagement' }}
    </p>
  </div>
</div>

<div class="dashboard-split-grid">
  <!-- Left Column: Scope & Timeline Updates -->
  <div>
    <div class="content-panel" style="margin-bottom: 1.5rem;">
      <div class="panel-header">
        <h2 class="panel-title">Technical Brief & Architecture Scope</h2>
      </div>
      <div class="panel-body">
        <div style="margin-bottom: 1rem;">
          <h4 style="margin: 0 0 0.35rem 0; font-size: 0.88rem; color: #64748b; text-transform: uppercase;">Overview</h4>
          <p style="margin: 0; font-size: 0.95rem; line-height: 1.6; color: #1e293b;">{{ $project->summary }}</p>
        </div>

        @if ($project->problem_statement)
          <div style="margin-bottom: 1rem; border-top: 1px solid #f1f5f9; padding-top: 0.75rem;">
            <h4 style="margin: 0 0 0.35rem 0; font-size: 0.88rem; color: #64748b; text-transform: uppercase;">Client Challenge</h4>
            <p style="margin: 0; font-size: 0.92rem; line-height: 1.6; color: #334155;">{{ $project->problem_statement }}</p>
          </div>
        @endif

        @if ($project->solution_delivered)
          <div style="margin-bottom: 1rem; border-top: 1px solid #f1f5f9; padding-top: 0.75rem;">
            <h4 style="margin: 0 0 0.35rem 0; font-size: 0.88rem; color: #64748b; text-transform: uppercase;">Target Technical Solution</h4>
            <p style="margin: 0; font-size: 0.92rem; line-height: 1.6; color: #334155;">{{ $project->solution_delivered }}</p>
          </div>
        @endif

        @if (!empty($project->technologies))
          <div style="border-top: 1px solid #f1f5f9; padding-top: 0.75rem;">
            <h4 style="margin: 0 0 0.5rem 0; font-size: 0.88rem; color: #64748b; text-transform: uppercase;">Core Technologies</h4>
            <div style="display: flex; flex-wrap: wrap; gap: 0.35rem;">
              @foreach ($project->technologies as $tech)
                <span style="font-size: 0.78rem; font-weight: 600; background: #e0f2fe; color: #0369a1; padding: 0.2rem 0.55rem; border-radius: 4px;">
                  {{ $tech }}
                </span>
              @endforeach
            </div>
          </div>
        @endif
      </div>
    </div>

    <!-- Progress Updates Stream -->
    <div class="content-panel">
      <div class="panel-header">
        <h2 class="panel-title">Project Progress Updates & Milestones</h2>
      </div>
      <div class="panel-body">
        @if ($project->updates->isEmpty())
          <p class="empty-state" style="padding: 1.5rem 0;">No updates posted for this project yet. Submit your first progress update below.</p>
        @else
          <div class="activity-timeline" style="margin-bottom: 2rem;">
            @foreach ($project->updates as $upd)
              <div class="activity-item">
                <div class="activity-dot"></div>
                <div class="activity-body">
                  <div class="activity-action" style="display: flex; justify-content: space-between; align-items: baseline;">
                    <span><strong>{{ $upd->title }}</strong> &bull; <small style="color: #64748b;">{{ $upd->user ? $upd->user->name : 'Collaborator' }}</small></span>
                    <span style="font-size: 0.75rem; color: #94a3b8;">{{ $upd->created_at->format('M d, Y H:i') }}</span>
                  </div>
                  <div style="font-size: 0.88rem; color: #475569; margin-top: 0.35rem; line-height: 1.5; white-space: pre-wrap;">{{ $upd->update_text }}</div>
                </div>
              </div>
            @endforeach
          </div>
        @endif

        <h3 style="font-size: 1rem; color: var(--navy-primary); margin-top: 1.5rem; margin-bottom: 0.75rem;">
          Post Progress Update
        </h3>

        <form method="POST" action="{{ route('collaborator.projects.updates.store', $project) }}">
          @csrf
          <div class="form-group">
            <label class="form-label" for="update_title">Milestone / Title <span class="required-indicator">*</span></label>
            <input type="text" id="update_title" name="title" class="form-input" placeholder="e.g. Completed database indexing and load testing" required />
          </div>

          <div class="form-group">
            <label class="form-label" for="update_text">Detailed Progress Notes <span class="required-indicator">*</span></label>
            <textarea id="update_text" name="update_text" class="form-input" rows="4" placeholder="Detail components built, tests executed, pull requests merged, or blockers..." required></textarea>
          </div>

          <button type="submit" class="primary-button">
            <x-icon name="send" class="btn-icon" />
            <span>Submit Update</span>
          </button>
        </form>
      </div>
    </div>
  </div>

  <!-- Right Column: Meta & Scope Info -->
  <div>
    <div class="content-panel">
      <div class="panel-header">
        <h2 class="panel-title">Engagement Meta</h2>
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
            <div style="font-size: 0.75rem; color: #64748b; text-transform: uppercase; font-weight: 700;">Industry</div>
            <div style="font-size: 0.95rem; color: #1e293b;">{{ $project->industry }}</div>
          </div>

          <div>
            <div style="font-size: 0.75rem; color: #64748b; text-transform: uppercase; font-weight: 700;">Assigned Role</div>
            <div style="font-size: 0.95rem; font-weight: 600; color: var(--navy-primary);">{{ $assignment->role_in_project }}</div>
          </div>

          @if ($assignment->notes)
            <div>
              <div style="font-size: 0.75rem; color: #64748b; text-transform: uppercase; font-weight: 700;">Role Briefing Notes</div>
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
