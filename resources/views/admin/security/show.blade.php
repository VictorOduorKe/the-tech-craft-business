@extends('layouts.admin')

@section('title', 'Security Event Details')

@section('content')
<div class="dashboard-header-block">
  <div>
    <a href="{{ route('admin.security.index') }}" class="back-link">&larr; Back to Security Monitoring</a>
    <h1 class="dashboard-page-title">Security Event #{{ $event->id }}</h1>
    <p class="dashboard-page-subtitle">Detailed breakdown of logged incident and dispatch audit.</p>
  </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px;">
  {{-- Event Metadata --}}
  <div class="form-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 24px;">
    <h3 style="font-size: 1.15rem; font-weight: 700; color: #0f172a; margin-top: 0; margin-bottom: 16px;">Incident Telemetry</h3>

    <table class="data-table" style="width: 100%; border-collapse: collapse;">
      <tbody>
        <tr style="border-bottom: 1px solid #f1f5f9;">
          <th style="padding: 10px; width: 35%; color: #64748b; font-weight: 500;">Event Type</th>
          <td style="padding: 10px; font-weight: 600; color: #0f172a;">{{ $event->event_type }}</td>
        </tr>
        <tr style="border-bottom: 1px solid #f1f5f9;">
          <th style="padding: 10px; color: #64748b; font-weight: 500;">Severity</th>
          <td style="padding: 10px;">
            <span class="badge" style="background: {{ $event->severity === 'critical' ? '#fee2e2' : ($event->severity === 'high' ? '#ffedd5' : '#fef3c7') }}; font-weight: 700; padding: 4px 8px; border-radius: 4px; font-size: 0.8rem;">
              {{ strtoupper($event->severity) }}
            </span>
          </td>
        </tr>
        <tr style="border-bottom: 1px solid #f1f5f9;">
          <th style="padding: 10px; color: #64748b; font-weight: 500;">Masked Identifier</th>
          <td style="padding: 10px; font-family: monospace; color: #1e293b;">{{ $event->account_identifier ?? 'N/A' }}</td>
        </tr>
        <tr style="border-bottom: 1px solid #f1f5f9;">
          <th style="padding: 10px; color: #64748b; font-weight: 500;">Source IP Address</th>
          <td style="padding: 10px; font-family: monospace; color: #1e293b;">{{ $event->ip_address }}</td>
        </tr>
        <tr style="border-bottom: 1px solid #f1f5f9;">
          <th style="padding: 10px; color: #64748b; font-weight: 500;">User Agent</th>
          <td style="padding: 10px; font-size: 0.85rem; color: #475569; word-break: break-all;">
            {{ $event->user_agent ?? 'Unknown' }}
          </td>
        </tr>
        <tr style="border-bottom: 1px solid #f1f5f9;">
          <th style="padding: 10px; color: #64748b; font-weight: 500;">Recorded Timestamp</th>
          <td style="padding: 10px; color: #334155;">{{ $event->created_at->format('Y-m-d H:i:s T') }}</td>
        </tr>
        @if ($event->metadata)
          <tr>
            <th style="padding: 10px; color: #64748b; font-weight: 500;">Metadata Payload</th>
            <td style="padding: 10px; font-size: 0.85rem;">
              <pre style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 10px; margin: 0; overflow-x: auto;">{{ json_encode($event->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
            </td>
          </tr>
        @endif
      </tbody>
    </table>
  </div>

  {{-- Review & Triage Panel --}}
  <div class="form-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 24px;">
    <h3 style="font-size: 1.15rem; font-weight: 700; color: #0f172a; margin-top: 0; margin-bottom: 16px;">Administrative Review</h3>

    @if ($event->is_reviewed)
      <div style="background: #dcfce7; border: 1px solid #bbf7d0; border-radius: 8px; padding: 14px 18px; margin-bottom: 20px;">
        <p style="margin: 0; font-weight: 600; color: #15803d; font-size: 0.95rem;">
          ✓ Event Reviewed and Triaged
        </p>
        <p style="margin: 4px 0 0; font-size: 0.85rem; color: #166534;">
          Reviewed by <strong>{{ $event->reviewer?->name ?? 'Administrator' }}</strong> on {{ $event->reviewed_at?->format('Y-m-d H:i') }}.
        </p>
      </div>
      @if ($event->admin_notes)
        <div style="margin-bottom: 20px;">
          <span style="font-size: 0.85rem; font-weight: 600; color: #64748b; text-transform: uppercase;">Resolution Notes:</span>
          <p style="margin-top: 6px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px; font-size: 0.9rem; color: #334155;">
            {{ $event->admin_notes }}
          </p>
        </div>
      @endif
    @else
      <div style="background: #fef3c7; border: 1px solid #fde68a; border-radius: 8px; padding: 14px 18px; margin-bottom: 20px;">
        <p style="margin: 0; font-weight: 600; color: #b45309; font-size: 0.95rem;">
          ● Unreviewed Incident
        </p>
        <p style="margin: 4px 0 0; font-size: 0.85rem; color: #92400e;">
          This security incident requires administrative acknowledgement and review.
        </p>
      </div>

      <form method="POST" action="{{ route('admin.security.review', $event) }}">
        @csrf
        <div class="form-group" style="margin-bottom: 16px;">
          <label for="admin_notes" class="form-label">Triage & Investigation Notes</label>
          <textarea id="admin_notes" name="admin_notes" rows="4" class="form-input" placeholder="e.g. Verified IP origin. Brute-force attempt neutralized by rate limiter."></textarea>
        </div>

        <button type="submit" class="primary-button" style="width: 100%; justify-content: center;">
          <x-icon name="check" class="button-icon" />
          <span>Mark as Reviewed</span>
        </button>
      </form>
    @endif

    {{-- Alert Delivery Records --}}
    <div style="margin-top: 28px; border-top: 1px solid #f1f5f9; padding-top: 20px;">
      <h4 style="font-size: 1rem; font-weight: 700; color: #0f172a; margin: 0 0 12px;">Alert Delivery Audit</h4>

      @if ($event->notifications->isEmpty())
        <p style="font-size: 0.85rem; color: #64748b; margin: 0;">No automated emails were dispatched for this event (below alert threshold or deduplicated).</p>
      @else
        <ul style="list-style: none; padding: 0; margin: 0;">
          @foreach ($event->notifications as $notif)
            <li style="padding: 10px 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; margin-bottom: 8px; font-size: 0.85rem;">
              <div style="display: flex; justify-content: space-between; align-items: center;">
                <span style="font-weight: 600; color: #1e293b;">{{ $notif->recipient_email }}</span>
                <span class="badge" style="background: {{ $notif->delivery_status === 'sent' ? '#dcfce7' : '#fee2e2' }}; color: {{ $notif->delivery_status === 'sent' ? '#15803d' : '#b91c1c' }}; padding: 2px 6px; border-radius: 4px; font-size: 0.75rem;">
                  {{ strtoupper($notif->delivery_status) }}
                </span>
              </div>
              <div style="font-size: 0.75rem; color: #64748b; margin-top: 4px;">
                Channel: {{ $notif->notification_channel }} &bull; Sent: {{ $notif->sent_at?->format('Y-m-d H:i:s') ?? 'Pending/Failed' }}
              </div>
            </li>
          @endforeach
        </ul>
      @endif
    </div>
  </div>
</div>
@endsection

