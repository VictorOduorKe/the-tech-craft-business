@extends('layouts.admin')

@section('title', 'Operational Error Monitoring')

@section('content')
<div class="monitoring-shell">
  <div class="edit-page-header">
    <div class="edit-page-header__main">
      <x-breadcrumbs :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'System Monitoring', 'url' => route('admin.monitoring.analytics')],
        ['label' => 'Error Monitoring'],
      ]" />
      <h1 class="edit-page-header__title">Operational Error Monitoring</h1>
      <p class="edit-page-header__subtitle">
        System exceptions, client runtime issues, and application failures with automated deduplication and severity tracking.
      </p>
    </div>

    <div class="edit-page-header__actions">
      <form action="{{ route('admin.monitoring.errors.clear-resolved') }}" method="POST" onsubmit="return confirm('Clear all resolved error records from the log?');">
        @csrf
        <button type="submit" class="secondary-button" style="color: #dc2626; border-color: #fee2e2;">
          <x-icon name="trash" class="btn-icon" />
          <span>Clear Resolved</span>
        </button>
      </form>
      <a href="{{ route('admin.monitoring.health') }}" class="primary-button">
        <x-icon name="devices" class="btn-icon" />
        <span>System Health</span>
      </a>
    </div>
  </div>

  @if (session('status'))
    <div class="form-feedback form-feedback--success" style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem; padding: 0.75rem 1rem; border-radius: 8px; background: #ecfdf5; border: 1px solid #10b981; color: #065f46;">
      <x-icon name="check" class="ui-icon" />
      <span>{{ session('status') }}</span>
    </div>
  @endif

  {{-- Error KPI Summary Cards --}}
  <div class="analytics-kpi-grid">
    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Total Recorded</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(100, 116, 139, 0.1); color: #475569;">
          <x-icon name="warning" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val">{{ number_format($stats['total']) }}</p>
      <div class="analytics-kpi-card__bottom">
        <span>Cumulative captured</span>
      </div>
    </div>

    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Open / New</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(239, 68, 68, 0.1); color: #dc2626;">
          <x-icon name="warning" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val" style="color: {{ $stats['open'] > 0 ? '#dc2626' : 'var(--navy-primary)' }};">
        {{ number_format($stats['open']) }}
      </p>
      <div class="analytics-kpi-card__bottom">
        <span>Awaiting resolution</span>
      </div>
    </div>

    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Critical Severity</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(220, 38, 38, 0.1); color: #b91c1c;">
          <x-icon name="warning" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val" style="color: {{ $stats['critical'] > 0 ? '#b91c1c' : '#059669' }};">
        {{ number_format($stats['critical']) }}
      </p>
      <div class="analytics-kpi-card__bottom">
        <span>High impact errors</span>
      </div>
    </div>

    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Backend Exceptions</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(59, 130, 246, 0.1); color: #2563eb;">
          <x-icon name="settings" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val">{{ number_format($stats['backend']) }}</p>
      <div class="analytics-kpi-card__bottom">
        <span>Server-side failures</span>
      </div>
    </div>

    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Frontend Runtime</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(245, 158, 11, 0.1); color: #d97706;">
          <x-icon name="devices" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val">{{ number_format($stats['frontend']) }}</p>
      <div class="analytics-kpi-card__bottom">
        <span>Client script errors</span>
      </div>
    </div>
  </div>

  {{-- Filter Bar --}}
  <div class="content-panel" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.25rem; margin-bottom: 1.5rem; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
    <form method="GET" action="{{ route('admin.monitoring.errors') }}" style="display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: flex-end;">
      <div style="flex: 2; min-width: 200px;">
        <label for="err-cat" style="display: block; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; margin-bottom: 0.35rem;">
          Category / Exception
        </label>
        <input type="text" id="err-cat" name="category" value="{{ request('category') }}" placeholder="e.g. QueryException, 404, TypeError..." class="form-input" style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 0.75rem; font-size: 0.85rem;" />
      </div>

      <div style="flex: 1; min-width: 140px;">
        <label for="err-src" style="display: block; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; margin-bottom: 0.35rem;">
          Source
        </label>
        <select id="err-src" name="source" class="form-select" style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 0.75rem; font-size: 0.85rem;">
          <option value="">All Sources</option>
          <option value="backend" @selected(request('source') === 'backend')>Backend (PHP/Laravel)</option>
          <option value="frontend" @selected(request('source') === 'frontend')>Frontend (JavaScript)</option>
        </select>
      </div>

      <div style="flex: 1; min-width: 140px;">
        <label for="err-sev" style="display: block; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; margin-bottom: 0.35rem;">
          Severity
        </label>
        <select id="err-sev" name="severity" class="form-select" style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 0.75rem; font-size: 0.85rem;">
          <option value="">All Severities</option>
          <option value="critical" @selected(request('severity') === 'critical')>Critical</option>
          <option value="error" @selected(request('severity') === 'error')>Error</option>
          <option value="warning" @selected(request('severity') === 'warning')>Warning</option>
          <option value="info" @selected(request('severity') === 'info')>Info</option>
        </select>
      </div>

      <div style="flex: 1; min-width: 140px;">
        <label for="err-stat" style="display: block; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; margin-bottom: 0.35rem;">
          Status
        </label>
        <select id="err-stat" name="status" class="form-select" style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 0.75rem; font-size: 0.85rem;">
          <option value="">All Statuses</option>
          <option value="new" @selected(request('status') === 'new')>New / Open</option>
          <option value="investigating" @selected(request('status') === 'investigating')>Investigating</option>
          <option value="resolved" @selected(request('status') === 'resolved')>Resolved</option>
        </select>
      </div>

      <div style="display: flex; gap: 0.5rem;">
        <button type="submit" class="primary-button" style="height: 38px; padding: 0 1.25rem;">
          <x-icon name="search" class="btn-icon" />
          <span>Filter</span>
        </button>
        <a href="{{ route('admin.monitoring.errors') }}" class="secondary-button" style="height: 38px; padding: 0 1rem;">
          Reset
        </a>
      </div>
    </form>
  </div>

  {{-- Error Reports Table --}}
  <div class="content-panel" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
    <div style="overflow-x: auto;">
      <table class="data-table" style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
        <thead>
          <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left;">
            <th style="padding: 0.875rem 1rem; font-weight: 600; color: #475569;">Category & Message</th>
            <th style="padding: 0.875rem 1rem; font-weight: 600; color: #475569;">Source</th>
            <th style="padding: 0.875rem 1rem; font-weight: 600; color: #475569;">Severity</th>
            <th style="padding: 0.875rem 1rem; font-weight: 600; color: #475569;">HTTP</th>
            <th style="padding: 0.875rem 1rem; font-weight: 600; color: #475569; text-align: center;">Hits</th>
            <th style="padding: 0.875rem 1rem; font-weight: 600; color: #475569;">Last Seen</th>
            <th style="padding: 0.875rem 1rem; font-weight: 600; color: #475569;">Status</th>
            <th style="padding: 0.875rem 1rem; font-weight: 600; color: #475569; text-align: right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($errorReports as $error)
            @php
              $sevColor = match($error->severity) {
                'critical' => ['bg' => '#fee2e2', 'text' => '#b91c1c'],
                'error' => ['bg' => '#ffedd5', 'text' => '#c2410c'],
                'warning' => ['bg' => '#fef3c7', 'text' => '#b45309'],
                default => ['bg' => '#e2e8f0', 'text' => '#475569'],
              };
              $isResolved = $error->status === 'resolved';
            @endphp
            <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s ease;">
              <td style="padding: 0.875rem 1rem; max-width: 380px;">
                <div style="font-weight: 600; color: var(--navy-primary); word-break: break-all;">
                  {{ $error->category }}
                </div>
                <div style="font-size: 0.78rem; color: #64748b; margin-top: 0.2rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                  {{ Str::limit($error->message, 80) }}
                </div>
                @if ($error->route_or_url)
                  <div style="font-size: 0.72rem; color: #94a3b8; font-family: monospace; margin-top: 0.15rem;">
                    {{ Str::limit($error->route_or_url, 45) }}
                  </div>
                @endif
              </td>

              <td style="padding: 0.875rem 1rem;">
                <span class="status-badge" style="background: {{ $error->source === 'backend' ? '#e0e7ff' : '#fef3c7' }}; color: {{ $error->source === 'backend' ? '#3730a3' : '#92400e' }}; text-transform: capitalize;">
                  {{ $error->source }}
                </span>
              </td>

              <td style="padding: 0.875rem 1rem;">
                <span class="status-badge" style="background: {{ $sevColor['bg'] }}; color: {{ $sevColor['text'] }}; text-transform: uppercase; font-size: 0.7rem; font-weight: 700;">
                  {{ $error->severity }}
                </span>
              </td>

              <td style="padding: 0.875rem 1rem; font-family: monospace; font-size: 0.8rem; color: #475569;">
                {{ $error->http_status ?: '—' }}
              </td>

              <td style="padding: 0.875rem 1rem; text-align: center;">
                <span style="font-weight: 700; color: #0f172a; padding: 0.2rem 0.5rem; background: #f1f5f9; border-radius: 999px; font-size: 0.78rem;">
                  {{ number_format($error->occurrence_count) }}
                </span>
              </td>

              <td style="padding: 0.875rem 1rem; color: #64748b; font-size: 0.8rem; white-space: nowrap;">
                <div>{{ $error->last_seen_at ? $error->last_seen_at->format('M d, H:i') : '—' }}</div>
                <div style="font-size: 0.72rem; color: #94a3b8;">
                  {{ $error->last_seen_at ? $error->last_seen_at->diffForHumans() : '' }}
                </div>
              </td>

              <td style="padding: 0.875rem 1rem;">
                <span class="status-badge" style="background: {{ $isResolved ? '#d1fae5' : '#fee2e2' }}; color: {{ $isResolved ? '#065f46' : '#991b1b' }};">
                  {{ ucfirst($error->status) }}
                </span>
              </td>

              <td style="padding: 0.875rem 1rem; text-align: right; white-space: nowrap;">
                <div style="display: inline-flex; align-items: center; gap: 0.4rem;">
                  <button type="button" class="secondary-button btn-inspect-error" style="height: 30px; padding: 0 0.5rem; font-size: 0.75rem;"
                    data-uuid="{{ $error->error_uuid }}"
                    data-category="{{ $error->category }}"
                    data-message="{{ $error->message }}"
                    data-source="{{ $error->source }}"
                    data-severity="{{ $error->severity }}"
                    data-status="{{ $error->status }}"
                    data-url="{{ $error->route_or_url }}"
                    data-http="{{ $error->http_status }}"
                    data-hits="{{ $error->occurrence_count }}"
                    data-first="{{ $error->first_seen_at?->format('M d, Y H:i:s') }}"
                    data-last="{{ $error->last_seen_at?->format('M d, Y H:i:s') }}"
                    data-stack="{{ auth()->user()?->isSuperAdmin() ? $error->stack_trace : 'Stack trace access restricted to Super Administrators.' }}">
                    <x-icon name="search" class="btn-icon" />
                    <span>View</span>
                  </button>

                  @if (!$isResolved)
                    <form action="{{ route('admin.monitoring.errors.resolve', $error) }}" method="POST" style="display: inline;">
                      @csrf
                      <button type="submit" class="secondary-button" style="height: 30px; padding: 0 0.5rem; font-size: 0.75rem; color: #059669; border-color: #a7f3d0;" title="Mark as Resolved">
                        <x-icon name="check" class="btn-icon" />
                        <span>Resolve</span>
                      </button>
                    </form>
                  @endif

                  <form action="{{ route('admin.monitoring.errors.destroy', $error) }}" method="POST" style="display: inline;" onsubmit="return confirm('Purge this error record permanently?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="secondary-button" style="height: 30px; padding: 0 0.4rem; color: #dc2626; border-color: #fecaca;" title="Purge Error">
                      <x-icon name="trash" class="btn-icon" />
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" style="padding: 3rem 1rem; text-align: center; color: #64748b;">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">🎉</div>
                <div style="font-weight: 600; color: var(--navy-primary); font-size: 1rem;">No Operational Errors Recorded</div>
                <p style="font-size: 0.85rem; margin-top: 0.25rem;">
                  Your application runtime environment is clean. Unhandled exceptions or frontend errors will appear here automatically.
                </p>
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if ($errorReports->hasPages())
      <div style="padding: 1rem 1.25rem; border-top: 1px solid #e2e8f0; background: #f8fafc;">
        {{ $errorReports->links() }}
      </div>
    @endif
  </div>
