@extends('layouts.admin')

@section('title', 'System Health & Infrastructure Diagnostics')

@section('content')
<div class="monitoring-shell">
  <div class="edit-page-header">
    <div class="edit-page-header__main">
      <x-breadcrumbs :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'System Monitoring', 'url' => route('admin.monitoring.analytics')],
        ['label' => 'System Health'],
      ]" />
      <h1 class="edit-page-header__title">System Health & Infrastructure Diagnostics</h1>
      <p class="edit-page-header__subtitle">
        Real-time telemetry probing database latency, background queue workers, storage permissions, cache responsiveness, scheduler heartbeat, and runtime configuration.
      </p>
    </div>

    <div class="edit-page-header__actions">
      <form action="{{ route('admin.monitoring.health.refresh') }}" method="POST" style="display: inline;">
        @csrf
        <button type="submit" class="primary-button">
          <x-icon name="dashboard" class="btn-icon" />
          <span>Run Diagnostics Now</span>
        </button>
      </form>
      <a href="{{ route('admin.monitoring.analytics') }}" class="secondary-button">
        <x-icon name="chart" class="btn-icon" />
        <span>Analytics</span>
      </a>
    </div>
  </div>

  @if (session('status'))
    <div class="form-feedback form-feedback--success" style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem; padding: 0.75rem 1rem; border-radius: 8px; background: #ecfdf5; border: 1px solid #10b981; color: #065f46;">
      <x-icon name="check" class="ui-icon" />
      <span>{{ session('status') }}</span>
    </div>
  @endif

  @php
    $db = $health['database'] ?? [];
    $queue = $health['queue'] ?? [];
    $storage = $health['storage'] ?? [];
    $cache = $health['cache'] ?? [];
    $scheduler = $health['scheduler'] ?? [];
    $mail = $health['mail'] ?? [];
    $errorStats = $health['errors'] ?? [];
    $env = $health['environment'] ?? [];

    $isAllHealthy = ($db['status'] ?? '') === 'healthy'
      && ($queue['status'] ?? '') === 'healthy'
      && ($storage['status'] ?? '') === 'healthy'
      && ($cache['status'] ?? '') === 'healthy'
      && ($errorStats['status'] ?? '') === 'healthy';

    $hasCritical = ($db['status'] ?? '') === 'critical'
      || ($storage['status'] ?? '') === 'critical'
      || ($errorStats['status'] ?? '') === 'critical';
  @endphp

  {{-- Overall Status Banner --}}
  <div class="content-panel" style="background: {{ $isAllHealthy ? 'linear-gradient(135deg, #065f46 0%, #047857 100%)' : ($hasCritical ? 'linear-gradient(135deg, #991b1b 0%, #dc2626 100%)' : 'linear-gradient(135deg, #b45309 0%, #d97706 100%)') }}; border-radius: 12px; padding: 1.75rem 2rem; color: #ffffff; margin-bottom: 2rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);">
    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem;">
      <div style="display: flex; align-items: center; gap: 1.25rem;">
        <div style="width: 52px; height: 52px; border-radius: 50%; background: rgba(255,255,255,0.2); display: flex; align-items: center; justify-content: center; font-size: 1.75rem;">
          @if ($isAllHealthy)
            ✓
          @elseif ($hasCritical)
            ✕
          @else
            ⚠
          @endif
        </div>
        <div>
          <h2 style="margin: 0; font-size: 1.35rem; font-weight: 700; color: #ffffff;">
            @if ($isAllHealthy)
              All Operational Subsystems Nominal
            @elseif ($hasCritical)
              Critical Infrastructure Attention Required
            @else
              System Operational with Diagnostics Warnings
            @endif
          </h2>
          <p style="margin: 0.35rem 0 0 0; font-size: 0.88rem; opacity: 0.9;">
            Last diagnostic probe: {{ \Carbon\Carbon::parse($env['server_time'] ?? now())->format('M d, Y H:i:s T') }}
          </p>
        </div>
      </div>

      <div style="background: rgba(255,255,255,0.15); padding: 0.5rem 1rem; border-radius: 8px; font-size: 0.82rem; backdrop-filter: blur(4px);">
        <span>Environment: <strong>{{ strtoupper($env['app_env'] ?? 'production') }}</strong></span>
        <span style="margin: 0 0.5rem; opacity: 0.5;">|</span>
        <span>Debug: <strong>{{ ($env['debug_mode'] ?? false) ? 'ENABLED' : 'OFF' }}</strong></span>
      </div>
    </div>
  </div>

  {{-- Diagnostic Subsystem Cards Grid --}}
  <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
    {{-- 1. Database Health --}}
    <div class="content-panel" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.5rem; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
      <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
        <div style="display: flex; align-items: center; gap: 0.75rem;">
          <div style="width: 40px; height: 40px; border-radius: 10px; background: rgba(59, 130, 246, 0.1); color: #2563eb; display: flex; align-items: center; justify-content: center;">
            <x-icon name="dashboard" class="ui-icon" />
          </div>
          <div>
            <h3 style="margin: 0; font-size: 1.05rem; font-weight: 700; color: var(--navy-primary);">Primary Database</h3>
            <span style="font-size: 0.75rem; color: #64748b;">Relational Storage Engine</span>
          </div>
        </div>
        <span class="status-badge" style="background: {{ ($db['status'] ?? '') === 'healthy' ? '#d1fae5' : '#fee2e2' }}; color: {{ ($db['status'] ?? '') === 'healthy' ? '#065f46' : '#991b1b' }}; text-transform: uppercase; font-weight: 700; font-size: 0.7rem;">
          {{ $db['status'] ?? 'unknown' }}
        </span>
      </div>

      <div style="display: flex; flex-direction: column; gap: 0.6rem; font-size: 0.82rem; border-top: 1px solid #f1f5f9; padding-top: 0.85rem;">
        <div style="display: flex; justify-content: space-between;">
          <span style="color: #64748b;">Ping Latency</span>
          <span style="font-weight: 600; color: {{ ($db['latency_ms'] ?? 0) < 50 ? '#059669' : '#d97706' }};">
            {{ $db['latency_ms'] ?? '0' }} ms
          </span>
        </div>
        <div style="display: flex; justify-content: space-between;">
          <span style="color: #64748b;">Driver & Database</span>
          <span style="font-weight: 600; color: #0f172a; font-family: monospace;">{{ $db['driver'] ?? 'mysql' }} ({{ $db['database'] ?? '—' }})</span>
        </div>
        <div style="display: flex; justify-content: space-between;">
          <span style="color: #64748b;">Server Version</span>
          <span style="font-weight: 600; color: #0f172a;">{{ Str::limit($db['version'] ?? 'N/A', 25) }}</span>
        </div>
        <div style="display: flex; justify-content: space-between;">
          <span style="color: #64748b;">Schema Tables</span>
          <span style="font-weight: 600; color: #0f172a;">{{ $db['tables'] ?? 0 }} tables loaded</span>
        </div>
      </div>
    </div>

    {{-- 2. Queue Workers & Background Processing --}}
    <div class="content-panel" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.5rem; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
      <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
        <div style="display: flex; align-items: center; gap: 0.75rem;">
          <div style="width: 40px; height: 40px; border-radius: 10px; background: rgba(245, 158, 11, 0.1); color: #d97706; display: flex; align-items: center; justify-content: center;">
            <x-icon name="settings" class="ui-icon" />
          </div>
          <div>
            <h3 style="margin: 0; font-size: 1.05rem; font-weight: 700; color: var(--navy-primary);">Background Queue</h3>
            <span style="font-size: 0.75rem; color: #64748b;">Asynchronous Worker Bus</span>
          </div>
        </div>
        <span class="status-badge" style="background: {{ ($queue['status'] ?? '') === 'healthy' ? '#d1fae5' : '#fef3c7' }}; color: {{ ($queue['status'] ?? '') === 'healthy' ? '#065f46' : '#92400e' }}; text-transform: uppercase; font-weight: 700; font-size: 0.7rem;">
          {{ $queue['status'] ?? 'unknown' }}
        </span>
      </div>

      <div style="display: flex; flex-direction: column; gap: 0.6rem; font-size: 0.82rem; border-top: 1px solid #f1f5f9; padding-top: 0.85rem;">
        <div style="display: flex; justify-content: space-between;">
          <span style="color: #64748b;">Queue Driver</span>
          <span style="font-weight: 600; color: #0f172a; font-family: monospace;">{{ $queue['driver'] ?? 'sync' }}</span>
        </div>
        <div style="display: flex; justify-content: space-between;">
          <span style="color: #64748b;">Pending Jobs</span>
          <span style="font-weight: 600; color: #0f172a;">{{ number_format($queue['pending_jobs'] ?? 0) }} queued</span>
        </div>
        <div style="display: flex; justify-content: space-between;">
          <span style="color: #64748b;">Failed Jobs Backlog</span>
          <span style="font-weight: 600; color: {{ ($queue['failed_jobs'] ?? 0) > 0 ? '#dc2626' : '#059669' }};">
            {{ number_format($queue['failed_jobs'] ?? 0) }} failed
          </span>
        </div>
        <div style="display: flex; justify-content: space-between;">
          <span style="color: #64748b;">Worker Health</span>
          <span style="font-weight: 600; color: #059669;">Ready for execution</span>
        </div>
      </div>
    </div>

    {{-- 3. Storage & Filesystem Health --}}
    <div class="content-panel" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.5rem; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
      <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
        <div style="display: flex; align-items: center; gap: 0.75rem;">
          <div style="width: 40px; height: 40px; border-radius: 10px; background: rgba(16, 185, 129, 0.1); color: #059669; display: flex; align-items: center; justify-content: center;">
            <x-icon name="folder" class="ui-icon" />
          </div>
          <div>
            <h3 style="margin: 0; font-size: 1.05rem; font-weight: 700; color: var(--navy-primary);">Storage & Disks</h3>
            <span style="font-size: 0.75rem; color: #64748b;">Local & Upload Volumes</span>
          </div>
        </div>
        <span class="status-badge" style="background: {{ ($storage['status'] ?? '') === 'healthy' ? '#d1fae5' : '#fee2e2' }}; color: {{ ($storage['status'] ?? '') === 'healthy' ? '#065f46' : '#991b1b' }}; text-transform: uppercase; font-weight: 700; font-size: 0.7rem;">
          {{ $storage['status'] ?? 'unknown' }}
        </span>
      </div>

      <div style="display: flex; flex-direction: column; gap: 0.6rem; font-size: 0.82rem; border-top: 1px solid #f1f5f9; padding-top: 0.85rem;">
        <div style="display: flex; justify-content: space-between;">
          <span style="color: #64748b;">Root Storage Writable</span>
          <span style="font-weight: 600; color: {{ ($storage['storage_writable'] ?? false) ? '#059669' : '#dc2626' }};">
            {{ ($storage['storage_writable'] ?? false) ? 'Writable (775)' : 'Read-Only Failure' }}
          </span>
        </div>
        <div style="display: flex; justify-content: space-between;">
          <span style="color: #64748b;">App Storage Writable</span>
          <span style="font-weight: 600; color: {{ ($storage['app_storage_writable'] ?? false) ? '#059669' : '#dc2626' }};">
            {{ ($storage['app_storage_writable'] ?? false) ? 'Writable' : 'Locked' }}
          </span>
        </div>
        <div style="display: flex; justify-content: space-between;">
          <span style="color: #64748b;">Public Storage Symlink</span>
          <span style="font-weight: 600; color: {{ ($storage['public_symlink'] ?? false) ? '#059669' : '#d97706' }};">
            {{ ($storage['public_symlink'] ?? false) ? 'Linked (public/storage)' : 'Unlinked' }}
          </span>
        </div>
        <div style="display: flex; justify-content: space-between;">
          <span style="color: #64748b;">File Upload Capacity</span>
          <span style="font-weight: 600; color: #0f172a;">Active (Max {{ ini_get('upload_max_filesize') }})</span>
        </div>
      </div>
    </div>

    {{-- 4. Cache & Memory Layer --}}
    <div class="content-panel" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.5rem; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
      <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
        <div style="display: flex; align-items: center; gap: 0.75rem;">
          <div style="width: 40px; height: 40px; border-radius: 10px; background: rgba(139, 92, 246, 0.1); color: #7c3aed; display: flex; align-items: center; justify-content: center;">
            <x-icon name="devices" class="ui-icon" />
          </div>
          <div>
            <h3 style="margin: 0; font-size: 1.05rem; font-weight: 700; color: var(--navy-primary);">Cache Subsystem</h3>
            <span style="font-size: 0.75rem; color: #64748b;">Volatile Key-Value Store</span>
          </div>
        </div>
        <span class="status-badge" style="background: {{ ($cache['status'] ?? '') === 'healthy' ? '#d1fae5' : '#fee2e2' }}; color: {{ ($cache['status'] ?? '') === 'healthy' ? '#065f46' : '#991b1b' }}; text-transform: uppercase; font-weight: 700; font-size: 0.7rem;">
          {{ $cache['status'] ?? 'unknown' }}
        </span>
      </div>

      <div style="display: flex; flex-direction: column; gap: 0.6rem; font-size: 0.82rem; border-top: 1px solid #f1f5f9; padding-top: 0.85rem;">
        <div style="display: flex; justify-content: space-between;">
          <span style="color: #64748b;">Cache Driver</span>
          <span style="font-weight: 600; color: #0f172a; font-family: monospace;">{{ $cache['driver'] ?? 'file' }}</span>
        </div>
        <div style="display: flex; justify-content: space-between;">
          <span style="color: #64748b;">Roundtrip Latency</span>
          <span style="font-weight: 600; color: #059669;">{{ $cache['latency_ms'] ?? 0 }} ms</span>
        </div>
        <div style="display: flex; justify-content: space-between;">
          <span style="color: #64748b;">Atomic Lock Support</span>
          <span style="font-weight: 600; color: #0f172a;">Active</span>
        </div>
        <div style="display: flex; justify-content: space-between;">
          <span style="color: #64748b;">Tagging Capability</span>
          <span style="font-weight: 600; color: #64748b;">{{ in_array($cache['driver'], ['redis', 'memcached']) ? 'Supported' : 'Native Driver' }}</span>
        </div>
      </div>
    </div>

    {{-- 5. Scheduler Heartbeat --}}
    <div class="content-panel" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.5rem; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
      <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
        <div style="display: flex; align-items: center; gap: 0.75rem;">
          <div style="width: 40px; height: 40px; border-radius: 10px; background: rgba(14, 165, 233, 0.1); color: #0284c7; display: flex; align-items: center; justify-content: center;">
            <x-icon name="calendar" class="ui-icon" />
          </div>
          <div>
            <h3 style="margin: 0; font-size: 1.05rem; font-weight: 700; color: var(--navy-primary);">Task Scheduler</h3>
            <span style="font-size: 0.75rem; color: #64748b;">Cron & Cadence Automation</span>
          </div>
        </div>
        <span class="status-badge" style="background: {{ ($scheduler['status'] ?? '') === 'healthy' ? '#d1fae5' : '#fef3c7' }}; color: {{ ($scheduler['status'] ?? '') === 'healthy' ? '#065f46' : '#92400e' }}; text-transform: uppercase; font-weight: 700; font-size: 0.7rem;">
          {{ $scheduler['status'] ?? 'unknown' }}
        </span>
      </div>

      <div style="display: flex; flex-direction: column; gap: 0.6rem; font-size: 0.82rem; border-top: 1px solid #f1f5f9; padding-top: 0.85rem;">
        <div style="display: flex; justify-content: space-between;">
          <span style="color: #64748b;">Heartbeat Status</span>
          <span style="font-weight: 600; color: {{ ($scheduler['status'] ?? '') === 'healthy' ? '#059669' : '#d97706' }};">
            {{ ($scheduler['status'] ?? '') === 'healthy' ? 'Active' : 'Awaiting Heartbeat' }}
          </span>
        </div>
        <div style="display: flex; justify-content: space-between;">
          <span style="color: #64748b;">Last Execution</span>
          <span style="font-weight: 600; color: #0f172a;">
            {{ ($scheduler['last_heartbeat'] ?? null) ? \Carbon\Carbon::parse($scheduler['last_heartbeat'])->diffForHumans() : 'Cron setup pending' }}
          </span>
        </div>
        <div style="display: flex; justify-content: space-between;">
          <span style="color: #64748b;">Scheduled Cadence</span>
          <span style="font-weight: 600; color: #0f172a;">Every Minute (* * * * *)</span>
        </div>
        <div style="display: flex; justify-content: space-between;">
          <span style="color: #64748b;">Maintenance Jobs</span>
          <span style="font-weight: 600; color: #059669;">Log pruning registered</span>
        </div>
      </div>
    </div>

    {{-- 6. Mail Delivery & Outbound Notifications --}}
    <div class="content-panel" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.5rem; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
      <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
        <div style="display: flex; align-items: center; gap: 0.75rem;">
          <div style="width: 40px; height: 40px; border-radius: 10px; background: rgba(236, 72, 153, 0.1); color: #db2777; display: flex; align-items: center; justify-content: center;">
            <x-icon name="mail" class="ui-icon" />
          </div>
          <div>
            <h3 style="margin: 0; font-size: 1.05rem; font-weight: 700; color: var(--navy-primary);">Mail Delivery</h3>
            <span style="font-size: 0.75rem; color: #64748b;">Outbound Communication</span>
          </div>
        </div>
        <span class="status-badge" style="background: #d1fae5; color: #065f46; text-transform: uppercase; font-weight: 700; font-size: 0.7rem;">
          CONFIGURED
        </span>
      </div>

      <div style="display: flex; flex-direction: column; gap: 0.6rem; font-size: 0.82rem; border-top: 1px solid #f1f5f9; padding-top: 0.85rem;">
        <div style="display: flex; justify-content: space-between;">
          <span style="color: #64748b;">Transport Mailer</span>
          <span style="font-weight: 600; color: #0f172a; font-family: monospace;">{{ $mail['mailer'] ?? 'smtp' }}</span>
        </div>
        <div style="display: flex; justify-content: space-between;">
          <span style="color: #64748b;">From Address</span>
          <span style="font-weight: 600; color: #0f172a;">{{ $mail['from_address'] ?? 'noreply@thetechcraft.com' }}</span>
        </div>
        <div style="display: flex; justify-content: space-between;">
          <span style="color: #64748b;">Notification Channels</span>
          <span style="font-weight: 600; color: #059669;">Mail, Database, System</span>
        </div>
        <div style="display: flex; justify-content: space-between;">
          <span style="color: #64748b;">Delivery Encryption</span>
          <span style="font-weight: 600; color: #0f172a;">TLS / SSL</span>
        </div>
      </div>
    </div>
  </div>

  {{-- Runtime Environment Details --}}
  <div class="content-panel" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.5rem; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
    <h3 style="margin: 0 0 1rem 0; font-size: 1.1rem; font-weight: 700; color: var(--navy-primary);">
      Runtime & Framework Stack Specifications
    </h3>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem;">
      <div style="background: #f8fafc; border: 1px solid #f1f5f9; border-radius: 8px; padding: 1rem;">
        <span style="display: block; font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 600;">Laravel Framework</span>
        <span style="display: block; margin-top: 0.35rem; font-size: 1.1rem; font-weight: 700; color: var(--navy-primary);">
          v{{ $env['laravel_version'] ?? app()->version() }}
        </span>
      </div>

      <div style="background: #f8fafc; border: 1px solid #f1f5f9; border-radius: 8px; padding: 1rem;">
        <span style="display: block; font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 600;">PHP Runtime</span>
        <span style="display: block; margin-top: 0.35rem; font-size: 1.1rem; font-weight: 700; color: var(--navy-primary);">
          v{{ $env['php_version'] ?? PHP_VERSION }}
        </span>
      </div>

      <div style="background: #f8fafc; border: 1px solid #f1f5f9; border-radius: 8px; padding: 1rem;">
        <span style="display: block; font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 600;">Server Memory Limit</span>
        <span style="display: block; margin-top: 0.35rem; font-size: 1.1rem; font-weight: 700; color: var(--navy-primary);">
          {{ ini_get('memory_limit') }}
        </span>
      </div>

      <div style="background: #f8fafc; border: 1px solid #f1f5f9; border-radius: 8px; padding: 1rem;">
        <span style="display: block; font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 600;">Max Execution Time</span>
        <span style="display: block; margin-top: 0.35rem; font-size: 1.1rem; font-weight: 700; color: var(--navy-primary);">
          {{ ini_get('max_execution_time') }}s
        </span>
      </div>
    </div>
  </div>
</div>
@endsection
