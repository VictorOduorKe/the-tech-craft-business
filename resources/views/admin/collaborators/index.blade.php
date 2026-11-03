@extends('layouts.admin')

@section('title', 'Collaborators Roster')

@section('content')
<div class="dashboard-header-block">
  <div>
    <h1 class="page-heading">Technical Collaborators Roster</h1>
    <p class="page-subheading">Manage vetted independent software engineers, DevOps specialists, and solution architects.</p>
  </div>
</div>

<div class="content-panel">
  <div class="panel-body">
    @if ($collaborators->isEmpty())
      <div class="empty-state">
        <p>No active collaborators in roster. Review pending collaborator applications to onboard specialists.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Collaborator</th>
              <th>Specialization & Skills</th>
              <th>Availability</th>
              <th>Assignments</th>
              <th>Public Roster</th>
              <th>Account Status</th>
              <th style="text-align: right;">Action</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($collaborators as $collab)
              @php
                $prof = $collab->collaboratorProfile;
              @endphp
              <tr>
                <td>
                  <div style="font-weight: 600;">{{ $collab->name }}</div>
                  <div style="font-size: 0.78rem; color: #64748b;">{{ $collab->email }}</div>
                  @if ($collab->phone)
                    <div style="font-size: 0.75rem; color: #94a3b8;">{{ $collab->phone }}</div>
                  @endif
                </td>
                <td>
                  <div style="font-weight: 500; color: #1e293b;">{{ $prof ? $prof->title : 'Engineer' }}</div>
                  @if ($prof && !empty($prof->skills))
                    <div style="display: flex; flex-wrap: wrap; gap: 0.25rem; margin-top: 0.35rem;">
                      @foreach (array_slice($prof->skills, 0, 3) as $skill)
                        <span style="font-size: 0.72rem; background: #f1f5f9; color: #475569; padding: 0.15rem 0.4rem; border-radius: 4px;">
                          {{ $skill }}
                        </span>
                      @endforeach
                      @if (count($prof->skills) > 3)
                        <span style="font-size: 0.72rem; color: #94a3b8;">+{{ count($prof->skills) - 3 }}</span>
                      @endif
                    </div>
                  @endif
                </td>
                <td>
                  @php
                    $avail = $prof ? $prof->availability_status : 'available';
                    $availStyles = [
                      'available' => 'background: #dcfce7; color: #15803d;',
                      'busy' => 'background: #fef3c7; color: #92400e;',
                      'not_available' => 'background: #f1f5f9; color: #64748b;',
                    ];
                  @endphp
                  <span class="status-pill" style="{{ $availStyles[$avail] ?? '' }}">
                    {{ ucwords(str_replace('_', ' ', $avail)) }}
                  </span>
                </td>
                <td>
                  <strong>{{ $collab->projectAssignments->count() }}</strong> active
                </td>
                <td>
                  @if ($prof && $prof->is_published)
                    <span class="status-pill status-pill--active">Listed</span>
                  @else
                    <span class="status-pill" style="background: #f1f5f9; color: #64748b;">Private</span>
                  @endif
                </td>
                <td>
                  @if ($collab->status->value === 'active')
                    <span class="status-pill status-pill--active">Active</span>
                  @elseif ($collab->status->value === 'pending_invitation')
                    <span class="status-pill" style="background: #e0f2fe; color: #0369a1;">Invited</span>
                  @else
                    <span class="status-pill" style="background: #fee2e2; color: #991b1b;">Suspended</span>
                  @endif
                </td>
                <td style="text-align: right;">
                  <a href="{{ route('admin.collaborators.edit', $collab) }}" class="secondary-button" style="padding: 0.35rem 0.75rem; font-size: 0.82rem;">
                    Edit
                  </a>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <div style="margin-top: 1.5rem;">
        {{ $collaborators->links() }}
      </div>
    @endif
  </div>
</div>
@endsection
