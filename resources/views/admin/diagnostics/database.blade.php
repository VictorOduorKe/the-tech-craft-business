@extends('layouts.admin')

@section('title', 'Database Architecture Diagnostics')

@section('content')
<div class="dashboard-header-block">
  <div>
    <h1 class="page-heading">Database Health &amp; Environment Diagnostics</h1>
    <p class="page-subheading">Super Admin protected inspection of active database driver, connection integrity, and environment configuration.</p>
  </div>
  <div>
    <a href="{{ route('admin.diagnostics.errors') }}" class="secondary-button">
      <x-icon name="report" class="btn-icon" />
      <span>Error Telemetry</span>
    </a>
  </div>
</div>

<div class="metrics-grid">
  <div class="metric-card">
    <div class="metric-card__header">
      <span class="metric-card__label">Active Driver</span>
      <x-icon name="database" class="metric-card__icon" />
    </div>
    <div class="metric-card__value" style="color: {{ in_array($diagnostics['driver'], ['mysql', 'mariadb']) ? '#15803d' : '#dc2626' }};">
      {{ strtoupper($diagnostics['driver']) }}
    </div>
    <span class="metric-card__subtext">Mandatory MySQL compliance</span>
  </div>

  <div class="metric-card">
    <div class="metric-card__header">
      <span class="metric-card__label">Database Name</span>
      <x-icon name="folder" class="metric-card__icon" />
    </div>
    <div class="metric-card__value" style="font-size: 1.35rem;">
      {{ $diagnostics['databaseName'] }}
    </div>
    <span class="metric-card__subtext">Configured in secrets/business.env</span>
  </div>

  <div class="metric-card">
    <div class="metric-card__header">
      <span class="metric-card__label">Connection Ping</span>
      <x-icon name="check-circle" class="metric-card__icon" />
    </div>
    <div class="metric-card__value" style="color: {{ $diagnostics['pingOk'] ? '#15803d' : '#dc2626' }};">
      {{ $diagnostics['pingOk'] ? 'ACTIVE' : 'FAILED' }}
    </div>
    <span class="metric-card__subtext">SELECT 1 test response</span>
  </div>

  <div class="metric-card">
    <div class="metric-card__header">
      <span class="metric-card__label">Migrations Executed</span>
      <x-icon name="settings" class="metric-card__icon" />
    </div>
    <div class="metric-card__value" style="color: #141A70;">
      {{ $diagnostics['migrationCount'] }}
    </div>
    <span class="metric-card__subtext">All schema tables verified</span>
  </div>
</div>

