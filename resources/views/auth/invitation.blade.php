@extends('layouts.app')

@section('title', 'Activate Account | TheTechCraft Platform')

@section('content')
<div class="auth-wrapper" style="min-height: calc(100vh - 160px); display: flex; align-items: center; justify-content: center; padding: 2.5rem 1rem;">
  <div class="auth-card" style="max-width: 520px; width: 100%; background: #ffffff; border-radius: 14px; border: 1px solid #e2e8f0; padding: 2.5rem; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.08);">
    <div class="auth-card__header" style="text-align: center; margin-bottom: 2rem;">
      <span class="auth-kicker" style="display: inline-block; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: var(--orange); background: rgba(233, 121, 38, 0.1); padding: 0.3rem 0.75rem; border-radius: 999px; margin-bottom: 0.75rem;">
        Account Onboarding
      </span>
      <h1 class="auth-title" style="font-size: 1.65rem; font-weight: 800; color: var(--navy-primary); margin: 0 0 0.5rem 0;">
        Welcome, {{ $user->name }}
      </h1>
      <p class="auth-subtitle" style="font-size: 0.92rem; color: #64748b; margin: 0; line-height: 1.5;">
        Your application as a <strong>{{ $invitation ? $invitation->categoryLabel() : ($user->role ? $user->role->label() : 'Member') }}</strong> has been approved. Set your secure password below to activate your account.
      </p>
    </div>

    @if ($errors->any())
      <div class="alert alert--danger" role="alert" style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 1rem; margin-bottom: 1.5rem; color: #991b1b; font-size: 0.88rem;">
        <ul class="alert-list" style="margin: 0; padding-left: 1.25rem;">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <form method="POST" action="{{ route('invitation.submit', $token) }}" class="auth-form" id="invitation-activation-form">
      @csrf

      <div class="form-group" style="margin-bottom: 1.25rem;">
        <label for="email" class="form-label" style="display: block; font-size: 0.82rem; font-weight: 600; color: #334155; margin-bottom: 0.35rem;">
          Verified Email Address
        </label>
        <input
          type="email"
          id="email"
          value="{{ $user->email }}"
          disabled
          class="form-input form-input--disabled"
          style="width: 100%; height: 42px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 0.85rem; font-size: 0.9rem; background: #f8fafc; color: #64748b; cursor: not-allowed;"
        />
        <span style="display: block; font-size: 0.75rem; color: #94a3b8; margin-top: 0.25rem;">
          Your account identity is bound to this approved email address and cannot be changed.
        </span>
      </div>

      <div class="form-group" style="margin-bottom: 1.25rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
          <label for="password" class="form-label" style="font-size: 0.82rem; font-weight: 600; color: #334155;">
            Create Password <span class="required-indicator" style="color: #ef4444;">*</span>
          </label>
          <button type="button" class="btn-toggle-pwd" data-target="password" style="background: none; border: none; font-size: 0.78rem; color: #64748b; cursor: pointer; padding: 0;">
            Show Password
          </button>
        </div>
        <input
          type="password"
          id="password"
          name="password"
          required
          autocomplete="new-password"
          class="form-input @error('password') form-input--error @enderror"
          placeholder="At least 8 characters"
          style="width: 100%; height: 42px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 0.85rem; font-size: 0.9rem;"
        />
        @error('password')
          <p class="form-error" role="alert" style="font-size: 0.78rem; color: #dc2626; margin: 0.35rem 0 0 0;">{{ $message }}</p>
        @enderror
      </div>

      <div class="form-group" style="margin-bottom: 1.5rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
          <label for="password_confirmation" class="form-label" style="font-size: 0.82rem; font-weight: 600; color: #334155;">
            Confirm Password <span class="required-indicator" style="color: #ef4444;">*</span>
          </label>
          <button type="button" class="btn-toggle-pwd" data-target="password_confirmation" style="background: none; border: none; font-size: 0.78rem; color: #64748b; cursor: pointer; padding: 0;">
            Show Password
          </button>
        </div>
        <input
          type="password"
          id="password_confirmation"
          name="password_confirmation"
          required
          autocomplete="new-password"
          class="form-input"
          placeholder="Repeat password"
          style="width: 100%; height: 42px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 0.85rem; font-size: 0.9rem;"
        />
      </div>

      <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.85rem 1rem; margin-bottom: 1.75rem; font-size: 0.78rem; color: #64748b;">
        <div style="font-weight: 600; color: #334155; margin-bottom: 0.35rem;">Password Requirements:</div>
        <ul style="margin: 0; padding-left: 1.25rem;">
          <li>Minimum 8 characters</li>
          <li>Must match confirmation exactly</li>
          <li>Never share your credentials with anyone</li>
        </ul>
      </div>

      <button type="submit" class="primary-button primary-button--full" style="width: 100%; height: 44px; display: flex; align-items: center; justify-content: center; font-size: 0.95rem; font-weight: 700; border-radius: 8px; background: var(--orange); color: #ffffff; border: none; cursor: pointer;">
        Activate Account & Sign In
      </button>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.btn-toggle-pwd').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const targetId = this.dataset.target;
      const input = document.getElementById(targetId);
      if (!input) return;

      if (input.type === 'password') {
        input.type = 'text';
        this.textContent = 'Hide Password';
      } else {
        input.type = 'password';
        this.textContent = 'Show Password';
      }
    });
  });
});
</script>
@endsection
