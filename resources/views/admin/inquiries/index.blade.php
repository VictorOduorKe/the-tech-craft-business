@extends('layouts.admin')

@section('title', 'Project Inquiries Pipeline')

@section('content')
<div class="dashboard-header-block">
  <div>
    <h1 class="page-heading">Client Inquiries & Business Pipeline</h1>
    <p class="page-subheading">Track inbound project proposals, scoping conversations, and enterprise leads.</p>
  </div>
</div>

<div style="display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1.5rem;">
  <a href="{{ route('admin.inquiries.index') }}" class="secondary-button" style="padding: 0.4rem 0.8rem; font-size: 0.85rem; {{ !request('status') ? 'background: var(--navy-primary); color: white; border-color: var(--navy-primary);' : '' }}">
    All ({{ $statusCounts['all'] }})
  </a>
  <a href="{{ route('admin.inquiries.index', ['status' => 'new']) }}" class="secondary-button" style="padding: 0.4rem 0.8rem; font-size: 0.85rem; {{ request('status') === 'new' ? 'background: #0284c7; color: white; border-color: #0284c7;' : '' }}">
    New ({{ $statusCounts['new'] }})
  </a>
  <a href="{{ route('admin.inquiries.index', ['status' => 'under_review']) }}" class="secondary-button" style="padding: 0.4rem 0.8rem; font-size: 0.85rem; {{ request('status') === 'under_review' ? 'background: #0284c7; color: white; border-color: #0284c7;' : '' }}">
    Under Review ({{ $statusCounts['under_review'] }})
  </a>
  <a href="{{ route('admin.inquiries.index', ['status' => 'contacted']) }}" class="secondary-button" style="padding: 0.4rem 0.8rem; font-size: 0.85rem; {{ request('status') === 'contacted' ? 'background: #0284c7; color: white; border-color: #0284c7;' : '' }}">
    Contacted ({{ $statusCounts['contacted'] }})
  </a>
  <a href="{{ route('admin.inquiries.index', ['status' => 'in_discussion']) }}" class="secondary-button" style="padding: 0.4rem 0.8rem; font-size: 0.85rem; {{ request('status') === 'in_discussion' ? 'background: #0284c7; color: white; border-color: #0284c7;' : '' }}">
    In Discussion ({{ $statusCounts['in_discussion'] }})
  </a>
  <a href="{{ route('admin.inquiries.index', ['status' => 'proposal_sent']) }}" class="secondary-button" style="padding: 0.4rem 0.8rem; font-size: 0.85rem; {{ request('status') === 'proposal_sent' ? 'background: #0284c7; color: white; border-color: #0284c7;' : '' }}">
    Proposal Sent ({{ $statusCounts['proposal_sent'] }})
  </a>
  <a href="{{ route('admin.inquiries.index', ['status' => 'converted']) }}" class="secondary-button" style="padding: 0.4rem 0.8rem; font-size: 0.85rem; {{ request('status') === 'converted' ? 'background: #16a34a; color: white; border-color: #16a34a;' : '' }}">
    Converted ({{ $statusCounts['converted'] }})
  </a>
  <a href="{{ route('admin.inquiries.index', ['status' => 'closed']) }}" class="secondary-button" style="padding: 0.4rem 0.8rem; font-size: 0.85rem; {{ request('status') === 'closed' ? 'background: #64748b; color: white; border-color: #64748b;' : '' }}">
    Closed ({{ $statusCounts['closed'] }})
  </a>
</div>

<div class="content-panel" style="margin-bottom: 1.5rem;">
  <div class="panel-body" style="padding: 1rem 1.25rem;">
    <form method="GET" action="{{ route('admin.inquiries.index') }}" style="display: flex; gap: 0.75rem;">
      @if (request('status'))
        <input type="hidden" name="status" value="{{ request('status') }}" />
      @endif
      <input type="text" name="search" class="form-input" placeholder="Search by reference, company, client name, or email..." value="{{ request('search') }}" style="max-width: 480px;" />
      <button type="submit" class="secondary-button">
        <x-icon name="search" class="btn-icon" />
        <span>Filter</span>
      </button>
      @if (request('search') || request('status'))
        <a href="{{ route('admin.inquiries.index') }}" class="secondary-button" style="color: #64748b;">Reset</a>
      @endif
    </form>
  </div>
</div>

<div class="content-panel">
  <div class="panel-body">
    @if ($inquiries->isEmpty())
      <div class="empty-state">
        <p>No inquiries found matching criteria.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Reference</th>
              <th>Requester & Org</th>
              <th>Area of Interest</th>
              <th>Status</th>
              <th>Assigned To</th>
              <th>Received</th>
              <th style="text-align: right;">Action</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($inquiries as $inquiry)
              <tr>
                <td>
                  <strong>{{ $inquiry->reference }}</strong>
                  <div style="font-size: 0.75rem; color: #64748b; text-transform: uppercase;">{{ $inquiry->type }}</div>
                </td>
                <td>
                  <div style="font-weight: 600;">{{ $inquiry->name }}</div>
                  @if ($inquiry->organization)
                    <div style="color: #475569; font-size: 0.82rem;">{{ $inquiry->organization }}</div>
                  @endif
                  <div style="color: #64748b; font-size: 0.78rem;">{{ $inquiry->email }}</div>
                </td>
                <td>
                  @if ($inquiry->service)
                    <span style="font-size: 0.82rem; font-weight: 600; color: var(--navy-primary);">{{ $inquiry->service->name }}</span>
                  @else
                    <span style="color: #64748b; font-size: 0.82rem;">General Scoping</span>
                  @endif
                </td>
                <td>
                  @php
                    $statusStyles = [
                      'new' => 'background: #e0f2fe; color: #0369a1;',
                      'under_review' => 'background: #fef3c7; color: #92400e;',
                      'contacted' => 'background: #e0e7ff; color: #4338ca;',
                      'in_discussion' => 'background: #f3e8ff; color: #7e22ce;',
                      'proposal_sent' => 'background: #fef08a; color: #854d0e;',
                      'converted' => 'background: #dcfce7; color: #15803d;',
                      'closed' => 'background: #f1f5f9; color: #64748b;',
                    ];
                  @endphp
                  <span class="status-pill" style="{{ $statusStyles[$inquiry->status] ?? '' }}">
                    {{ ucwords(str_replace('_', ' ', $inquiry->status)) }}
                  </span>
                </td>
                <td>
                  @if ($inquiry->assignedUser)
                    <span style="font-size: 0.85rem; color: #334155;">{{ $inquiry->assignedUser->name }}</span>
                  @else
                    <span style="font-size: 0.8rem; color: #94a3b8; font-style: italic;">Unassigned</span>
                  @endif
                </td>
                <td>
                  <span style="font-size: 0.85rem; color: #64748b;">{{ $inquiry->created_at->format('M d, Y') }}</span>
                </td>
                <td style="text-align: right;">
                  <a href="{{ route('admin.inquiries.show', $inquiry) }}" class="secondary-button" style="padding: 0.35rem 0.75rem; font-size: 0.82rem;">
                    Manage
                  </a>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <div style="margin-top: 1.5rem;">
        {{ $inquiries->links() }}
      </div>
    @endif
  </div>
</div>
@endsection
