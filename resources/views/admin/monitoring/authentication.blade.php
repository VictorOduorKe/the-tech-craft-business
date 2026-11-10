@extends('layouts.admin')

@section('title', 'Authentication & Access Telemetry Monitoring')

@section('content')
<div class="monitoring-shell">
  <div class="edit-page-header">
    <div class="edit-page-header__main">
      <x-breadcrumbs :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'System Monitoring', 'url' => route('admin.monitoring.analytics')],
        ['label' => 'Authentication Monitoring'],
      ]" />
      <h1 class="edit-page-header__title">Authentication & Access Telemetry Monitoring</h1>
      <p class="edit-page-header__subtitle">
        Audit trail of successful sign-ins, logouts, credential rejections, brute-force attempts, and credential resets.
      </p>
    </div>

    <div class="edit-page-header__actions">
      <a href="{{ route('admin.security.index') }}" class="secondary-button">
        <x-icon name="security" class="btn-icon" />
        <span>Security Events Console</span>
      </a>
    </div>
  </div>

  {{-- Metrics --}}
  <div class="analytics-kpi-grid">
    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Successful Logins</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(16, 185, 129, 0.1); color: #059669;">
          <x-icon name="check" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val" style="color: #059669;">{{ number_format($totalLogins) }}</p>
      <div class="analytics-kpi-card__bottom">
        <span>Authorized portal entries</span>
      </div>
    </div>

    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Failed Login Attempts</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(239, 68, 68, 0.1); color: #dc2626;">
          <x-icon name="warning" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val" style="color: {{ $totalFailed > 0 ? '#dc2626' : 'var(--navy-primary)' }};">
        {{ number_format($totalFailed) }}
      </p>
      <div class="analytics-kpi-card__bottom">
        <span>Blocked invalid credentials</span>
      </div>
    </div>

    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">User Sign-Outs</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(20, 26, 112, 0.08); color: var(--navy-primary);">
          <x-icon name="logout" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val">{{ number_format($totalLogouts) }}</p>
      <div class="analytics-kpi-card__bottom">
        <span>Explicit session terminations</span>
      </div>
    </div>

    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Password Resets</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(139, 92, 246, 0.1); color: #7c3aed;">
          <x-icon name="security" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val">{{ number_format($passwordResets) }}</p>
      <div class="analytics-kpi-card__bottom">
        <span>Credential reset workflows</span>
      </div>
    </div>
  </div>

  {{-- Recent Failed Logins Investigation Card --}}
  @if ($recentFailed->isNotEmpty())
    <div class="content-panel" style="background: #ffffff; border-radius: 12px; border: 1px solid #fecaca; padding: 1.5rem; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
      <div style="margin-bottom: 1rem;">
        <h3 style="font-size: 1.05rem; font-weight: 700; color: #b91c1c; margin: 0;">
          Failed Authentication Investigation Stream
        </h3>
        <p style="font-size: 0.82rem; color: #64748b; margin: 0.2rem 0 0 0;">
          Tracks IP addresses, target account identifiers, and timestamps of failed authentication requests.
        </p>
      </div>

      <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.85rem;">
          <thead>
            <tr style="border-bottom: 2px solid #fee2e2; color: #991b1b; font-size: 0.75rem; text-transform: uppercase;">
              <th style="padding: 0.6rem;">Timestamp</th>
              <th style="padding: 0.6rem;">Target Identity</th>
              <th style="padding: 0.6rem;">Origin IP Address</th>
              <th style="padding: 0.6rem;">User Agent Preview</th>
              <th style="padding: 0.6rem; text-align: right;">Action</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($recentFailed as $fl)
              <tr style="border-bottom: 1px solid #fef2f2;">
                <td style="padding: 0.65rem; color: #64748b; white-space: nowrap;">
                  {{ $fl->created_at ? $fl->created_at->format('M d, Y H:i:s') : 'N/A' }}
                </td>
                <td style="padding: 0.65rem; font-weight: 700; color: #1e293b;">
                  {{ $fl->metadata['email'] ?? $fl->metadata['attempted_email'] ?? $fl->payload['email'] ?? ($fl->user?->email ?? 'Unknown Identifier') }}
                </td>
                <td style="padding: 0.65rem; font-family: monospace; color: #b91c1c;">
                  {{ $fl->ip_address ?? '127.0.0.1' }}
                </td>
                <td style="padding: 0.65rem; font-size: 0.78rem; color: #64748b; max-width: 320px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                  {{ $fl->user_agent ?? 'Unknown User-Agent' }}
                </td>
                <td style="padding: 0.65rem; text-align: right;">
                  <button type="button" class="view-activity-btn secondary-button secondary-button--small" data-activity-id="{{ $fl->id }}" style="padding: 0.2rem 0.5rem; font-size: 0.75rem;">
                    Inspect
                  </button>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  @endif

  {{-- Full Authentication Stream Table --}}
  <div class="content-panel" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.5rem; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem;">
      <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--navy-primary); margin: 0;">
        All Authentication Events ({{ number_format($authLogs->total()) }})
      </h3>
    </div>

    <div style="overflow-x: auto;">
      <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.88rem;">
        <thead>
          <tr style="border-bottom: 2px solid #f1f5f9; color: #64748b; font-size: 0.75rem; text-transform: uppercase;">
            <th style="padding: 0.75rem 0.85rem;">Date & Time</th>
            <th style="padding: 0.75rem 0.85rem;">Account</th>
            <th style="padding: 0.75rem 0.85rem;">Event Type</th>
            <th style="padding: 0.75rem 0.85rem;">IP Address</th>
            <th style="padding: 0.75rem 0.85rem;">Status</th>
            <th style="padding: 0.75rem 0.85rem; text-align: right;">Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($authLogs as $log)
            <tr style="border-bottom: 1px solid #f8fafc;">
              <td style="padding: 0.85rem; white-space: nowrap; color: #64748b; font-size: 0.82rem;">
                {{ $log->created_at ? $log->created_at->format('M d, Y H:i:s') : 'N/A' }}
              </td>
              <td style="padding: 0.85rem; white-space: nowrap;">
                @if ($log->user)
                  <span style="font-weight: 700; color: #1e293b;">{{ $log->user->name }}</span>
                  <span style="display: block; font-size: 0.75rem; color: #64748b;">{{ $log->user->email }}</span>
                @else
                  <span style="font-weight: 600; color: #94a3b8;">{{ $log->metadata['email'] ?? $log->payload['email'] ?? 'System/Visitor' }}</span>
                @endif
              </td>
              <td style="padding: 0.85rem; white-space: nowrap;">
                <span class="badge--event badge--event-{{ strtolower($log->event_type ?? 'login') }}">
                  {{ $log->event_type ?? 'LOGIN' }}
                </span>
              </td>
              <td style="padding: 0.85rem; font-family: monospace; font-size: 0.82rem; color: #475569;">
                {{ $log->ip_address ?? '127.0.0.1' }}
              </td>
              <td style="padding: 0.85rem; white-space: nowrap;">
                @if ($log->status === 'success')
                  <span class="badge--status-success">&check; Success</span>
                @else
                  <span class="badge--status-failed">&times; Failed</span>
                @endif
              </td>
              <td style="padding: 0.85rem; text-align: right; white-space: nowrap;">
                <button type="button" class="view-activity-btn secondary-button secondary-button--small" data-activity-id="{{ $log->id }}" style="padding: 0.25rem 0.65rem; font-size: 0.8rem;">
                  Inspect
                </button>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" style="text-align: center; padding: 3rem; color: #94a3b8;">
                No authentication events recorded.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div style="margin-top: 1.5rem;">
      {{ $authLogs->links() }}
    </div>
  </div>
</div>

{{-- Inspect Activity Modal Dialog --}}
<div class="monitoring-modal-backdrop" id="activity-detail-modal" role="dialog" aria-modal="true" aria-labelledby="activity-modal-title">
  <div class="monitoring-modal-container">
    <div class="monitoring-modal-header">
      <h3 id="activity-modal-title" style="margin: 0; font-size: 1.15rem; color: var(--navy-primary); font-weight: 700;">
        Authentication Telemetry Inspection
      </h3>
      <button type="button" id="close-activity-modal" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #64748b;">
        &times;
      </button>
    </div>
    <div class="monitoring-modal-body" id="activity-modal-content">
      <p style="text-align: center; color: #64748b;">Select an authentication record to inspect telemetry.</p>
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
