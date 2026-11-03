@extends('layouts.admin')

@section('title', 'Network Applications')

@section('content')
<div class="dashboard-header-block">
  <div>
    <h1 class="page-heading">Network Membership Applications</h1>
    <p class="page-subheading">Review applications from independent engineers, consultants, and business partners.</p>
  </div>
</div>

<div style="display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1.5rem;">
  <a href="{{ route('admin.applications.index') }}" class="secondary-button" style="padding: 0.4rem 0.8rem; font-size: 0.85rem; {{ !request('status') && !request('type') ? 'background: var(--navy-primary); color: white; border-color: var(--navy-primary);' : '' }}">
    All ({{ $counts['all'] }})
  </a>
  <a href="{{ route('admin.applications.index', ['status' => 'pending']) }}" class="secondary-button" style="padding: 0.4rem 0.8rem; font-size: 0.85rem; {{ request('status') === 'pending' && !request('type') ? 'background: #0284c7; color: white; border-color: #0284c7;' : '' }}">
    Pending ({{ $counts['pending'] }})
  </a>
  <a href="{{ route('admin.applications.index', ['type' => 'collaborator', 'status' => 'pending']) }}" class="secondary-button" style="padding: 0.4rem 0.8rem; font-size: 0.85rem; {{ request('type') === 'collaborator' ? 'background: #0284c7; color: white; border-color: #0284c7;' : '' }}">
    Collaborators ({{ $counts['collaborators'] }})
  </a>
  <a href="{{ route('admin.applications.index', ['type' => 'partner', 'status' => 'pending']) }}" class="secondary-button" style="padding: 0.4rem 0.8rem; font-size: 0.85rem; {{ request('type') === 'partner' ? 'background: #0284c7; color: white; border-color: #0284c7;' : '' }}">
    Partners ({{ $counts['partners'] }})
  </a>
  <a href="{{ route('admin.applications.index', ['status' => 'approved']) }}" class="secondary-button" style="padding: 0.4rem 0.8rem; font-size: 0.85rem; {{ request('status') === 'approved' ? 'background: #16a34a; color: white; border-color: #16a34a;' : '' }}">
    Approved ({{ $counts['approved'] }})
  </a>
  <a href="{{ route('admin.applications.index', ['status' => 'rejected']) }}" class="secondary-button" style="padding: 0.4rem 0.8rem; font-size: 0.85rem; {{ request('status') === 'rejected' ? 'background: #64748b; color: white; border-color: #64748b;' : '' }}">
    Declined ({{ $counts['rejected'] }})
  </a>
</div>

<div class="content-panel">
  <div class="panel-body">
    @if ($applications->isEmpty())
      <div class="empty-state">
        <p>No membership applications found matching criteria.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Applicant</th>
              <th>Network Role</th>
              <th>Organization / Specialization</th>
              <th>Status</th>
              <th>Submitted</th>
              <th style="text-align: right;">Action</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($applications as $app)
              <tr>
                <td>
                  <div style="font-weight: 600;">{{ $app->name }}</div>
                  <div style="font-size: 0.78rem; color: #64748b;">{{ $app->email }}</div>
                </td>
                <td>
                  @if ($app->type === 'collaborator')
                    <span class="status-pill" style="background: #e0f2fe; color: #0369a1;">Technical Collaborator</span>
                  @else
                    <span class="status-pill" style="background: #fef3c7; color: #92400e;">Business Partner</span>
                  @endif
                </td>
                <td>
                  <div>{{ $app->organization_name ?: 'Independent Specialist' }}</div>
                  @if ($app->skills_or_services)
                    <small style="color: #64748b;">{{ \Illuminate\Support\Str::limit($app->skills_or_services, 40) }}</small>
                  @endif
                </td>
                <td>
                  @php
                    $statusStyles = [
                      'pending' => 'background: #fef3c7; color: #92400e;',
                      'approved' => 'background: #dcfce7; color: #15803d;',
                      'rejected' => 'background: #fee2e2; color: #991b1b;',
                    ];
                  @endphp
                  <span class="status-pill" style="{{ $statusStyles[$app->status] ?? '' }}">
                    {{ ucfirst($app->status) }}
                  </span>
                </td>
                <td>
                  <span style="font-size: 0.85rem; color: #64748b;">{{ $app->created_at->format('M d, Y') }}</span>
                </td>
                <td style="text-align: right;">
                  <a href="{{ route('admin.applications.show', $app) }}" class="secondary-button" style="padding: 0.35rem 0.75rem; font-size: 0.82rem;">
                    Review
                  </a>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <div style="margin-top: 1.5rem;">
        {{ $applications->links() }}
      </div>
    @endif
  </div>
</div>
@endsection
