@extends('layouts.app')

@section('title', 'Set New Password | TheTechCraft Platform')

@section('content')
<div class="auth-wrapper" style="min-height: calc(100vh - 160px); display: flex; align-items: center; justify-content: center; padding: 2.5rem 1rem;">
  <div class="auth-card" style="max-width: 480px; width: 100%; background: #ffffff; border-radius: 14px; border: 1px solid #e2e8f0; padding: 2.5rem; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.08);">
    <div class="auth-card__header" style="text-align: center; margin-bottom: 2rem;">
      <h1 class="auth-title" style="font-size: 1.5rem; font-weight: 800; color: var(--navy-primary); margin: 0 0 0.5rem 0;">
        Create New Password
      </h1>
      <p class="auth-subtitle" style="font-size: 0.9rem; color: #64748b; margin: 0;">
        Enter and confirm your new secure password below to restore access.
      </p>
    </div>

    @if ($errors->any())
      <div class="alert alert--danger" style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 0.85rem 1rem; color: #991b1b; font-size: 0.88rem; margin-bottom: 1.5rem;">
        {{ $errors->first() }}
      </div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" class="auth-form">
      @csrf
      <input type="hidden" name="token" value="{{ $token }}">

      <div class="form-group" style="margin-bottom: 1.25rem;">
        <label for="email" class="form-label" style="display: block; font-size: 0.82rem; font-weight: 600; color: #334155; margin-bottom: 0.35rem;">
          Account Email Address <span class="required-indicator" style="color: #ef4444;">*</span>
        </label>
        <input
          type="email"
          id="email"
          name="email"
          value="{{ old('email', $email) }}"
          required
          class="form-input"
          style="width: 100%; height: 42px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 0.85rem; font-size: 0.9rem;"
        />
      </div>

      <div class="form-group" style="margin-bottom: 1.25rem;">
        <label for="password" class="form-label" style="display: block; font-size: 0.82rem; font-weight: 600; color: #334155; margin-bottom: 0.35rem;">
          New Password <span class="required-indicator" style="color: #ef4444;">*</span>
        </label>
        <input
          type="password"
          id="password"
          name="password"
          required
          autocomplete="new-password"
          class="form-input"
          placeholder="Minimum 8 characters"
          style="width: 100%; height: 42px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 0.85rem; font-size: 0.9rem;"
        />
      </div>

      <div class="form-group" style="margin-bottom: 1.75rem;">
        <label for="password_confirmation" class="form-label" style="display: block; font-size: 0.82rem; font-weight: 600; color: #334155; margin-bottom: 0.35rem;">
          Confirm New Password <span class="required-indicator" style="color: #ef4444;">*</span>
        </label>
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

      <button type="submit" class="primary-button" style="width: 100%; height: 44px; display: flex; align-items: center; justify-content: center; font-size: 0.95rem; font-weight: 700; border-radius: 8px; background: var(--orange); color: #ffffff; border: none; cursor: pointer;">
        Reset Password & Sign In
      </button>
    </form>
  </div>
</div>
@endsection
