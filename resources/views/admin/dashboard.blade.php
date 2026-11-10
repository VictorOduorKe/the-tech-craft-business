@extends('layouts.admin')

@section('title', 'Operations Dashboard')

@section('content')
<div class="dashboard-header-block">
  <div>
    <h1 class="page-heading">Operations Overview</h1>
    <p class="page-subheading">Platform analytics, active inquiries, collaborators, and live project workflows.</p>
  </div>
</div>

<div class="metrics-grid">
  <div class="metric-card">
    <div class="metric-card__header">
      <span class="metric-card__label">New Inquiries</span>
      <x-icon name="mail" class="metric-card__icon" />
    </div>
    <div class="metric-card__value">{{ $stats['new_inquiries'] ?? 0 }}</div>
    <span class="metric-card__subtext">Awaiting initial review</span>
  </div>

  <div class="metric-card">
    <div class="metric-card__header">
      <span class="metric-card__label">Active Projects</span>
      <x-icon name="work" class="metric-card__icon" />
    </div>
    <div class="metric-card__value">{{ $stats['active_projects'] ?? 0 }}</div>
    <span class="metric-card__subtext">Currently in delivery</span>
  </div>

  <div class="metric-card">
    <div class="metric-card__header">
      <span class="metric-card__label">Approved Collaborators</span>
      <x-icon name="groups" class="metric-card__icon" />
    </div>
    <div class="metric-card__value">{{ $stats['collaborators'] ?? 0 }}</div>
    <span class="metric-card__subtext">Technical network roster</span>
  </div>

  <div class="metric-card">
    <div class="metric-card__header">
      <span class="metric-card__label">Business Partners</span>
      <x-icon name="handshake" class="metric-card__icon" />
    </div>
    <div class="metric-card__value">{{ $stats['partners'] ?? 0 }}</div>
    <span class="metric-card__subtext">Verified organizations</span>
  </div>
</div>

<div class="dashboard-split-grid">
  <div class="content-panel">
    <div class="panel-header">
      <h2 class="panel-title">Recent Inquiries</h2>
      <a href="{{ route('admin.inquiries.index') }}" class="panel-action-link">View All</a>
    </div>
    <div class="panel-body">
      @if (empty($recentInquiries) || count($recentInquiries) === 0)
        <p class="empty-state">No inquiries received yet.</p>
      @else
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Reference</th>
                <th>Name / Org</th>
                <th>Status</th>
                <th>Received</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($recentInquiries as $inquiry)
                <tr>
                  <td><strong>{{ $inquiry->reference }}</strong></td>
                  <td>
                    <div>{{ $inquiry->name }}</div>
                    @if ($inquiry->organization)
                      <small class="text-muted">{{ $inquiry->organization }}</small>
                    @endif
                  </td>
                  <td><span class="status-pill status-pill--{{ $inquiry->status }}">{{ ucfirst(str_replace('_', ' ', $inquiry->status)) }}</span></td>
                  <td>{{ \Illuminate\Support\Carbon::parse($inquiry->created_at)->format('M d, Y') }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>
  </div>

  <div class="content-panel">
    <div class="panel-header">
      <h2 class="panel-title">System Audit Log</h2>
    </div>
    <div class="panel-body">
      @if (empty($recentLogs) || count($recentLogs) === 0)
        <p class="empty-state">No recorded activities.</p>
      @else
        <ul class="activity-timeline">
          @foreach ($recentLogs as $log)
            <li class="activity-item">
              <span class="activity-dot"></span>
              <div class="activity-body">
                <span class="activity-action">{{ $log->action }}</span>
                <span class="activity-meta">by {{ $log->user?->name ?? 'Guest/System' }} &bull; {{ \Illuminate\Support\Carbon::parse($log->created_at)->diffForHumans() }}</span>
              </div>
            </li>
          @endforeach
        </ul>
      @endif
    </div>
  </div>
</div>
@endsection
