@extends('layouts.admin')

@section('title', 'Security Monitoring')

@section('content')
<div class="dashboard-header-block">
  <div>
    <h1 class="dashboard-page-title">Security Monitoring</h1>
    <p class="dashboard-page-subtitle">Track authentication thresholds, brute-force protection events, suspicious IPs, and alert deliveries.</p>
  </div>
</div>

{{-- Top Statistics --}}
<div class="metrics-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px;">
  <div class="metric-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 18px;">
    <span class="metric-label" style="font-size: 0.8rem; font-weight: 600; text-transform: uppercase; color: #64748b;">Total Events</span>
    <div style="margin-top: 6px; font-size: 1.8rem; font-weight: 800; color: #0f172a;">{{ $stats['total'] }}</div>
    <span style="font-size: 0.8rem; color: #64748b;">Recorded incidents</span>
  </div>

  <div class="metric-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 18px;">
    <span class="metric-label" style="font-size: 0.8rem; font-weight: 600; text-transform: uppercase; color: #64748b;">Unreviewed</span>
    <div style="margin-top: 6px; font-size: 1.8rem; font-weight: 800; color: {{ $stats['unreviewed'] > 0 ? '#d97706' : '#16a34a' }};">
      {{ $stats['unreviewed'] }}
    </div>
    <span style="font-size: 0.8rem; color: #64748b;">Pending review</span>
  </div>

  <div class="metric-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 18px;">
    <span class="metric-label" style="font-size: 0.8rem; font-weight: 600; text-transform: uppercase; color: #64748b;">High / Critical</span>
    <div style="margin-top: 6px; font-size: 1.8rem; font-weight: 800; color: {{ $stats['high_critical'] > 0 ? '#dc2626' : '#475569' }};">
      {{ $stats['high_critical'] }}
    </div>
    <span style="font-size: 0.8rem; color: #64748b;">High risk alerts</span>
  </div>

  <div class="metric-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 18px;">
    <span class="metric-label" style="font-size: 0.8rem; font-weight: 600; text-transform: uppercase; color: #64748b;">Lockouts Triggered</span>
    <div style="margin-top: 6px; font-size: 1.8rem; font-weight: 800; color: #7c3aed;">
      {{ $stats['threshold_exceeded'] }}
    </div>
    <span style="font-size: 0.8rem; color: #64748b;">5+ failed attempts</span>
  </div>

  <div class="metric-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 18px;">
    <span class="metric-label" style="font-size: 0.8rem; font-weight: 600; text-transform: uppercase; color: #64748b;">Last 24 Hours</span>
    <div style="margin-top: 6px; font-size: 1.8rem; font-weight: 800; color: #2563eb;">
      {{ $stats['last_24h'] }}
    </div>
    <span style="font-size: 0.8rem; color: #64748b;">Recent activity</span>
  </div>
</div>

{{-- Suspicious IPs Banner (if any) --}}
@if ($suspiciousIps->isNotEmpty())
  <div style="background: #fffbeb; border: 1px solid #fef3c7; border-left: 4px solid #f59e0b; border-radius: 8px; padding: 16px 20px; margin-bottom: 24px;">
    <h3 style="font-size: 0.95rem; font-weight: 700; color: #92400e; margin: 0 0 8px;">Suspicious Source IP Addresses Detected</h3>
    <div style="display: flex; gap: 12px; flex-wrap: wrap;">
      @foreach ($suspiciousIps as $ip)
        <a href="{{ route('admin.security.index', ['ip_address' => $ip->ip_address]) }}" style="background: #ffffff; border: 1px solid #fde68a; border-radius: 6px; padding: 4px 10px; font-size: 0.85rem; text-decoration: none; color: #78350f; font-family: monospace;">
          {{ $ip->ip_address }} (<strong>{{ $ip->incident_count }}</strong> events)
        </a>
      @endforeach
    </div>
  </div>
@endif

