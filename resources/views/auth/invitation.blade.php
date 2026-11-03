@extends('layouts.app')

@section('title', 'Activate Account | TheTechCraft Platform')

@section('content')
<div class="auth-wrapper">
  <div class="auth-card">
    <div class="auth-card__header">
      <span class="auth-kicker">Account Onboarding</span>
      <h1 class="auth-title">Welcome, {{ $user->name }}</h1>
      <p class="auth-subtitle">Your application as a <strong>{{ $user->role->label() }}</strong> has been approved. Please set your secure password to activate your account.</p>
    </div>

    @if ($errors->any())
      <div class="alert alert--danger" role="alert">
        <ul class="alert-list">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <form method="POST" action="{{ route('invitation.submit', $token) }}" class="auth-form">
      @csrf

      <div class="form-group">
        <label for="email" class="form-label">Email Address</label>
        <input
          type="email"
          id="email"
          value="{{ $user->email }}"
          disabled
          class="form-input form-input--disabled"
        />
      </div>

      <div class="form-group">
        <label for="password" class="form-label">Create Password</label>
        <input
          type="password"
          id="password"
          name="password"
          required
          autocomplete="new-password"
          class="form-input @error('password') form-input--error @enderror"
          placeholder="Minimum 8 characters"
        />
        @error('password')
          <p class="form-error" role="alert">{{ $message }}</p>
        @enderror
      </div>

      <div class="form-group">
        <label for="password_confirmation" class="form-label">Confirm Password</label>
        <input
          type="password"
          id="password_confirmation"
          name="password_confirmation"
          required
          autocomplete="new-password"
          class="form-input"
          placeholder="Repeat password"
        />
      </div>

      <button type="submit" class="primary-button primary-button--full">
        Activate Account & Sign In
      </button>
    </form>
  </div>
</div>
@endsection
