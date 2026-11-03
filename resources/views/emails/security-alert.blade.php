<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>{{ $alertTitle }}</title>
  <style>
    body {
      font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
      line-height: 1.6;
      color: #1e293b;
      background-color: #f8fafc;
      margin: 0;
      padding: 24px;
    }
    .email-container {
      max-width: 600px;
      margin: 0 auto;
      background-color: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 8px;
      overflow: hidden;
      box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    }
    .email-header {
      background-color: #0d1b2a;
      color: #ffffff;
      padding: 20px 24px;
      display: flex;
      align-items: center;
      border-bottom: 3px solid #ff7a00;
    }
    .email-header h2 {
      margin: 0;
      font-size: 1.25rem;
      letter-spacing: -0.01em;
    }
    .email-body {
      padding: 24px;
    }
    .alert-summary {
      font-size: 1.05rem;
      font-weight: 600;
      color: #0f172a;
      margin-top: 0;
      margin-bottom: 16px;
    }
    .meta-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 24px;
      font-size: 0.95rem;
    }
    .meta-table th, .meta-table td {
      padding: 10px 12px;
      border-bottom: 1px solid #f1f5f9;
      text-align: left;
    }
    .meta-table th {
      width: 35%;
      color: #64748b;
      font-weight: 500;
    }
    .meta-table td {
      font-weight: 600;
      color: #1e293b;
      font-family: monospace, sans-serif;
    }
    .severity-pill {
      display: inline-block;
      padding: 4px 8px;
      border-radius: 4px;
      font-size: 0.75rem;
      font-weight: 700;
      text-transform: uppercase;
      background-color: #fee2e2;
      color: #b91c1c;
    }
    .action-box {
      background-color: #f1f5f9;
      border-left: 4px solid #3b82f6;
      padding: 12px 16px;
      margin-bottom: 24px;
      border-radius: 0 4px 4px 0;
      font-size: 0.95rem;
    }
    .action-box strong {
      color: #0f172a;
    }
    .email-footer {
      background-color: #f8fafc;
      padding: 16px 24px;
      border-top: 1px solid #e2e8f0;
      font-size: 0.85rem;
      color: #64748b;
      text-align: center;
    }
  </style>
</head>
<body>
  <div class="email-container">
    <div class="email-header">
      <h2>TheTechCraft Security Monitoring</h2>
    </div>
    <div class="email-body">
      <p class="alert-summary">{{ $alertMessage }}</p>

      <table class="meta-table">
        <tr>
          <th>Event Type</th>
          <td>{{ $event->event_type }}</td>
        </tr>
        <tr>
          <th>Severity</th>
          <td><span class="severity-pill">{{ strtoupper($event->severity) }}</span></td>
        </tr>
        <tr>
          <th>Account Identifier</th>
          <td>{{ $event->account_identifier ?? 'N/A' }}</td>
        </tr>
        <tr>
          <th>Source IP</th>
          <td>{{ $event->ip_address }}</td>
        </tr>
        @if (isset($event->metadata['failed_attempts']))
          <tr>
            <th>Failed Attempts</th>
            <td>{{ $event->metadata['failed_attempts'] }}</td>
          </tr>
        @endif
        <tr>
          <th>Time Detected</th>
          <td>{{ $event->created_at->format('Y-m-d H:i:s T') }}</td>
        </tr>
      </table>

      <div class="action-box">
        <strong>Action Taken:</strong> {{ $actionTaken }}
      </div>

      <p style="font-size: 0.9rem; color: #64748b; margin: 0;">
        This alert was generated automatically by the platform security monitor. You can review and manage this incident in the TheTechCraft Operations Security Portal.
      </p>
    </div>
    <div class="email-footer">
      &copy; {{ date('Y') }} TheTechCraft Systems. All rights reserved.
    </div>
  </div>
</body>
</html>

