<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>Account Restored</title>
  <style>
    body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; line-height: 1.6; color: #1e293b; background-color: #f8fafc; margin: 0; padding: 24px; }
    .email-container { max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; }
    .email-header { background: #065f46; color: #ffffff; padding: 20px 24px; border-bottom: 3px solid #10b981; }
    .email-body { padding: 24px; }
    .btn-primary { display: inline-block; background-color: #10b981; color: #ffffff !important; padding: 12px 24px; text-decoration: none; font-weight: 700; border-radius: 6px; }
    .email-footer { background: #f8fafc; padding: 16px 24px; border-top: 1px solid #e2e8f0; font-size: 0.8rem; color: #64748b; text-align: center; }
  </style>
</head>
<body>
  <div class="email-container">
    <div class="email-header">
      <h2 style="margin: 0; font-size: 1.25rem;">Account Access Restored</h2>
    </div>
    <div class="email-body">
      <p>Hello <strong>{{ $user->name }}</strong>,</p>
      <p>Good news! Your TheTechCraft account associated with <strong>{{ $user->email }}</strong> has been restored and unblocked by system administration.</p>
      <p>You can now sign in using your existing credentials:</p>
      <div style="text-align: center; margin: 25px 0;">
        <a href="{{ $loginUrl }}" class="btn-primary" target="_blank">Sign In to TheTechCraft</a>
      </div>
      <p>If you experience any difficulties or need to reset your password, please use the password reset link on the login page.</p>
    </div>
    <div class="email-footer">
      <p>&copy; {{ date('Y') }} TheTechCraft. All rights reserved.</p>
    </div>
  </div>
</body>
</html>
