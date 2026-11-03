@extends('layouts.admin')

@section('title', 'Collaboration Management')

@section('content')
<div class="dashboard-header-block">
  <div>
    <h1 class="dashboard-page-title">Collaboration Management</h1>
    <p class="dashboard-page-subtitle">Configure application availability, collaborator capacity, and automated lifecycle closure.</p>
  </div>
  <div class="dashboard-actions">
    <a href="{{ route('admin.applications.index', ['type' => 'collaborator']) }}" class="secondary-button secondary-button--small">
      <x-icon name="folder" class="button-icon" />
      <span>View All Applications</span>
    </a>
  </div>
</div>

{{-- Top Metrics & Availability Grid --}}
<div class="metrics-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 28px;">
  {{-- Status Card --}}
  <div class="metric-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px;">
    <span class="metric-label" style="font-size: 0.85rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;">Lifecycle Status</span>
    <div style="margin-top: 10px; display: flex; align-items: center; gap: 10px;">
      @if ($status === 'OPEN')
        <span class="badge" style="background: #dcfce7; color: #15803d; font-size: 0.95rem; font-weight: 700; padding: 6px 14px; border-radius: 9999px;">
          ● OPEN
        </span>
      @elseif ($status === 'CAPACITY REACHED')
        <span class="badge" style="background: #fee2e2; color: #b91c1c; font-size: 0.95rem; font-weight: 700; padding: 6px 14px; border-radius: 9999px;">
          ● CAPACITY REACHED
        </span>
      @elseif ($status === 'AUTOMATICALLY CLOSED')
        <span class="badge" style="background: #fef3c7; color: #b45309; font-size: 0.95rem; font-weight: 700; padding: 6px 14px; border-radius: 9999px;">
          ● AUTOMATICALLY CLOSED
        </span>
      @else
        <span class="badge" style="background: #f1f5f9; color: #475569; font-size: 0.95rem; font-weight: 700; padding: 6px 14px; border-radius: 9999px;">
          ● CLOSED
        </span>
      @endif
    </div>
    @if ($setting->closure_reason && !$setting->is_open)
      <p style="margin-top: 8px; font-size: 0.85rem; color: #64748b;">
        Reason: <strong style="color: #334155;">{{ $setting->closure_reason }}</strong>
      </p>
    @endif
  </div>

  {{-- Capacity Card --}}
  <div class="metric-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px;">
    <span class="metric-label" style="font-size: 0.85rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;">Target Capacity</span>
    <div style="margin-top: 8px; font-size: 2rem; font-weight: 800; color: #0f172a;">
      {{ $setting->required_collaborators }}
    </div>
    <p style="margin-top: 4px; font-size: 0.85rem; color: #64748b;">Configured required collaborators</p>
  </div>

  {{-- Approved Count Card --}}
  <div class="metric-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px;">
    <span class="metric-label" style="font-size: 0.85rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;">Approved Active</span>
    <div style="margin-top: 8px; font-size: 2rem; font-weight: 800; color: #2563eb;">
      {{ $approvedCount }}
    </div>
    <p style="margin-top: 4px; font-size: 0.85rem; color: #64748b;">Active vetted collaborators</p>
  </div>

  {{-- Remaining Positions Card --}}
  <div class="metric-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px;">
    <span class="metric-label" style="font-size: 0.85rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;">Available Slots</span>
    <div style="margin-top: 8px; font-size: 2rem; font-weight: 800; color: {{ $remainingPositions > 0 ? '#16a34a' : '#dc2626' }};">
      {{ $remainingPositions }}
    </div>
    <p style="margin-top: 4px; font-size: 0.85rem; color: #64748b;">Slots remaining before auto-closure</p>
  </div>
</div>

