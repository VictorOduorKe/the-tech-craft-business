<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>Account Suspended</title>
  <style>
    body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; line-height: 1.6; color: #1e293b; background-color: #f8fafc; margin: 0; padding: 24px; }
    .email-container { max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; }
    .email-header { background: #991b1b; color: #ffffff; padding: 20px 24px; border-bottom: 3px solid #dc2626; }
    .email-body { padding: 24px; }
    .reason-box { background: #fef2f2; border: 1px solid #fee2e2; border-left: 4px solid #dc2626; padding: 14px 18px; border-radius: 0 6px 6px 0; margin: 16px 0; color: #991b1b; }
    .email-footer { background: #f8fafc; padding: 16px 24px; border-top: 1px solid #e2e8f0; font-size: 0.8rem; color: #64748b; text-align: center; }
  </style>
</head>
<body>
  <div class="email-container">
    <div class="email-header">
      <h2 style="margin: 0; font-size: 1.25rem;">Account Status Notice</h2>
    </div>
    <div class="email-body">
      <p>Hello <strong>{{ $user->name }}</strong>,</p>
      <p>This is to inform you that your TheTechCraft account associated with <strong>{{ $user->email }}</strong> has been blocked by system administration.</p>
      <div class="reason-box">
        <strong>Reason for Action:</strong>
        <p style="margin: 4px 0 0 0;">{{ $reason }}</p>
      </div>
      <p>While blocked, all active sessions have been terminated and you will not be able to authenticate or access platform resources.</p>
      <p>If you believe this action was taken in error or require further clarification, please contact platform administration at <a href="mailto:support@thetechcraft.co.ke" style="color: #141a70;">support@thetechcraft.co.ke</a>.</p>
    </div>
    <div class="email-footer">
      <p>&copy; {{ date('Y') }} TheTechCraft. All rights reserved.</p>
    </div>
  </div>
</body>
</html>
