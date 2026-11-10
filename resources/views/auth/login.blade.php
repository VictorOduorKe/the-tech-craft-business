@extends('layouts.app')

@section('title', 'Sign In | TheTechCraft Platform')
@section('description', 'Access your TheTechCraft management dashboard, collaborator portal, or business partner account.')

@section('content')
<div class="auth-wrapper">
  <div class="auth-card">
    <div class="auth-card__header">
      <span class="auth-kicker">Secure Access</span>
      <h1 class="auth-title">Sign In to TheTechCraft</h1>
      <p class="auth-subtitle">Select and authenticate to access your authorized administrative or partner portal.</p>
    </div>

    @if (session('status'))
      <div class="alert alert--success" role="alert">
        {{ session('status') }}
      </div>
    @endif

    @if ($errors->any())
      <div class="alert alert--danger" role="alert">
        <ul class="alert-list">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <form method="POST" action="{{ route('login.submit') }}" class="auth-form" novalidate>
      @csrf

      <div class="form-group">
        <label for="email" class="form-label">Email Address</label>
        <input
          type="email"
          id="email"
          name="email"
          value="{{ old('email') }}"
          required
          autofocus
          autocomplete="email"
          class="form-input @error('email') form-input--error @enderror"
          placeholder="name@thetechcraft.co.ke"
        />
        @error('email')
          <p class="form-error" role="alert">{{ $message }}</p>
        @enderror
      </div>

      <div class="form-group">
        <label for="password" class="form-label">Password</label>
        <input
          type="password"
          id="password"
          name="password"
          required
          autocomplete="current-password"
          class="form-input @error('password') form-input--error @enderror"
          placeholder="••••••••••••"
        />
        @error('password')
          <p class="form-error" role="alert">{{ $message }}</p>
        @enderror
      </div>

      <div class="form-row form-row--between" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
        <label class="checkbox-label" style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; cursor: pointer;">
          <input type="checkbox" name="remember" class="form-checkbox" />
          <span>Remember this session</span>
        </label>
        <a href="{{ route('password.request') }}" style="font-size: 0.82rem; color: var(--navy-primary); text-decoration: none; font-weight: 600;">
          Forgot password?
        </a>
      </div>

      <button type="submit" class="primary-button primary-button--full">
        Sign In
      </button>
    </form>

    <div class="auth-card__footer">
      <p>Need access? <a href="{{ route('home') }}#contact">Inquire about partnership</a> or <a href="{{ route('home') }}#network">apply to join our network</a>.</p>
    </div>
  </div>
</div>
@endsection