{{-- Filters --}}
<div class="filter-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 18px; margin-bottom: 24px;">
  <form method="GET" action="{{ route('admin.security.index') }}" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; align-items: flex-end;">
    <div class="form-group" style="margin: 0;">
      <label for="event_type" class="form-label" style="font-size: 0.8rem;">Event Type</label>
      <select id="event_type" name="event_type" class="form-input" style="padding: 8px 12px; font-size: 0.85rem;">
        <option value="">All Event Types</option>
        <option value="login_failed" {{ request('event_type') === 'login_failed' ? 'selected' : '' }}>Login Failed</option>
        <option value="login_threshold_exceeded" {{ request('event_type') === 'login_threshold_exceeded' ? 'selected' : '' }}>Login Threshold Exceeded</option>
        <option value="login_locked_out" {{ request('event_type') === 'login_locked_out' ? 'selected' : '' }}>Login Locked Out</option>
        <option value="suspicious_ip_activity" {{ request('event_type') === 'suspicious_ip_activity' ? 'selected' : '' }}>Suspicious IP Activity</option>
      </select>
    </div>

    <div class="form-group" style="margin: 0;">
      <label for="severity" class="form-label" style="font-size: 0.8rem;">Severity</label>
      <select id="severity" name="severity" class="form-input" style="padding: 8px 12px; font-size: 0.85rem;">
        <option value="">All Severities</option>
        <option value="low" {{ request('severity') === 'low' ? 'selected' : '' }}>Low</option>
        <option value="medium" {{ request('severity') === 'medium' ? 'selected' : '' }}>Medium</option>
        <option value="high" {{ request('severity') === 'high' ? 'selected' : '' }}>High</option>
        <option value="critical" {{ request('severity') === 'critical' ? 'selected' : '' }}>Critical</option>
      </select>
    </div>

    <div class="form-group" style="margin: 0;">
      <label for="is_reviewed" class="form-label" style="font-size: 0.8rem;">Review Status</label>
      <select id="is_reviewed" name="is_reviewed" class="form-input" style="padding: 8px 12px; font-size: 0.85rem;">
        <option value="">All Statuses</option>
        <option value="0" {{ request('is_reviewed') === '0' ? 'selected' : '' }}>Unreviewed</option>
        <option value="1" {{ request('is_reviewed') === '1' ? 'selected' : '' }}>Reviewed</option>
      </select>
    </div>

    <div class="form-group" style="margin: 0;">
      <label for="ip_address" class="form-label" style="font-size: 0.8rem;">IP Address</label>
      <input type="text" id="ip_address" name="ip_address" value="{{ request('ip_address') }}" placeholder="127.0.0.1" class="form-input" style="padding: 8px 12px; font-size: 0.85rem;" />
    </div>

    <div class="form-group" style="margin: 0;">
      <label for="identifier" class="form-label" style="font-size: 0.8rem;">Masked Identifier</label>
      <input type="text" id="identifier" name="identifier" value="{{ request('identifier') }}" placeholder="ad***@domain.com" class="form-input" style="padding: 8px 12px; font-size: 0.85rem;" />
    </div>

    <div style="display: flex; gap: 8px;">
      <button type="submit" class="secondary-button" style="padding: 8px 16px; font-size: 0.85rem;">
        Filter
      </button>
      @if (request()->hasAny(['event_type', 'severity', 'is_reviewed', 'ip_address', 'identifier', 'date_from', 'date_to']))
        <a href="{{ route('admin.security.index') }}" class="secondary-button" style="padding: 8px 12px; font-size: 0.85rem;">
          Reset
        </a>
      @endif
    </div>
  </form>
</div>

{{-- Security Events Table --}}
<div class="table-container" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px;">
  @if ($events->isEmpty())
    <div style="padding: 32px; text-align: center; color: #64748b;">
      No security events match the current filter criteria.
    </div>
  @else
    <table class="data-table" style="width: 100%; border-collapse: collapse;">
      <thead>
        <tr style="border-bottom: 2px solid #e2e8f0; text-align: left; font-size: 0.85rem; color: #64748b;">
          <th style="padding: 10px;">Severity</th>
          <th style="padding: 10px;">Event Type</th>
          <th style="padding: 10px;">Target Identifier</th>
          <th style="padding: 10px;">Source IP</th>
          <th style="padding: 10px;">Alerts</th>
          <th style="padding: 10px;">Review Status</th>
          <th style="padding: 10px;">Timestamp</th>
          <th style="padding: 10px; text-align: right;">Action</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($events as $event)
          <tr style="border-bottom: 1px solid #f1f5f9; font-size: 0.9rem;">
            <td style="padding: 12px 10px;">
              @if ($event->severity === 'critical')
                <span class="badge" style="background: #fee2e2; color: #991b1b; padding: 3px 8px; border-radius: 4px; font-weight: 700; font-size: 0.75rem;">CRITICAL</span>
              @elseif ($event->severity === 'high')
                <span class="badge" style="background: #ffedd5; color: #c2410c; padding: 3px 8px; border-radius: 4px; font-weight: 700; font-size: 0.75rem;">HIGH</span>
              @elseif ($event->severity === 'medium')
                <span class="badge" style="background: #fef3c7; color: #b45309; padding: 3px 8px; border-radius: 4px; font-weight: 700; font-size: 0.75rem;">MEDIUM</span>
              @else
                <span class="badge" style="background: #f1f5f9; color: #475569; padding: 3px 8px; border-radius: 4px; font-weight: 700; font-size: 0.75rem;">LOW</span>
              @endif
            </td>
            <td style="padding: 12px 10px; font-weight: 600; color: #0f172a;">
              {{ $event->event_type }}
            </td>
            <td style="padding: 12px 10px; font-family: monospace; color: #334155;">
              {{ $event->account_identifier ?? 'N/A' }}
            </td>
            <td style="padding: 12px 10px; font-family: monospace; color: #475569;">
              {{ $event->ip_address }}
            </td>
            <td style="padding: 12px 10px;">
              @if ($event->notifications->isNotEmpty())
                <span class="badge" style="background: #dbeafe; color: #1e40af; padding: 3px 6px; border-radius: 4px; font-size: 0.75rem;">
                  {{ $event->notifications->count() }} alert(s)
                </span>
              @else
                <span style="color: #94a3b8; font-size: 0.85rem;">None</span>
              @endif
            </td>
            <td style="padding: 12px 10px;">
              @if ($event->is_reviewed)
                <span class="badge" style="background: #dcfce7; color: #15803d; padding: 3px 6px; border-radius: 4px; font-size: 0.75rem; font-weight: 600;">
                  Reviewed
                </span>
              @else
                <span class="badge" style="background: #fef3c7; color: #b45309; padding: 3px 6px; border-radius: 4px; font-size: 0.75rem; font-weight: 600;">
                  Unreviewed
                </span>
              @endif
            </td>
            <td style="padding: 12px 10px; color: #64748b; font-size: 0.85rem;">
              {{ $event->created_at->format('Y-m-d H:i:s') }}
            </td>
            <td style="padding: 12px 10px; text-align: right;">
              <a href="{{ route('admin.security.show', $event) }}" class="secondary-button secondary-button--small">
                Details
              </a>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>

    <div style="margin-top: 20px;">
      {{ $events->links() }}
    </div>
  @endif
</div>
@endsection