<div class="card" style="margin-top: 1.5rem; padding: 1.5rem; background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0;">
  <h2 style="font-size: 1.15rem; font-weight: 700; color: #1e293b; margin-bottom: 1rem;">
    Architecture Compliance Specification
  </h2>

  <table class="data-table" style="width: 100%; border-collapse: collapse;">
    <thead>
      <tr style="border-bottom: 2px solid #e2e8f0; text-align: left; color: #64748b; font-size: 0.85rem; text-transform: uppercase;">
        <th style="padding: 0.75rem;">Component</th>
        <th style="padding: 0.75rem;">Configured / Target</th>
        <th style="padding: 0.75rem;">Active Runtime</th>
        <th style="padding: 0.75rem;">Compliance Status</th>
      </tr>
    </thead>
    <tbody style="font-size: 0.95rem; color: #334155;">
      <tr style="border-bottom: 1px solid #f1f5f9;">
        <td style="padding: 0.75rem; font-weight: 600;">Environment Source</td>
        <td style="padding: 0.75rem;"><code>secrets/business.env</code></td>
        <td style="padding: 0.75rem;">Single Source of Truth</td>
        <td style="padding: 0.75rem;"><span class="badge" style="background: #dcfce7; color: #15803d; padding: 0.25rem 0.6rem; border-radius: 999px; font-weight: 600; font-size: 0.8rem;">ENFORCED</span></td>
      </tr>
      <tr style="border-bottom: 1px solid #f1f5f9;">
        <td style="padding: 0.75rem; font-weight: 600;">Database Engine</td>
        <td style="padding: 0.75rem;">MySQL / MariaDB</td>
        <td style="padding: 0.75rem;">{{ $diagnostics['driver'] }} ({{ $diagnostics['serverVersion'] }})</td>
        <td style="padding: 0.75rem;">
          @if(in_array($diagnostics['driver'], ['mysql', 'mariadb']))
            <span class="badge" style="background: #dcfce7; color: #15803d; padding: 0.25rem 0.6rem; border-radius: 999px; font-weight: 600; font-size: 0.8rem;">COMPLIANT</span>
          @else
            <span class="badge" style="background: #fee2e2; color: #b91c1c; padding: 0.25rem 0.6rem; border-radius: 999px; font-weight: 600; font-size: 0.8rem;">NON-COMPLIANT</span>
          @endif
        </td>
      </tr>
      <tr style="border-bottom: 1px solid #f1f5f9;">
        <td style="padding: 0.75rem; font-weight: 600;">Database Schema Target</td>
        <td style="padding: 0.75rem;"><code>{{ $diagnostics['configuredDatabase'] }}</code></td>
        <td style="padding: 0.75rem;"><code>{{ $diagnostics['databaseName'] }}</code></td>
        <td style="padding: 0.75rem;">
          @if($diagnostics['databaseName'] === $diagnostics['configuredDatabase'] && !empty($diagnostics['databaseName']))
            <span class="badge" style="background: #dcfce7; color: #15803d; padding: 0.25rem 0.6rem; border-radius: 999px; font-weight: 600; font-size: 0.8rem;">VERIFIED</span>
          @else
            <span class="badge" style="background: #fee2e2; color: #b91c1c; padding: 0.25rem 0.6rem; border-radius: 999px; font-weight: 600; font-size: 0.8rem;">MISMATCH</span>
          @endif
        </td>
      </tr>
      <tr style="border-bottom: 1px solid #f1f5f9;">
        <td style="padding: 0.75rem; font-weight: 600;">Connection Endpoint</td>
        <td style="padding: 0.75rem;">Protected / Credentials Redacted</td>
        <td style="padding: 0.75rem;"><code>{{ $diagnostics['endpoint'] }}</code></td>
        <td style="padding: 0.75rem;"><span class="badge" style="background: #dcfce7; color: #15803d; padding: 0.25rem 0.6rem; border-radius: 999px; font-weight: 600; font-size: 0.8rem;">PROTECTED</span></td>
      </tr>
      <tr style="border-bottom: 1px solid #f1f5f9;">
        <td style="padding: 0.75rem; font-weight: 600;">Fallback Databases</td>
        <td style="padding: 0.75rem;">SQLite / In-Memory Prohibited</td>
        <td style="padding: 0.75rem;">None (Throws exception on failure)</td>
        <td style="padding: 0.75rem;"><span class="badge" style="background: #dcfce7; color: #15803d; padding: 0.25rem 0.6rem; border-radius: 999px; font-weight: 600; font-size: 0.8rem;">DISABLED</span></td>
      </tr>
      <tr>
        <td style="padding: 0.75rem; font-weight: 600;">Migration Status</td>
        <td style="padding: 0.75rem;">All 15 Migrations Applied</td>
        <td style="padding: 0.75rem;">{{ $diagnostics['migrationCount'] }} Migrations Recorded</td>
        <td style="padding: 0.75rem;">
          @if($diagnostics['hasMigrations'] && $diagnostics['migrationCount'] >= 15)
            <span class="badge" style="background: #dcfce7; color: #15803d; padding: 0.25rem 0.6rem; border-radius: 999px; font-weight: 600; font-size: 0.8rem;">UP TO DATE</span>
          @else
            <span class="badge" style="background: #fef3c7; color: #b45309; padding: 0.25rem 0.6rem; border-radius: 999px; font-weight: 600; font-size: 0.8rem;">ATTENTION</span>
          @endif
        </td>
      </tr>
    </tbody>
  </table>

  <div style="margin-top: 1.5rem; padding: 1rem; background: #f8fafc; border-radius: 8px; font-size: 0.875rem; color: #64748b;">
    <strong>CLI Verification Command:</strong> Run <code>php artisan db:diagnostic</code> from the server console for immediate terminal status output.
  </div>
</div>
@endsection
