@extends('layouts.app')

@section('title', 'Forgot Password | TheTechCraft Platform')

@section('content')
<div class="auth-wrapper" style="min-height: calc(100vh - 160px); display: flex; align-items: center; justify-content: center; padding: 2.5rem 1rem;">
  <div class="auth-card" style="max-width: 480px; width: 100%; background: #ffffff; border-radius: 14px; border: 1px solid #e2e8f0; padding: 2.5rem; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.08);">
    <div class="auth-card__header" style="text-align: center; margin-bottom: 2rem;">
      <h1 class="auth-title" style="font-size: 1.5rem; font-weight: 800; color: var(--navy-primary); margin: 0 0 0.5rem 0;">
        Reset Your Password
      </h1>
      <p class="auth-subtitle" style="font-size: 0.9rem; color: #64748b; margin: 0;">
        Enter your registered email address and we will send you a secure link to reset your account password.
      </p>
    </div>

    @if (session('status'))
      <div class="alert alert--success" style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 8px; padding: 0.85rem 1rem; color: #065f46; font-size: 0.88rem; margin-bottom: 1.5rem;">
        {{ session('status') }}
      </div>
    @endif

    @if ($errors->any())
      <div class="alert alert--danger" style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 0.85rem 1rem; color: #991b1b; font-size: 0.88rem; margin-bottom: 1.5rem;">
        {{ $errors->first() }}
      </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="auth-form">
      @csrf

      <div class="form-group" style="margin-bottom: 1.5rem;">
        <label for="email" class="form-label" style="display: block; font-size: 0.82rem; font-weight: 600; color: #334155; margin-bottom: 0.35rem;">
          Account Email Address <span class="required-indicator" style="color: #ef4444;">*</span>
        </label>
        <input
          type="email"
          id="email"
          name="email"
          value="{{ old('email') }}"
          required
          autofocus
          class="form-input"
          placeholder="name@thetechcraft.co.ke"
          style="width: 100%; height: 42px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 0.85rem; font-size: 0.9rem;"
        />
      </div>

      <button type="submit" class="primary-button" style="width: 100%; height: 44px; display: flex; align-items: center; justify-content: center; font-size: 0.95rem; font-weight: 700; border-radius: 8px; background: var(--orange); color: #ffffff; border: none; cursor: pointer; margin-bottom: 1.25rem;">
        Send Password Reset Link
      </button>

      <div style="text-align: center;">
        <a href="{{ route('login') }}" style="font-size: 0.85rem; color: var(--navy-primary); text-decoration: none; font-weight: 600;">
          &larr; Back to Sign In
        </a>
      </div>
    </form>
  </div>
</div>
@endsection
