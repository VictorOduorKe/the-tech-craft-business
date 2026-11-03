@extends('layouts.admin')

@section('title', 'Error Diagnostics & Telemetry')

@section('content')
<div class="dashboard-header-block">
  <div>
    <h1 class="page-heading">Error Telemetry & Diagnostics</h1>
    <p class="page-subheading">Super Admin real-time monitoring of client JavaScript errors, API failures, and backend server exceptions.</p>
  </div>
  @if ($stats['total'] > 0)
    <form method="POST" action="{{ route('admin.diagnostics.errors.clear_resolved') }}" onsubmit="return confirm('Purge all resolved error records?');">
      @csrf
      <button type="submit" class="secondary-button" style="color: #64748b;">
        <x-icon name="delete" class="btn-icon" />
        <span>Clear Resolved Records</span>
      </button>
    </form>
  @endif
</div>

<div class="metrics-grid">
  <div class="metric-card">
    <div class="metric-card__header">
      <span class="metric-card__label">Total Recorded</span>
      <x-icon name="report" class="metric-card__icon" />
    </div>
    <div class="metric-card__value">{{ $stats['total'] }}</div>
    <span class="metric-card__subtext">Deduplicated exception fingerprints</span>
  </div>

  <div class="metric-card">
    <div class="metric-card__header">
      <span class="metric-card__label">Active / Unresolved</span>
      <x-icon name="warning" class="metric-card__icon" />
    </div>
    <div class="metric-card__value" style="color: {{ $stats['open'] > 0 ? '#dc2626' : '#15803d' }};">{{ $stats['open'] }}</div>
    <span class="metric-card__subtext">Pending engineering review</span>
  </div>

  <div class="metric-card">
    <div class="metric-card__header">
      <span class="metric-card__label">Client / Frontend</span>
      <x-icon name="code" class="metric-card__icon" />
    </div>
    <div class="metric-card__value">{{ $stats['frontend'] }}</div>
    <span class="metric-card__subtext">Browser runtime exceptions</span>
  </div>

  <div class="metric-card">
    <div class="metric-card__header">
      <span class="metric-card__label">Backend / Server</span>
      <x-icon name="cloud" class="metric-card__icon" />
    </div>
    <div class="metric-card__value">{{ $stats['backend'] }}</div>
    <span class="metric-card__subtext">Server runtime exceptions</span>
  </div>
</div>

<div class="content-panel">
  <div class="panel-body">
    @if ($errorReports->isEmpty())
      <div class="empty-state">
        <p>No error reports recorded. System telemetry reports nominal execution across all layers.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Severity & Source</th>
              <th>Category & Error Message</th>
              <th>Route / Context</th>
              <th>Count</th>
              <th>Last Seen</th>
              <th>Status</th>
              <th style="text-align: right;">Actions</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($errorReports as $err)
              <tr>
                <td>
                  @php
                    $sevStyles = [
                      'critical' => 'background: #fee2e2; color: #991b1b; font-weight: 700;',
                      'error' => 'background: #fee2e2; color: #dc2626;',
                      'warning' => 'background: #fef3c7; color: #92400e;',
                      'info' => 'background: #e0f2fe; color: #0369a1;',
                    ];
                  @endphp
                  <div>
                    <span class="status-pill" style="{{ $sevStyles[$err->severity] ?? '' }}">
                      {{ strtoupper($err->severity) }}
                    </span>
                  </div>
                  <span style="font-size: 0.72rem; color: #64748b; text-transform: uppercase; margin-top: 0.2rem; display: inline-block;">
                    {{ $err->source }}
                  </span>
                </td>
                <td style="max-width: 380px;">
                  <strong style="color: #1e293b;">{{ $err->category }}</strong>
                  <div style="font-size: 0.8rem; color: #475569; margin-top: 0.2rem; line-height: 1.4; word-break: break-word;">
                    {{ \Illuminate\Support\Str::limit($err->message, 120) }}
                  </div>
                  @if ($err->stack_trace)
                    <details style="margin-top: 0.5rem; font-size: 0.75rem;">
                      <summary style="cursor: pointer; color: #2563eb;">View Stack Trace</summary>
                      <pre style="background: #0f172a; color: #f8fafc; padding: 0.75rem; border-radius: 4px; overflow-x: auto; margin-top: 0.35rem; font-size: 0.72rem; max-height: 200px;">{{ $err->stack_trace }}</pre>
                    </details>
                  @endif
                </td>
                <td>
                  <div style="font-size: 0.78rem; font-family: monospace; color: #334155; word-break: break-all;">
                    {{ $err->route_or_url ?: 'N/A' }}
                  </div>
                  @if ($err->http_status)
                    <span style="font-size: 0.72rem; color: #64748b;">HTTP {{ $err->http_status }}</span>
                  @endif
                </td>
                <td>
                  <span style="font-weight: 700; background: #f1f5f9; padding: 0.2rem 0.5rem; border-radius: 12px; font-size: 0.8rem;">
                    &times;{{ $err->occurrence_count }}
                  </span>
                </td>
                <td>
                  <span style="font-size: 0.8rem; color: #64748b;">
                    {{ $err->last_seen_at ? $err->last_seen_at->diffForHumans() : 'N/A' }}
                  </span>
                </td>
                <td>
                  @if ($err->status === 'resolved')
                    <span class="status-pill status-pill--active">Resolved</span>
                  @else
                    <span class="status-pill" style="background: #fee2e2; color: #dc2626;">Open</span>
                  @endif
                </td>
                <td style="text-align: right;">
                  <div style="display: inline-flex; gap: 0.35rem;">
                    @if ($err->status !== 'resolved')
                      <form method="POST" action="{{ route('admin.diagnostics.errors.resolve', $err) }}" style="display: inline;">
                        @csrf
                        @method('PUT')
                        <button type="submit" class="secondary-button" style="padding: 0.3rem 0.6rem; font-size: 0.78rem; color: #15803d; border-color: #86efac;">
                          Resolve
                        </button>
                      </form>
                    @endif
                    <form method="POST" action="{{ route('admin.diagnostics.errors.destroy', $err) }}" onsubmit="return confirm('Purge this error record?');" style="display: inline;">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="secondary-button" style="padding: 0.3rem 0.6rem; font-size: 0.78rem; color: #dc2626; border-color: #fca5a5;">
                        Purge
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <div style="margin-top: 1.5rem;">
        {{ $errorReports->links() }}
      </div>
    @endif
  </div>
</div>
@endsection
