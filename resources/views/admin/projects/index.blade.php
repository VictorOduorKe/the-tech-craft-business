@extends('layouts.admin')

@section('title', 'Projects Management')

@section('content')
<div class="dashboard-header-block">
  <div>
    <h1 class="page-heading">Client Projects & Case Studies</h1>
    <p class="page-subheading">Manage portfolio case studies, active delivery engagements, and technical scopes.</p>
  </div>
  <a href="{{ route('admin.projects.create') }}" class="primary-button">
    <x-icon name="add" class="btn-icon" />
    <span>Add Project</span>
  </a>
</div>

<div class="content-panel">
  <div class="panel-body">
    @if ($projects->isEmpty())
      <div class="empty-state">
        <p>No projects registered. Click "Add Project" to record an enterprise project or case study.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Project Name</th>
              <th>Client / Industry</th>
              <th>Status</th>
              <th>Services</th>
              <th>Visibility</th>
              <th style="text-align: right;">Actions</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($projects as $project)
              <tr>
                <td>
                  <strong>{{ $project->name }}</strong>
                  <div class="text-muted" style="font-size: 0.8rem; color: #64748b;">/projects/{{ $project->slug }}</div>
                </td>
                <td>
                  <div>{{ $project->client ? $project->client->company_name : 'Confidential Client' }}</div>
                  <small style="color: #64748b;">{{ $project->industry }}</small>
                </td>
                <td>
                  @php
                    $statusStyles = [
                      'completed' => 'background: #e8f5e9; color: #1b5e20;',
                      'in_progress' => 'background: #e3f2fd; color: #0d47a1;',
                      'planned' => 'background: #fef3c7; color: #92400e;',
                      'archived' => 'background: #f1f5f9; color: #475569;',
                    ];
                  @endphp
                  <span class="status-pill" style="{{ $statusStyles[$project->status] ?? '' }}">
                    {{ ucwords(str_replace('_', ' ', $project->status)) }}
                  </span>
                </td>
                <td>
                  <div style="display: flex; flex-wrap: wrap; gap: 0.25rem;">
                    @foreach ($project->services as $service)
                      <span style="font-size: 0.72rem; background: #f1f5f9; color: #334155; padding: 0.15rem 0.4rem; border-radius: 4px;">
                        {{ $service->name }}
                      </span>
                    @endforeach
                  </div>
                </td>
                <td>
                  @if ($project->is_published)
                    <span class="status-pill status-pill--active">Published</span>
                  @else
                    <span class="status-pill" style="background: #f1f5f9; color: #475569;">Draft</span>
                  @endif
                </td>
                <td style="text-align: right;">
                  <div style="display: inline-flex; gap: 0.5rem; align-items: center;">
                    <a href="{{ route('projects.show', $project->slug) }}" target="_blank" class="secondary-button" style="padding: 0.35rem 0.65rem; font-size: 0.8rem;" title="View public page" aria-label="View public project page">
                      <x-icon name="open_in_new" class="table-action-icon" ariaLabel="Open public project page" />
                    </a>
                    <a href="{{ route('admin.projects.edit', $project) }}" class="secondary-button" style="padding: 0.35rem 0.65rem; font-size: 0.8rem;">
                      Edit
                    </a>
                    <form method="POST" action="{{ route('admin.projects.destroy', $project) }}" onsubmit="return confirm('Delete project \'{{ $project->name }}\'?');" style="display: inline;">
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
    @endif
  </div>
</div>
@endsection
