@extends('layouts.admin')

@section('title', 'System Analytics & Operational Dashboard')

@section('content')
<div class="monitoring-shell">
  {{-- Header with Health Status Badge --}}
  <div class="edit-page-header">
    <div class="edit-page-header__main">
      <x-breadcrumbs :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'System Monitoring'],
        ['label' => 'Analytics Dashboard'],
      ]" />
      <h1 class="edit-page-header__title">System Analytics & Monitoring Dashboard</h1>
      <p class="edit-page-header__subtitle">
        Real-time visibility into user telemetry, administrative actions, business activities, and operational health.
      </p>
    </div>

    <div class="edit-page-header__actions">
      <a href="{{ route('admin.monitoring.health') }}" class="secondary-button" style="display: inline-flex; align-items: center; gap: 0.5rem;">
        <span class="health-dot health-dot--{{ $dashboard['health_preview']['overall_status'] }}"></span>
        <span style="font-weight: 700; text-transform: uppercase; font-size: 0.78rem;">System {{ ucfirst($dashboard['health_preview']['overall_status']) }}</span>
      </a>
      <a href="{{ route('admin.monitoring.user-activities') }}" class="primary-button">
        <x-icon name="person" class="btn-icon" />
        <span>View Activity Log</span>
      </a>
    </div>
  </div>

  {{-- Filters Bar --}}
  <div class="monitoring-filter-bar">
    <form method="GET" action="{{ route('admin.monitoring.analytics') }}" class="monitoring-filter-form" id="analytics-filter-form">
      <div class="monitoring-filter-group">
        <label for="filter-period" class="monitoring-filter-label">Period:</label>
        <select name="period" id="filter-period" class="monitoring-filter-select" onchange="toggleCustomDates(this.value)">
          <option value="today" {{ ($filters['period'] ?? '') === 'today' ? 'selected' : '' }}>Today</option>
          <option value="yesterday" {{ ($filters['period'] ?? '') === 'yesterday' ? 'selected' : '' }}>Yesterday</option>
          <option value="7_days" {{ ($filters['period'] ?? '7_days') === '7_days' ? 'selected' : '' }}>Last 7 Days</option>
          <option value="30_days" {{ ($filters['period'] ?? '') === '30_days' ? 'selected' : '' }}>Last 30 Days</option>
          <option value="90_days" {{ ($filters['period'] ?? '') === '90_days' ? 'selected' : '' }}>Last 90 Days</option>
          <option value="this_month" {{ ($filters['period'] ?? '') === 'this_month' ? 'selected' : '' }}>This Month</option>
          <option value="last_month" {{ ($filters['period'] ?? '') === 'last_month' ? 'selected' : '' }}>Previous Month</option>
          <option value="this_year" {{ ($filters['period'] ?? '') === 'this_year' ? 'selected' : '' }}>This Year</option>
          <option value="custom" {{ ($filters['period'] ?? '') === 'custom' ? 'selected' : '' }}>Custom Date Range</option>
        </select>
      </div>

      <div class="monitoring-filter-group" id="custom-dates-group" style="display: {{ ($filters['period'] ?? '') === 'custom' ? 'flex' : 'none' }}; gap: 0.35rem;">
        <input type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}" class="monitoring-filter-input" placeholder="Start Date" />
        <span style="color: #94a3b8;">to</span>
        <input type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}" class="monitoring-filter-input" placeholder="End Date" />
      </div>

      <div class="monitoring-filter-group">
        <label for="filter-module" class="monitoring-filter-label">Module:</label>
        <select name="module" id="filter-module" class="monitoring-filter-select">
          <option value="">All Modules</option>
          @foreach ($modules as $m)
            <option value="{{ $m }}" {{ ($filters['module'] ?? '') === $m ? 'selected' : '' }}>{{ ucfirst($m) }}</option>
          @endforeach
        </select>
      </div>

      <div class="monitoring-filter-group">
        <label for="filter-user" class="monitoring-filter-label">Operator:</label>
        <select name="user_id" id="filter-user" class="monitoring-filter-select">
          <option value="">All Users</option>
          @foreach ($users as $u)
            <option value="{{ $u->id }}" {{ ($filters['user_id'] ?? '') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
          @endforeach
        </select>
      </div>

      <div class="monitoring-filter-group">
        <label for="filter-status" class="monitoring-filter-label">Status:</label>
        <select name="status" id="filter-status" class="monitoring-filter-select">
          <option value="">All Outcomes</option>
          <option value="success" {{ ($filters['status'] ?? '') === 'success' ? 'selected' : '' }}>Success</option>
          <option value="failed" {{ ($filters['status'] ?? '') === 'failed' ? 'selected' : '' }}>Failed</option>
        </select>
      </div>

      <div style="display: flex; gap: 0.5rem; margin-left: auto;">
        <button type="submit" class="primary-button" style="padding: 0.45rem 1rem; font-size: 0.85rem;">
          <x-icon name="check" class="btn-icon" style="width: 14px; height: 14px;" />
          <span>Apply Filters</span>
        </button>
        <a href="{{ route('admin.monitoring.analytics') }}" class="secondary-button" style="padding: 0.45rem 0.85rem; font-size: 0.85rem;">
          Reset
        </a>
      </div>
    </form>
  </div>

  {{-- Summary KPI Cards (Section 4A) --}}
  <div class="analytics-kpi-grid">
    {{-- Card 1: Total Users --}}
    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Total Users</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(20, 26, 112, 0.08); color: var(--navy-primary);">
          <x-icon name="groups" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val">{{ number_format($dashboard['summary_cards']['total_users']['current']) }}</p>
      <div class="analytics-kpi-card__bottom">
        <span>Registered accounts</span>
      </div>
    </div>

    {{-- Card 2: Active Users in Period --}}
    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Active Users</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(59, 130, 246, 0.1); color: #2563eb;">
          <x-icon name="person" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val">{{ number_format($dashboard['summary_cards']['active_users']['current']) }}</p>
      <div class="analytics-kpi-card__bottom">
        <span class="kpi-badge kpi-badge--{{ $dashboard['summary_cards']['active_users']['change']['direction'] }}">
          {{ $dashboard['summary_cards']['active_users']['change']['formatted'] }}
        </span>
        <span>vs previous {{ $dashboard['range']['label'] }}</span>
      </div>
    </div>

    {{-- Card 3: Total Recorded Activities --}}
    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Recorded Activities</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(233, 121, 38, 0.1); color: var(--orange);">
          <x-icon name="dashboard" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val">{{ number_format($dashboard['summary_cards']['total_activities']['current']) }}</p>
      <div class="analytics-kpi-card__bottom">
        <span class="kpi-badge kpi-badge--{{ $dashboard['summary_cards']['total_activities']['change']['direction'] }}">
          {{ $dashboard['summary_cards']['total_activities']['change']['formatted'] }}
        </span>
        <span>vs {{ number_format($dashboard['summary_cards']['total_activities']['previous']) }} prev</span>
      </div>
    </div>

    {{-- Card 4: Successful Operations --}}
    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Successful Ops</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(16, 185, 129, 0.1); color: #059669;">
          <x-icon name="check" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val" style="color: #059669;">{{ number_format($dashboard['summary_cards']['successful_operations']['current']) }}</p>
      <div class="analytics-kpi-card__bottom">
        <span class="kpi-badge kpi-badge--{{ $dashboard['summary_cards']['successful_operations']['change']['direction'] }}">
          {{ $dashboard['summary_cards']['successful_operations']['change']['formatted'] }}
        </span>
        <span>operations completed</span>
      </div>
    </div>

    {{-- Card 5: Failed Operations --}}
    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Failed Operations</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(239, 68, 68, 0.1); color: #dc2626;">
          <x-icon name="warning" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val" style="color: {{ $dashboard['summary_cards']['failed_operations']['current'] > 0 ? '#dc2626' : 'var(--navy-primary)' }};">
        {{ number_format($dashboard['summary_cards']['failed_operations']['current']) }}
      </p>
      <div class="analytics-kpi-card__bottom">
        <span class="kpi-badge kpi-badge--{{ $dashboard['summary_cards']['failed_operations']['change']['direction'] === 'up' ? 'down' : 'up' }}">
          {{ $dashboard['summary_cards']['failed_operations']['change']['formatted'] }}
        </span>
        <span>failures logged</span>
      </div>
    </div>

    {{-- Card 6: Managed Content Assets --}}
    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Content Assets</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(139, 92, 246, 0.1); color: #7c3aed;">
          <x-icon name="article" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val">{{ number_format($dashboard['summary_cards']['total_content']['current']) }}</p>
      <div class="analytics-kpi-card__bottom">
        <span>Articles, projects & services</span>
      </div>
    </div>

    {{-- Card 7: New Submissions --}}
    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">New Submissions</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(245, 158, 11, 0.1); color: #d97706;">
          <x-icon name="mail" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val">{{ number_format($dashboard['summary_cards']['new_submissions']['current']) }}</p>
      <div class="analytics-kpi-card__bottom">
        <span class="kpi-badge kpi-badge--{{ $dashboard['summary_cards']['new_submissions']['change']['direction'] }}">
          {{ $dashboard['summary_cards']['new_submissions']['change']['formatted'] }}
        </span>
        <span>Inquiries & applications</span>
      </div>
    </div>

    {{-- Card 8: Authentication Events --}}
    <div class="analytics-kpi-card">
      <div class="analytics-kpi-card__top">
        <span class="analytics-kpi-card__title">Auth Events</span>
        <div class="analytics-kpi-card__icon-wrap" style="background: rgba(6, 182, 212, 0.1); color: #0891b2;">
          <x-icon name="security" class="ui-icon" />
        </div>
      </div>
      <p class="analytics-kpi-card__val">{{ number_format($dashboard['summary_cards']['auth_events']['current']) }}</p>
      <div class="analytics-kpi-card__bottom">
        <span class="kpi-badge kpi-badge--{{ $dashboard['summary_cards']['auth_events']['change']['direction'] }}">
          {{ $dashboard['summary_cards']['auth_events']['change']['formatted'] }}
        </span>
        <span>Logins, logouts & attempts</span>
      </div>
    </div>
  </div>

  {{-- Section 4B: Activity Trends Line Charts --}}
  <div class="analytics-charts-grid">
    {{-- Chart 1: Total Activities Over Time --}}
    <div class="analytics-chart-panel">
      <div class="analytics-chart-panel__header">
        <div>
          <h3 class="analytics-chart-panel__title">Total Activities Over Time</h3>
          <p class="analytics-chart-panel__subtitle">Frequency of recorded administrative and user actions ({{ $dashboard['range']['label'] }})</p>
        </div>
      </div>
      <div class="analytics-chart-container">
        <canvas id="chart-total-activities"></canvas>
      </div>
    </div>

    {{-- Chart 2: Success vs Failed Operations --}}
    <div class="analytics-chart-panel">
      <div class="analytics-chart-panel__header">
        <div>
          <h3 class="analytics-chart-panel__title">Operations: Success vs Failed</h3>
          <p class="analytics-chart-panel__subtitle">Health tracking of operational execution outcomes</p>
        </div>
      </div>
      <div class="analytics-chart-container">
        <canvas id="chart-operations-trend"></canvas>
      </div>
    </div>

    {{-- Chart 3: Login Activity Trends --}}
    <div class="analytics-chart-panel">
      <div class="analytics-chart-panel__header">
        <div>
          <h3 class="analytics-chart-panel__title">Authentication Activity Over Time</h3>
          <p class="analytics-chart-panel__subtitle">Successful logins vs blocked/failed authentication attempts</p>
        </div>
      </div>
      <div class="analytics-chart-container">
        <canvas id="chart-login-trend"></canvas>
      </div>
    </div>

    {{-- Chart 4: New User Registrations --}}
    <div class="analytics-chart-panel">
      <div class="analytics-chart-panel__header">
        <div>
          <h3 class="analytics-chart-panel__title">User Growth & Registrations</h3>
          <p class="analytics-chart-panel__subtitle">Chronological onboardings and specialist roster sign-ups</p>
        </div>
      </div>
      <div class="analytics-chart-container">
        <canvas id="chart-user-registrations"></canvas>
      </div>
    </div>

    {{-- Chart 5: Content Creation & Update Trends --}}
    <div class="analytics-chart-panel">
      <div class="analytics-chart-panel__header">
        <div>
          <h3 class="analytics-chart-panel__title">Content Creation & Publishing Velocity</h3>
          <p class="analytics-chart-panel__subtitle">Active modifications across Projects, Services, and Articles</p>
        </div>
      </div>
      <div class="analytics-chart-container">
        <canvas id="chart-content-trends"></canvas>
      </div>
    </div>

    {{-- Chart 6: Inquiries & Submissions Over Time --}}
    <div class="analytics-chart-panel">
      <div class="analytics-chart-panel__header">
        <div>
          <h3 class="analytics-chart-panel__title">Submissions & Leads Flow</h3>
          <p class="analytics-chart-panel__subtitle">Client contact inquiries and network collaboration applications</p>
        </div>
      </div>
      <div class="analytics-chart-container">
        <canvas id="chart-submissions-trend"></canvas>
      </div>
    </div>
  </div>

  {{-- Section 4C: Operations Bar Charts --}}
  <div class="analytics-charts-grid">
    {{-- Bar Chart 1: Operations by Module --}}
    <div class="analytics-chart-panel">
      <div class="analytics-chart-panel__header">
        <div>
          <h3 class="analytics-chart-panel__title">Operations by Administrative Module</h3>
          <p class="analytics-chart-panel__subtitle">Distribution of actions across application subsystems</p>
        </div>
      </div>
      <div class="analytics-chart-container">
        <canvas id="chart-ops-by-module"></canvas>
      </div>
    </div>

    {{-- Bar Chart 2: Most Active Administrators --}}
    <div class="analytics-chart-panel">
      <div class="analytics-chart-panel__header">
        <div>
          <h3 class="analytics-chart-panel__title">Most Active Administrators</h3>
          <p class="analytics-chart-panel__subtitle">Top operators ranked by recorded management actions</p>
        </div>
      </div>
      <div class="analytics-chart-container">
        <canvas id="chart-top-admins"></canvas>
      </div>
    </div>

    {{-- Bar Chart 3: Project Actions Breakdown --}}
    <div class="analytics-chart-panel">
      <div class="analytics-chart-panel__header">
        <div>
          <h3 class="analytics-chart-panel__title">Project Management Operations</h3>
          <p class="analytics-chart-panel__subtitle">Breakdown of project creation, updates, and asset management</p>
        </div>
      </div>
      <div class="analytics-chart-container">
        <canvas id="chart-project-ops"></canvas>
      </div>
    </div>

    {{-- Bar Chart 4: Submissions by Type --}}
    <div class="analytics-chart-panel">
      <div class="analytics-chart-panel__header">
        <div>
          <h3 class="analytics-chart-panel__title">Submissions Volume by Category</h3>
          <p class="analytics-chart-panel__subtitle">Inquiries, Technical Collaborators, and Business Partners</p>
        </div>
      </div>
      <div class="analytics-chart-container">
        <canvas id="chart-submissions-breakdown"></canvas>
      </div>
    </div>
  </div>

  {{-- Section 4D: Distribution Doughnut / Pie Charts --}}
  <div class="analytics-charts-grid--3col">
    {{-- Pie 1: Create, Update, Delete --}}
    <div class="analytics-chart-panel">
      <div class="analytics-chart-panel__header">
        <div>
          <h3 class="analytics-chart-panel__title">Action Types (CUD)</h3>
          <p class="analytics-chart-panel__subtitle">Ratio of creates, updates, and deletes</p>
        </div>
      </div>
      <div class="analytics-chart-container analytics-chart-container--donut">
        <canvas id="chart-pie-crud"></canvas>
      </div>
    </div>

    {{-- Pie 2: Authentication Events Distribution --}}
    <div class="analytics-chart-panel">
      <div class="analytics-chart-panel__header">
        <div>
          <h3 class="analytics-chart-panel__title">Authentication Events</h3>
          <p class="analytics-chart-panel__subtitle">Breakdown of logins, logouts, and failures</p>
        </div>
      </div>
      <div class="analytics-chart-container analytics-chart-container--donut">
        <canvas id="chart-pie-auth"></canvas>
      </div>
    </div>

    {{-- Pie 3: Operations Success Ratio --}}
    <div class="analytics-chart-panel">
      <div class="analytics-chart-panel__header">
        <div>
          <h3 class="analytics-chart-panel__title">Success vs Failure Share</h3>
          <p class="analytics-chart-panel__subtitle">Proportion of completed vs failed actions</p>
        </div>
      </div>
      <div class="analytics-chart-container analytics-chart-container--donut">
        <canvas id="chart-pie-outcomes"></canvas>
      </div>
    </div>
  </div>

  {{-- Recent Activities Table Preview --}}
  <div class="content-panel" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.5rem; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.25rem;">
      <div>
        <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--navy-primary); margin: 0;">Recent Activity Log</h3>
        <p style="font-size: 0.85rem; color: #64748b; margin: 0.2rem 0 0 0;">Latest recorded operations and business activities.</p>
      </div>
      <a href="{{ route('admin.monitoring.user-activities') }}" class="secondary-button" style="font-size: 0.85rem; padding: 0.35rem 0.75rem;">
        <span>View Full Activity Stream &rarr;</span>
      </a>
    </div>

    <div style="overflow-x: auto;">
      <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.88rem;">
        <thead>
          <tr style="border-bottom: 2px solid #f1f5f9; color: #64748b; font-size: 0.75rem; text-transform: uppercase;">
            <th style="padding: 0.65rem 0.85rem;">Timestamp</th>
            <th style="padding: 0.65rem 0.85rem;">Operator</th>
            <th style="padding: 0.65rem 0.85rem;">Event Type</th>
            <th style="padding: 0.65rem 0.85rem;">Module</th>
            <th style="padding: 0.65rem 0.85rem;">Description</th>
            <th style="padding: 0.65rem 0.85rem;">Status</th>
            <th style="padding: 0.65rem 0.85rem; text-align: right;">Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($dashboard['recent_activities'] as $act)
            <tr style="border-bottom: 1px solid #f8fafc; transition: background 0.15s ease;">
              <td style="padding: 0.75rem 0.85rem; white-space: nowrap; color: #64748b; font-size: 0.82rem;">
                {{ \Carbon\Carbon::parse($act['created_at'])->format('M d, H:i') }}
              </td>
              <td style="padding: 0.75rem 0.85rem; white-space: nowrap; font-weight: 600; color: #1e293b;">
                {{ $act['user']['name'] ?? 'System' }}
              </td>
              <td style="padding: 0.75rem 0.85rem;">
                <span class="badge--event badge--event-{{ strtolower($act['event_type'] ?? 'update') }}">
                  {{ $act['event_type'] ?? 'UPDATE' }}
                </span>
              </td>
              <td style="padding: 0.75rem 0.85rem;">
                <span class="badge--module">{{ $act['module'] ?? 'system' }}</span>
              </td>
              <td style="padding: 0.75rem 0.85rem; max-width: 320px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: #334155;">
                {{ $act['description'] ?? $act['action'] }}
              </td>
              <td style="padding: 0.75rem 0.85rem;">
                @if (($act['status'] ?? 'success') === 'success')
                  <span class="badge--status-success">&check; Success</span>
                @else
                  <span class="badge--status-failed">&times; Failed</span>
                @endif
              </td>
              <td style="padding: 0.75rem 0.85rem; text-align: right;">
                <button type="button" class="view-activity-btn secondary-button secondary-button--small" data-activity-id="{{ $act['id'] }}" style="padding: 0.2rem 0.5rem; font-size: 0.78rem;">
                  Inspect
                </button>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" style="text-align: center; padding: 2rem; color: #94a3b8;">
                No activities recorded yet.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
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
  <script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
  <script src="{{ asset('admin-analytics.js') }}?v={{ file_exists(public_path('admin-analytics.js')) ? filemtime(public_path('admin-analytics.js')) : '1.0' }}"></script>
  <script>
    function toggleCustomDates(val) {
      var grp = document.getElementById('custom-dates-group');
      if (grp) {
        grp.style.display = (val === 'custom') ? 'flex' : 'none';
      }
    }

    document.addEventListener('DOMContentLoaded', function () {
      var lines = @json($dashboard['line_charts']);
      var bars = @json($dashboard['bar_charts']);
      var pies = @json($dashboard['pie_charts']);

      // 1. Line: Total Activities
      TheTechCraftAnalytics.renderLineChart('chart-total-activities', lines.labels, [
        {
          label: 'Total Activities',
          data: lines.total_activities,
          borderColor: '#141a70',
          backgroundColor: 'rgba(20, 26, 112, 0.08)',
        }
      ]);

      // 2. Line: Operations Success vs Failed
      TheTechCraftAnalytics.renderLineChart('chart-operations-trend', lines.labels, [
        {
          label: 'Successful',
          data: lines.operations_trend.successful,
          borderColor: '#10b981',
          backgroundColor: 'rgba(16, 185, 129, 0.08)',
        },
        {
          label: 'Failed',
          data: lines.operations_trend.failed,
          borderColor: '#ef4444',
          backgroundColor: 'rgba(239, 68, 68, 0.08)',
        }
      ]);

      // 3. Line: Login Activity
      TheTechCraftAnalytics.renderLineChart('chart-login-trend', lines.labels, [
        {
          label: 'Successful Logins',
          data: lines.login_trend.logins,
          borderColor: '#3b82f6',
          backgroundColor: 'rgba(59, 130, 246, 0.08)',
        },
        {
          label: 'Failed Logins',
          data: lines.login_trend.failed_logins,
          borderColor: '#e97926',
          backgroundColor: 'rgba(233, 121, 38, 0.08)',
        }
      ]);

      // 4. Line: User Registrations
      TheTechCraftAnalytics.renderLineChart('chart-user-registrations', lines.labels, [
        {
          label: 'New Users',
          data: lines.user_registrations,
          borderColor: '#8b5cf6',
          backgroundColor: 'rgba(139, 92, 246, 0.08)',
        }
      ]);

      // 5. Line: Content Operations
      TheTechCraftAnalytics.renderLineChart('chart-content-trends', lines.labels, [
        {
          label: 'Content Modifications',
          data: lines.content_operations,
          borderColor: '#e97926',
          backgroundColor: 'rgba(233, 121, 38, 0.08)',
        }
      ]);

      // 6. Line: Submissions Over Time
      TheTechCraftAnalytics.renderLineChart('chart-submissions-trend', lines.labels, [
        {
          label: 'New Submissions',
          data: lines.submissions,
          borderColor: '#06b6d4',
          backgroundColor: 'rgba(6, 182, 212, 0.08)',
        }
      ]);

      // 7. Bar: Operations by Module
      TheTechCraftAnalytics.renderBarChart('chart-ops-by-module', bars.modules.labels, [
        {
          label: 'Operations Count',
          data: bars.modules.data,
          backgroundColor: '#141a70',
        }
      ]);

      // 8. Bar: Top Administrators
      TheTechCraftAnalytics.renderBarChart('chart-top-admins', bars.top_admins.labels, [
        {
          label: 'Actions Logged',
          data: bars.top_admins.data,
          backgroundColor: '#e97926',
        }
      ]);

      // 9. Bar: Project Operations
      TheTechCraftAnalytics.renderBarChart('chart-project-ops', bars.project_operations.labels, [
        {
          label: 'Project Actions',
          data: bars.project_operations.data,
          backgroundColor: '#3b82f6',
        }
      ]);

      // 10. Bar: Submissions Breakdown
      TheTechCraftAnalytics.renderBarChart('chart-submissions-breakdown', bars.submissions_breakdown.labels, [
        {
          label: 'Total Submissions',
          data: bars.submissions_breakdown.data,
          backgroundColor: '#10b981',
        }
      ]);

      // 11. Pie: CRUD
      TheTechCraftAnalytics.renderPieChart('chart-pie-crud', pies.crud.labels, pies.crud.data, pies.crud.colors);

      // 12. Pie: Auth Distribution
      TheTechCraftAnalytics.renderPieChart('chart-pie-auth', pies.auth.labels, pies.auth.data, pies.auth.colors);

      // 13. Pie: Outcomes Share
      TheTechCraftAnalytics.renderPieChart('chart-pie-outcomes', pies.outcomes.labels, pies.outcomes.data, pies.outcomes.colors);

      // Initialize modal inspector
      TheTechCraftAnalytics.initActivityDetailModal();
    });
  </script>
@endpush
