@extends('layouts.admin')

@section('title', 'Business Partners')

@section('content')
<div class="dashboard-header-block">
  <div>
    <h1 class="page-heading">Business Partners Directory</h1>
    <p class="page-subheading">Manage verified corporate partners, solution vendors, and enterprise consortium members.</p>
  </div>
</div>

<div class="content-panel">
  <div class="panel-body">
    @if ($partners->isEmpty())
      <div class="empty-state">
        <p>No corporate partners registered. Review pending partner applications to onboard organizations.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Organization</th>
              <th>Representative</th>
              <th>Industry</th>
              <th>Joint Projects</th>
              <th>Directory Visibility</th>
              <th>Account Status</th>
              <th style="text-align: right;">Action</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($partners as $partner)
              @php
                $prof = $partner->partnerProfile;
              @endphp
              <tr>
                <td>
                  <div style="font-weight: 600;">{{ $prof ? $prof->organization_name : $partner->name }}</div>
                  @if ($prof && $prof->website_url)
                    <a href="{{ $prof->website_url }}" target="_blank" rel="noopener" style="font-size: 0.78rem; color: #2563eb;">
                      {{ $prof->website_url }}
                    </a>
                  @endif
                </td>
                <td>
                  <div>{{ $partner->name }}</div>
                  <div style="font-size: 0.78rem; color: #64748b;">{{ $partner->email }}</div>
                </td>
                <td>
                  <span style="font-size: 0.85rem; color: #334155;">{{ $prof ? $prof->industry : 'Enterprise' }}</span>
                </td>
                <td>
                  <strong>{{ $partner->projectAssignments->count() }}</strong> active
                </td>
                <td>
                  @if ($prof && $prof->is_published)
                    <span class="status-pill status-pill--active">Listed</span>
                  @else
                    <span class="status-pill" style="background: #f1f5f9; color: #64748b;">Private</span>
                  @endif
                </td>
                <td>
                  @if ($partner->status->value === 'active')
                    <span class="status-pill status-pill--active">Active</span>
                  @elseif ($partner->status->value === 'pending_invitation')
                    <span class="status-pill" style="background: #e0f2fe; color: #0369a1;">Invited</span>
                  @else
                    <span class="status-pill" style="background: #fee2e2; color: #991b1b;">Suspended</span>
                  @endif
                </td>
                <td style="text-align: right;">
                  <a href="{{ route('admin.partners.edit', $partner) }}" class="secondary-button" style="padding: 0.35rem 0.75rem; font-size: 0.82rem;">
                    Edit
                  </a>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <div style="margin-top: 1.5rem;">
        {{ $partners->links() }}
      </div>
    @endif
  </div>
</div>
@endsection
