@extends('layouts.admin')

@section('title', 'User Activities & Operational Audit Trail')

@section('content')
<div class="monitoring-shell">
  <div class="edit-page-header">
    <div class="edit-page-header__main">
      <x-breadcrumbs :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'System Monitoring', 'url' => route('admin.monitoring.analytics')],
        ['label' => 'User Activities'],
      ]" />
      <h1 class="edit-page-header__title">User Activities & Operational Audit Trail</h1>
      <p class="edit-page-header__subtitle">
        Searchable, server-side paginated stream of administrative commands, user sessions, and operational events.
      </p>
    </div>

    <div class="edit-page-header__actions">
      <a href="{{ route('admin.monitoring.analytics') }}" class="secondary-button">
        <x-icon name="dashboard" class="btn-icon" />
        <span>Analytics Dashboard</span>
      </a>
    </div>
  </div>

  {{-- Filters Bar --}}
  <div class="monitoring-filter-bar">
    <form method="GET" action="{{ route('admin.monitoring.user-activities') }}" class="monitoring-filter-form">
      <div class="monitoring-filter-group" style="flex: 1 1 200px;">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search description, IP, correlation ID, or user..." class="monitoring-filter-input" style="width: 100%;" />
      </div>

      <div class="monitoring-filter-group">
        <select name="user_id" class="monitoring-filter-select">
          <option value="">All Users</option>
          @foreach ($users as $u)
            <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
          @endforeach
        </select>
      </div>

      <div class="monitoring-filter-group">
        <select name="module" class="monitoring-filter-select">
          <option value="">All Modules</option>
          @foreach ($modules as $m)
            <option value="{{ $m }}" {{ request('module') === $m ? 'selected' : '' }}>{{ ucfirst($m) }}</option>
          @endforeach
        </select>
      </div>

      <div class="monitoring-filter-group">
        <select name="event_type" class="monitoring-filter-select">
          <option value="">All Event Types</option>
          @foreach ($eventTypes as $et)
            <option value="{{ $et }}" {{ request('event_type') === $et ? 'selected' : '' }}>{{ $et }}</option>
          @endforeach
        </select>
      </div>

      <div class="monitoring-filter-group">
        <select name="status" class="monitoring-filter-select">
          <option value="">All Statuses</option>
          <option value="success" {{ request('status') === 'success' ? 'selected' : '' }}>Success</option>
          <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
        </select>
      </div>

      <div class="monitoring-filter-group" style="gap: 0.35rem;">
        <input type="date" name="start_date" value="{{ request('start_date') }}" class="monitoring-filter-input" title="From Date" />
        <span style="color: #94a3b8;">to</span>
        <input type="date" name="end_date" value="{{ request('end_date') }}" class="monitoring-filter-input" title="To Date" />
      </div>

      <div style="display: flex; gap: 0.5rem; margin-left: auto;">
        <button type="submit" class="primary-button" style="padding: 0.45rem 1rem; font-size: 0.85rem;">
          <x-icon name="check" class="btn-icon" style="width: 14px; height: 14px;" />
          <span>Filter</span>
        </button>
        <a href="{{ route('admin.monitoring.user-activities') }}" class="secondary-button" style="padding: 0.45rem 0.85rem; font-size: 0.85rem;">
          Reset
        </a>
      </div>
    </form>
  </div>

  {{-- Activity Logs Table --}}
  <div class="content-panel" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.5rem; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
      <span style="font-size: 0.88rem; color: #64748b; font-weight: 600;">
        Showing {{ $activities->firstItem() ?? 0 }} to {{ $activities->lastItem() ?? 0 }} of {{ number_format($activities->total()) }} activities
      </span>
    </div>

    <div style="overflow-x: auto;">
      <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.88rem;">
        <thead>
          <tr style="border-bottom: 2px solid #f1f5f9; color: #64748b; font-size: 0.75rem; text-transform: uppercase;">
            <th style="padding: 0.75rem 0.85rem;">Date & Time</th>
            <th style="padding: 0.75rem 0.85rem;">User</th>
            <th style="padding: 0.75rem 0.85rem;">Activity Type</th>
            <th style="padding: 0.75rem 0.85rem;">Module</th>
            <th style="padding: 0.75rem 0.85rem;">Description</th>
            <th style="padding: 0.75rem 0.85rem;">Status</th>
            <th style="padding: 0.75rem 0.85rem; text-align: right;">Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($activities as $act)
            <tr style="border-bottom: 1px solid #f8fafc; transition: background 0.15s ease;">
              <td style="padding: 0.85rem; white-space: nowrap; color: #64748b; font-size: 0.82rem;">
                {{ $act->created_at ? $act->created_at->format('M d, Y H:i:s') : 'N/A' }}
              </td>
              <td style="padding: 0.85rem; white-space: nowrap;">
                @if ($act->user)
                  <div style="display: flex; flex-direction: column;">
                    <span style="font-weight: 700; color: #1e293b;">{{ $act->user->name }}</span>
                    <span style="font-size: 0.75rem; color: #64748b;">{{ $act->user->email }}</span>
                  </div>
                @else
                  <span style="font-weight: 600; color: #94a3b8; font-style: italic;">System / Automated</span>
                @endif
              </td>
              <td style="padding: 0.85rem; white-space: nowrap;">
                <span class="badge--event badge--event-{{ strtolower($act->event_type ?? 'update') }}">
                  {{ $act->event_type ?? 'UPDATE' }}
                </span>
              </td>
              <td style="padding: 0.85rem; white-space: nowrap;">
                <span class="badge--module">{{ $act->module ?? 'system' }}</span>
              </td>
              <td style="padding: 0.85rem; color: #334155; max-width: 400px; word-break: break-word;">
                {{ $act->description ?? $act->action }}
              </td>
              <td style="padding: 0.85rem; white-space: nowrap;">
                @if ($act->status === 'success')
                  <span class="badge--status-success">&check; Success</span>
                @else
                  <span class="badge--status-failed">&times; Failed</span>
                @endif
              </td>
              <td style="padding: 0.85rem; text-align: right; white-space: nowrap;">
                <button type="button" class="view-activity-btn secondary-button secondary-button--small" data-activity-id="{{ $act->id }}" style="padding: 0.25rem 0.65rem; font-size: 0.8rem;">
                  Inspect
                </button>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" style="text-align: center; padding: 3rem; color: #94a3b8;">
                No activity logs match the selected filter criteria.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    {{-- Pagination links --}}
    <div style="margin-top: 1.5rem;">
      {{ $activities->links() }}
    </div>
  </div>
</div>

{{-- Inspect Activity Modal Dialog --}}
<div class="monitoring-modal-backdrop" id="activity-detail-modal" role="dialog" aria-modal="true" aria-labelledby="activity-modal-title">
  <div class="monitoring-modal-container">
    <div class="monitoring-modal-header">
      <h3 id="activity-modal-title" style="margin: 0; font-size: 1.15rem; color: var(--navy-primary); font-weight: 700;">
        Activity Audit Inspection
      </h3>
      <button type="button" id="close-activity-modal" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #64748b;">
        &times;
      </button>
    </div>
    <div class="monitoring-modal-body" id="activity-modal-content">
      <p style="text-align: center; color: #64748b;">Select an activity record to inspect full telemetry.</p>
    </div>
    <div class="monitoring-modal-footer">
      <button type="button" class="secondary-button" onclick="document.getElementById('activity-detail-modal').style.display='none'">
        Close
      </button>
    </div>
  </div>
</div>
@endsection

@push('scripts')
  <script src="{{ asset('admin-analytics.js') }}?v={{ file_exists(public_path('admin-analytics.js')) ? filemtime(public_path('admin-analytics.js')) : '1.0' }}"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      TheTechCraftAnalytics.initActivityDetailModal();
    });
  </script>
@endpush