{{-- Control Panels --}}
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px; margin-bottom: 32px;">
  {{-- Availability Actions Card --}}
  <div class="form-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 24px;">
    <h3 style="font-size: 1.15rem; font-weight: 700; color: #0f172a; margin-top: 0; margin-bottom: 12px;">Lifecycle Controls</h3>
    <p style="font-size: 0.9rem; color: #64748b; margin-bottom: 20px;">
      Explicitly open or close public collaborator submissions. Changes take effect immediately across all application routes.
    </p>

    @if ($status === 'OPEN')
      <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; margin-bottom: 20px;">
        <p style="margin: 0; font-size: 0.9rem; color: #1e293b;">
          Applications are currently <strong>OPEN</strong>. Candidates can submit their credentials at <code>/network/apply/collaborator</code>.
        </p>
      </div>

      <form method="POST" action="{{ route('admin.collaboration.close') }}" onsubmit="return confirm('Are you sure you want to close collaborator applications? Candidates will no longer be able to submit applications.');">
        @csrf
        <div class="form-group" style="margin-bottom: 16px;">
          <label for="close_reason" class="form-label">Closure Reason (Optional)</label>
          <select id="close_reason" name="reason" class="form-input">
            <option value="Recruitment completed">Recruitment completed</option>
            <option value="Temporarily unavailable">Temporarily unavailable</option>
            <option value="Reviewing existing applications">Reviewing existing applications</option>
            <option value="Recruitment paused" selected>Recruitment paused</option>
            <option value="Other">Other</option>
          </select>
        </div>

        <button type="submit" class="danger-button" style="width: 100%; justify-content: center;">
          <x-icon name="lock" class="button-icon" />
          <span>Close Applications</span>
        </button>
      </form>
    @else
      <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; margin-bottom: 20px;">
        <p style="margin: 0; font-size: 0.9rem; color: #1e293b;">
          Applications are currently <strong>CLOSED</strong>. Direct submissions to the collaboration endpoint are rejected with HTTP 403.
        </p>
      </div>

      @if ($approvedCount >= $setting->required_collaborators)
        <div class="alert alert--warning" style="margin-bottom: 16px; font-size: 0.9rem;">
          <strong>Capacity Reached:</strong> Current approved count ({{ $approvedCount }}) has reached configured capacity ({{ $setting->required_collaborators }}). To reopen applications, first increase the required capacity.
        </div>
      @endif

      <form method="POST" action="{{ route('admin.collaboration.open') }}" onsubmit="return confirm('Are you sure you want to OPEN collaborator applications to the public?');">
        @csrf
        <button type="submit" class="primary-button" style="width: 100%; justify-content: center;" {{ $approvedCount >= $setting->required_collaborators ? 'disabled' : '' }}>
          <x-icon name="lock-open" class="button-icon" />
          <span>Open Applications</span>
        </button>
      </form>
    @endif
  </div>

  {{-- Capacity Settings Card --}}
  <div class="form-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 24px;">
    <h3 style="font-size: 1.15rem; font-weight: 700; color: #0f172a; margin-top: 0; margin-bottom: 12px;">Collaborator Capacity</h3>
    <p style="font-size: 0.9rem; color: #64748b; margin-bottom: 20px;">
      Specify the required number of collaborators. Once this threshold is reached through approvals, applications will automatically close.
    </p>

    <form method="POST" action="{{ route('admin.collaboration.capacity.update') }}" onsubmit="return confirm('Confirm updating collaborator capacity?');">
      @csrf
      <div class="form-group" style="margin-bottom: 16px;">
        <label for="required_collaborators" class="form-label">Required Collaborators (Positive Integer) <span class="required">*</span></label>
        <input
          type="number"
          id="required_collaborators"
          name="required_collaborators"
          value="{{ old('required_collaborators', $setting->required_collaborators) }}"
          min="1"
          step="1"
          required
          class="form-input @error('required_collaborators') form-input--error @enderror"
        />
        @error('required_collaborators')
          <p class="form-error">{{ $message }}</p>
        @enderror
      </div>

      <div style="background: #f1f5f9; border-radius: 6px; padding: 12px 14px; margin-bottom: 20px; font-size: 0.85rem; color: #475569;">
        <strong>Idempotency Note:</strong> Increasing capacity will not automatically reopen applications if they were closed. To reopen, update capacity and click "Open Applications".
      </div>

      <button type="submit" class="secondary-button" style="width: 100%; justify-content: center;">
        <x-icon name="save" class="button-icon" />
        <span>Update Capacity</span>
      </button>
    </form>
  </div>
