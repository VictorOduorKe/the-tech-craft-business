<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>You Have Been Invited to Join TheTechCraft</title>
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
      background-color: #141a70;
      color: #ffffff;
      padding: 24px;
      border-bottom: 3px solid #e97926;
    }
    .email-header h1 {
      margin: 0;
      font-size: 1.35rem;
      font-weight: 700;
      letter-spacing: -0.01em;
    }
    .email-header p {
      margin: 4px 0 0 0;
      font-size: 0.85rem;
      opacity: 0.85;
    }
    .email-body {
      padding: 28px 24px;
    }
    .welcome-text {
      font-size: 1rem;
      color: #0f172a;
      margin-top: 0;
      margin-bottom: 16px;
    }
    .info-box {
      background-color: #f8fafc;
      border-left: 4px solid #141a70;
      padding: 14px 18px;
      border-radius: 0 6px 6px 0;
      margin-bottom: 24px;
    }
    .info-box p {
      margin: 4px 0;
      font-size: 0.88rem;
    }
    .btn-container {
      text-align: center;
      margin: 30px 0;
    }
    .btn-primary {
      display: inline-block;
      background-color: #e97926;
      color: #ffffff !important;
      padding: 13px 28px;
      text-decoration: none;
      font-weight: 700;
      font-size: 0.95rem;
      border-radius: 6px;
      box-shadow: 0 2px 4px rgba(233, 121, 38, 0.25);
    }
    .expiry-note {
      font-size: 0.82rem;
      color: #64748b;
      margin-top: 24px;
      padding-top: 16px;
      border-top: 1px solid #f1f5f9;
    }
    .email-footer {
      background-color: #f8fafc;
      padding: 16px 24px;
      border-top: 1px solid #e2e8f0;
      font-size: 0.78rem;
      color: #64748b;
      text-align: center;
    }
  </style>
</head>
<body>
  <div class="email-container">
    <div class="email-header">
      <h1>TheTechCraft Business Profile</h1>
      <p>Secure Account Onboarding & Activation</p>
    </div>

    <div class="email-body">
      <p class="welcome-text">Dear <strong>{{ $recipientName }}</strong>,</p>

      <p>
        Your application to join TheTechCraft as a <strong>{{ $categoryLabel }}</strong> has been approved!
      </p>

      <p>
        We are pleased to invite you to activate your account. Use the button below to set your password and access the resources available to your account:
      </p>

      <div class="btn-container">
        <a href="{{ $acceptUrl }}" class="btn-primary" target="_blank" rel="noopener noreferrer">
          Accept Invitation & Set Password
        </a>
      </div>

      <div class="info-box">
        <p><strong>Applicant Name:</strong> {{ $recipientName }}</p>
        <p><strong>Account Role:</strong> {{ $categoryLabel }}</p>
        <p><strong>Email Identity:</strong> {{ $invitation->email }}</p>
        <p><strong>Invitation Valid Until:</strong> {{ $expiresAt }}</p>
      </div>

      <p style="font-size: 0.85rem; color: #475569;">
        If you are unable to click the button above, copy and paste this link into your browser:
        <br />
        <span style="word-break: break-all; color: #141a70; font-family: monospace; font-size: 0.8rem;">{{ $acceptUrl }}</span>
      </p>

      <div class="expiry-note">
        <strong>Security Notice:</strong> This single-use invitation is valid for 72 hours. Never forward this email or share your link. TheTechCraft administrators will never ask for your password.
      </div>
    </div>

    <div class="email-footer">
      <p>&copy; {{ date('Y') }} TheTechCraft. All rights reserved.</p>
      <p>For assistance or inquiries, contact our team at <a href="mailto:support@thetechcraft.co.ke" style="color: #141a70;">support@thetechcraft.co.ke</a>.</p>
    </div>
  </div>
</body>
</html>
