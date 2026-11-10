<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>Reset Your Password</title>
  <style>
    body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; line-height: 1.6; color: #1e293b; background-color: #f8fafc; margin: 0; padding: 24px; }
    .email-container { max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; }
    .email-header { background: #141a70; color: #ffffff; padding: 20px 24px; border-bottom: 3px solid #e97926; }
    .email-body { padding: 24px; }
    .btn-primary { display: inline-block; background-color: #e97926; color: #ffffff !important; padding: 12px 24px; text-decoration: none; font-weight: 700; border-radius: 6px; }
    .expiry-note { font-size: 0.8rem; color: #64748b; margin-top: 24px; padding-top: 14px; border-top: 1px solid #f1f5f9; }
    .email-footer { background: #f8fafc; padding: 16px 24px; border-top: 1px solid #e2e8f0; font-size: 0.8rem; color: #64748b; text-align: center; }
  </style>
</head>
<body>
  <div class="email-container">
    <div class="email-header">
      <h2 style="margin: 0; font-size: 1.25rem;">Password Reset Request</h2>
    </div>
    <div class="email-body">
      <p>Hello <strong>{{ $user->name }}</strong>,</p>
      <p>A password reset has been initiated for your TheTechCraft account. Please click the button below to choose a new password:</p>
      <div style="text-align: center; margin: 25px 0;">
        <a href="{{ $resetUrl }}" class="btn-primary" target="_blank">Reset Password</a>
      </div>
      <p style="font-size: 0.85rem; color: #64748b;">
        If you have trouble with the button, copy and paste this URL into your browser:
        <br />
        <span style="word-break: break-all; color: #141a70; font-family: monospace;">{{ $resetUrl }}</span>
      </p>
      <div class="expiry-note">
        This link is single-use and will expire in {{ $expiresMinutes }} minutes. If you did not expect this reset, please contact platform administration immediately.
      </div>
    </div>
    <div class="email-footer">
      <p>&copy; {{ date('Y') }} TheTechCraft. All rights reserved.</p>
    </div>
  </div>
</body>
</html>
