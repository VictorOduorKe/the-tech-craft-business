@extends('layouts.admin')

@section('title', 'System Operations & Execution Monitoring')

@section('content')
<div class="monitoring-shell">
  <div class="edit-page-header">
    <div class="edit-page-header__main">
      <x-breadcrumbs :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'System Monitoring', 'url' => route('admin.monitoring.analytics')],
        ['label' => 'System Operations'],
      ]" />
      <h1 class="edit-page-header__title">System Operations & Execution Monitoring</h1>
      <p class="edit-page-header__subtitle">
        Operational telemetry tracking background queues, execution outcomes, scheduled tasks, and failure classifications.
      </p>
    </div>

    <div class="edit-page-header__actions">
      <a href="{{ route('admin.monitoring.analytics') }}" class="secondary-button">
        <x-icon name="dashboard" class="btn-icon" />
        <span>Analytics</span>
      </a>
      <a href="{{ route('admin.monitoring.health') }}" class="primary-button">
        <x-icon name="devices" class="btn-icon" />
        <span>System Health</span>
      </a>
    </div>
  </div>

  {{-- Operational Metric Cards --}}
  <div class="analytics-kpi-grid">
    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Overall Success Rate</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(16, 185, 129, 0.1); color: #059669;">
          <x-icon name="check" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val" style="color: #059669;">{{ $successRate }}%</p>
      <div class="analytics-kpi-card__bottom">
        <span>{{ number_format($successfulOps) }} of {{ number_format($totalOps) }} ops</span>
      </div>
    </div>

    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Failed Operations</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(239, 68, 68, 0.1); color: #dc2626;">
          <x-icon name="warning" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val" style="color: {{ $failedOps > 0 ? '#dc2626' : 'var(--navy-primary)' }};">
        {{ number_format($failedOps) }}
      </p>
      <div class="analytics-kpi-card__bottom">
        <span>Requires diagnostic review</span>
      </div>
    </div>

    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Failed Queue Jobs</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(245, 158, 11, 0.1); color: #d97706;">
          <x-icon name="settings" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val" style="color: {{ $failedJobsCount > 0 ? '#d97706' : 'var(--navy-primary)' }};">
        {{ number_format($failedJobsCount) }}
      </p>
      <div class="analytics-kpi-card__bottom">
        <span>Unprocessed background tasks</span>
      </div>
    </div>

    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Scheduler Heartbeat</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(59, 130, 246, 0.1); color: #2563eb;">
          <x-icon name="devices" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val" style="font-size: 1.25rem; font-weight: 700; margin-top: 0.35rem;">
        {{ $schedulerHeartbeat ? \Carbon\Carbon::parse($schedulerHeartbeat)->diffForHumans() : 'Active Heartbeat' }}
      </p>
      <div class="analytics-kpi-card__bottom">
        <span>Cron execution status</span>
      </div>
    </div>
  </div>

  {{-- Failure Categorization Breakdown --}}
  <div class="content-panel" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.5rem; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
    <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--navy-primary); margin: 0 0 0.25rem 0;">
      Failure Classification Breakdown
    </h3>
    <p style="font-size: 0.82rem; color: #64748b; margin: 0 0 1.25rem 0;">
      Distinguishes normal validation constraints and authentication blocks from unhandled application crashes.
    </p>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
      <div style="background: #f8fafc; padding: 1rem; border-radius: 8px; border: 1px solid #e2e8f0;">
        <span style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700;">Authentication Blocks</span>
        <p style="font-size: 1.5rem; font-weight: 800; color: #d97706; margin: 0.25rem 0;">{{ number_format($authFailures) }}</p>
        <span style="font-size: 0.78rem; color: #64748b;">Failed credentials or brute-force rate limits</span>
      </div>

      <div style="background: #f8fafc; padding: 1rem; border-radius: 8px; border: 1px solid #e2e8f0;">
        <span style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700;">Application Exceptions</span>
        <p style="font-size: 1.5rem; font-weight: 800; color: #dc2626; margin: 0.25rem 0;">{{ number_format($systemExceptions) }}</p>
        <span style="font-size: 0.78rem; color: #64748b;">Unhandled 500 errors and database query failures</span>
      </div>

      <div style="background: #f8fafc; padding: 1rem; border-radius: 8px; border: 1px solid #e2e8f0;">
        <span style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700;">Business Operation Constraints</span>
        <p style="font-size: 1.5rem; font-weight: 800; color: #2563eb; margin: 0.25rem 0;">{{ number_format($businessFailures) }}</p>
        <span style="font-size: 0.78rem; color: #64748b;">Capacity limits, permission checks, or soft constraints</span>
      </div>
    </div>
  </div>

  {{-- Failed Background Jobs Table (if any) --}}
  @if ($failedJobsCount > 0)
    <div class="content-panel" style="background: #ffffff; border-radius: 12px; border: 1px solid #fecaca; padding: 1.5rem; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
      <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem;">
        <div>
          <h3 style="font-size: 1.05rem; font-weight: 700; color: #b91c1c; margin: 0;">Failed Queue Jobs ({{ $failedJobsCount }})</h3>
          <p style="font-size: 0.82rem; color: #64748b; margin: 0.2rem 0 0 0;">Background workers encountered exceptions during queue processing.</p>
        </div>
      </div>

      <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.85rem;">
          <thead>
            <tr style="border-bottom: 2px solid #fee2e2; color: #991b1b; font-size: 0.75rem; text-transform: uppercase;">
              <th style="padding: 0.6rem;">ID</th>
              <th style="padding: 0.6rem;">Queue</th>
              <th style="padding: 0.6rem;">Failed At</th>
              <th style="padding: 0.6rem;">Exception Preview</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($failedJobs as $job)
              <tr style="border-bottom: 1px solid #fef2f2;">
                <td style="padding: 0.65rem; font-family: monospace; color: #64748b;">#{{ $job->id }}</td>
                <td style="padding: 0.65rem; font-weight: 600;">{{ $job->queue }}</td>
                <td style="padding: 0.65rem; color: #64748b;">{{ $job->failed_at }}</td>
                <td style="padding: 0.65rem; font-family: monospace; font-size: 0.78rem; color: #b91c1c; max-width: 500px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                  {{ substr($job->exception, 0, 150) }}...
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  @endif

  {{-- Operations Audit Trail --}}
  <div class="content-panel" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.5rem; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem;">
      <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--navy-primary); margin: 0;">
        System Operations Stream
      </h3>
    </div>

    <div style="overflow-x: auto;">
      <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.88rem;">
        <thead>
          <tr style="border-bottom: 2px solid #f1f5f9; color: #64748b; font-size: 0.75rem; text-transform: uppercase;">
            <th style="padding: 0.75rem 0.85rem;">Date & Time</th>
            <th style="padding: 0.75rem 0.85rem;">Operator</th>
            <th style="padding: 0.75rem 0.85rem;">Event Type</th>
            <th style="padding: 0.75rem 0.85rem;">Module</th>
            <th style="padding: 0.75rem 0.85rem;">Description</th>
            <th style="padding: 0.75rem 0.85rem;">Status</th>
            <th style="padding: 0.75rem 0.85rem; text-align: right;">Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($operations as $op)
            <tr style="border-bottom: 1px solid #f8fafc;">
              <td style="padding: 0.85rem; white-space: nowrap; color: #64748b; font-size: 0.82rem;">
                {{ $op->created_at ? $op->created_at->format('M d, Y H:i:s') : 'N/A' }}
              </td>
              <td style="padding: 0.85rem; white-space: nowrap; font-weight: 600; color: #1e293b;">
                {{ $op->user?->name ?? 'System' }}
              </td>
              <td style="padding: 0.85rem; white-space: nowrap;">
                <span class="badge--event badge--event-{{ strtolower($op->event_type ?? 'update') }}">
                  {{ $op->event_type ?? 'UPDATE' }}
                </span>
              </td>
              <td style="padding: 0.85rem; white-space: nowrap;">
                <span class="badge--module">{{ $op->module ?? 'system' }}</span>
              </td>
              <td style="padding: 0.85rem; color: #334155; max-width: 400px; word-break: break-word;">
                {{ $op->description ?? $op->action }}
              </td>
              <td style="padding: 0.85rem; white-space: nowrap;">
                @if ($op->status === 'success')
                  <span class="badge--status-success">&check; Success</span>
                @else
                  <span class="badge--status-failed">&times; Failed</span>
                @endif
              </td>
              <td style="padding: 0.85rem; text-align: right; white-space: nowrap;">
                <button type="button" class="view-activity-btn secondary-button secondary-button--small" data-activity-id="{{ $op->id }}" style="padding: 0.25rem 0.65rem; font-size: 0.8rem;">
                  Inspect
                </button>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" style="text-align: center; padding: 3rem; color: #94a3b8;">
                No system operations recorded.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div style="margin-top: 1.5rem;">
      {{ $operations->links() }}
    </div>
  </div>
</div>

{{-- Inspect Activity Modal Dialog --}}
<div class="monitoring-modal-backdrop" id="activity-detail-modal" role="dialog" aria-modal="true" aria-labelledby="activity-modal-title">
  <div class="monitoring-modal-container">
    <div class="monitoring-modal-header">
      <h3 id="activity-modal-title" style="margin: 0; font-size: 1.15rem; color: var(--navy-primary); font-weight: 700;">
        Operation Telemetry Inspection
      </h3>
      <button type="button" id="close-activity-modal" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #64748b;">
        &times;
      </button>
    </div>
    <div class="monitoring-modal-body" id="activity-modal-content">
      <p style="text-align: center; color: #64748b;">Select an operation record to inspect telemetry.</p>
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