</div>

{{-- Error Inspection Modal --}}
<div id="error-inspect-modal" class="monitoring-modal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); z-index: 9999; align-items: center; justify-content: center; padding: 1.5rem;">
  <div class="monitoring-modal__dialog" style="background: #ffffff; border-radius: 12px; max-width: 760px; width: 100%; max-height: 85vh; display: flex; flex-direction: column; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);">
    <div style="padding: 1.25rem 1.5rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
      <div>
        <h3 id="modal-err-title" style="margin: 0; font-size: 1.1rem; font-weight: 700; color: var(--navy-primary);">
          Error Report
        </h3>
        <p id="modal-err-uuid" style="margin: 0.2rem 0 0 0; font-size: 0.75rem; color: #64748b; font-family: monospace;"></p>
      </div>
      <button type="button" id="modal-err-close" style="background: none; border: none; font-size: 1.5rem; color: #94a3b8; cursor: pointer; padding: 0.25rem 0.5rem; line-height: 1;">&times;</button>
    </div>

    <div style="padding: 1.5rem; overflow-y: auto; flex: 1;">
      <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 1.25rem; background: #f8fafc; border-radius: 8px; padding: 1rem; border: 1px solid #f1f5f9;">
        <div>
          <span style="display: block; font-size: 0.72rem; color: #64748b; text-transform: uppercase; font-weight: 600;">Source / Severity</span>
          <span id="modal-err-meta" style="font-weight: 600; font-size: 0.85rem; color: #0f172a;"></span>
        </div>
        <div>
          <span style="display: block; font-size: 0.72rem; color: #64748b; text-transform: uppercase; font-weight: 600;">Occurrences / HTTP</span>
          <span id="modal-err-stats" style="font-weight: 600; font-size: 0.85rem; color: #0f172a;"></span>
        </div>
        <div>
          <span style="display: block; font-size: 0.72rem; color: #64748b; text-transform: uppercase; font-weight: 600;">Last Seen</span>
          <span id="modal-err-last" style="font-weight: 600; font-size: 0.85rem; color: #0f172a;"></span>
        </div>
      </div>

      <div style="margin-bottom: 1.25rem;">
        <label style="display: block; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; color: #64748b; margin-bottom: 0.35rem;">
          Route / Request URI
        </label>
        <div id="modal-err-url" style="background: #f1f5f9; padding: 0.5rem 0.75rem; border-radius: 6px; font-family: monospace; font-size: 0.8rem; color: #334155; word-break: break-all;"></div>
      </div>

      <div style="margin-bottom: 1.25rem;">
        <label style="display: block; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; color: #64748b; margin-bottom: 0.35rem;">
          Exception Message
        </label>
        <div id="modal-err-message" style="background: #fef2f2; border: 1px solid #fee2e2; padding: 0.75rem; border-radius: 6px; font-size: 0.85rem; color: #991b1b; white-space: pre-wrap; word-break: break-all;"></div>
      </div>

      <div>
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
          <label style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; color: #64748b;">
            Stack Trace
          </label>
          @if (!auth()->user()?->isSuperAdmin())
            <span style="font-size: 0.7rem; color: #dc2626; font-weight: 600;">Super Admin Access Only</span>
          @endif
        </div>
        <pre id="modal-err-stack" style="background: #0f172a; color: #e2e8f0; padding: 1rem; border-radius: 8px; font-size: 0.75rem; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; overflow-x: auto; max-height: 250px; line-height: 1.5; white-space: pre-wrap; word-break: break-all; margin: 0;"></pre>
      </div>
    </div>

    <div style="padding: 1rem 1.5rem; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end;">
      <button type="button" class="secondary-button" id="modal-err-done">Close</button>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const modal = document.getElementById('error-inspect-modal');
  const closeBtn = document.getElementById('modal-err-close');
  const doneBtn = document.getElementById('modal-err-done');

  function closeModal() {
    modal.style.display = 'none';
  }

  closeBtn?.addEventListener('click', closeModal);
  doneBtn?.addEventListener('click', closeModal);
  modal?.addEventListener('click', function (e) {
    if (e.target === modal) closeModal();
  });

  document.querySelectorAll('.btn-inspect-error').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const d = this.dataset;
      document.getElementById('modal-err-title').textContent = d.category || 'Error Details';
      document.getElementById('modal-err-uuid').textContent = 'UUID: ' + (d.uuid || 'N/A');
      document.getElementById('modal-err-meta').textContent = (d.source || '').toUpperCase() + ' · ' + (d.severity || '').toUpperCase() + ' (' + (d.status || '') + ')';
      document.getElementById('modal-err-stats').textContent = (d.hits || '1') + ' hits · HTTP ' + (d.http || '—');
      document.getElementById('modal-err-last').textContent = d.last || 'N/A';
      document.getElementById('modal-err-url').textContent = d.url || 'None captured';
      document.getElementById('modal-err-message').textContent = d.message || 'No message';
      document.getElementById('modal-err-stack').textContent = d.stack || 'No stack trace captured.';

      modal.style.display = 'flex';
    });
  });
});
</script>
@endsection