</div>

{{-- Approved Collaborators Table --}}
<div class="table-container" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 24px; margin-bottom: 32px;">
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
    <div>
      <h3 style="font-size: 1.15rem; font-weight: 700; color: #0f172a; margin: 0;">Approved Collaborator Roster ({{ $approvedCount }})</h3>
      <p style="font-size: 0.85rem; color: #64748b; margin: 4px 0 0;">These active records contribute directly to the capacity calculation.</p>
    </div>
    <a href="{{ route('admin.collaborators.index') }}" class="secondary-button secondary-button--small">Manage Profiles</a>
  </div>

  @if ($approvedCollaborators->isEmpty())
    <div style="padding: 24px; text-align: center; color: #64748b;">
      No collaborator applications have been approved yet.
    </div>
  @else
    <table class="data-table" style="width: 100%; border-collapse: collapse;">
      <thead>
        <tr style="border-bottom: 2px solid #e2e8f0; text-align: left; font-size: 0.85rem; color: #64748b;">
          <th style="padding: 10px;">Name</th>
          <th style="padding: 10px;">Email</th>
          <th style="padding: 10px;">Skills</th>
          <th style="padding: 10px;">Approved By</th>
          <th style="padding: 10px;">Approved Date</th>
          <th style="padding: 10px; text-align: right;">Action</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($approvedCollaborators as $app)
          <tr style="border-bottom: 1px solid #f1f5f9; font-size: 0.9rem;">
            <td style="padding: 12px 10px; font-weight: 600; color: #1e293b;">{{ $app->name }}</td>
            <td style="padding: 12px 10px; color: #475569;">{{ $app->email }}</td>
            <td style="padding: 12px 10px; color: #64748b; max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
              {{ $app->skills_or_services }}
            </td>
            <td style="padding: 12px 10px; color: #475569;">{{ $app->reviewer?->name ?? 'System Admin' }}</td>
            <td style="padding: 12px 10px; color: #64748b;">{{ $app->reviewed_at?->format('M d, Y') ?? $app->updated_at->format('M d, Y') }}</td>
            <td style="padding: 12px 10px; text-align: right;">
              <a href="{{ route('admin.applications.show', $app) }}" class="secondary-button secondary-button--small">View Application</a>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif
</div>

{{-- Lifecycle Audit Trail --}}
<div class="table-container" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 24px;">
  <h3 style="font-size: 1.15rem; font-weight: 700; color: #0f172a; margin-top: 0; margin-bottom: 16px;">Collaboration Lifecycle Audit Log</h3>

  @if ($auditLogs->isEmpty())
    <div style="padding: 24px; text-align: center; color: #64748b;">
      No collaboration lifecycle events recorded yet.
    </div>
  @else
    <table class="data-table" style="width: 100%; border-collapse: collapse;">
      <thead>
        <tr style="border-bottom: 2px solid #e2e8f0; text-align: left; font-size: 0.85rem; color: #64748b;">
          <th style="padding: 10px;">Event Action</th>
          <th style="padding: 10px;">Admin</th>
          <th style="padding: 10px;">IP Address</th>
          <th style="padding: 10px;">Details</th>
          <th style="padding: 10px; text-align: right;">Timestamp</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($auditLogs as $log)
          <tr style="border-bottom: 1px solid #f1f5f9; font-size: 0.9rem;">
            <td style="padding: 10px; font-weight: 600; color: #0f172a;">
              <span class="badge" style="background: #e0f2fe; color: #0369a1; padding: 4px 8px; border-radius: 4px; font-size: 0.8rem;">
                {{ $log->action }}
              </span>
            </td>
            <td style="padding: 10px; color: #334155;">{{ $log->user?->name ?? 'System' }}</td>
            <td style="padding: 10px; color: #64748b; font-family: monospace;">{{ $log->ip_address }}</td>
            <td style="padding: 10px; color: #475569; font-size: 0.85rem;">
              @if ($log->payload)
                {{ json_encode($log->payload) }}
              @else
                -
              @endif
            </td>
            <td style="padding: 10px; text-align: right; color: #64748b;">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif
</div>
@endsection

