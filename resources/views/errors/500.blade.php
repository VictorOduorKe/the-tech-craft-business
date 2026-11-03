@extends('layouts.app')

@section('title', '500 - Service Temporarily Unavailable | TheTechCraft')
@section('description', 'The service is temporarily unavailable. Our engineering team has been notified and is working to restore connectivity.')

@section('content')
<section class="section" style="min-height: 60vh; display: flex; align-items: center; justify-content: center; padding: 4rem 1rem;">
  <div style="max-width: 640px; width: 100%; text-align: center; background: #ffffff; border: 1px solid rgba(20, 26, 112, 0.12); border-radius: 20px; padding: 3rem 2rem; box-shadow: 0 20px 40px rgba(20, 26, 112, 0.08);">
    <div style="display: inline-flex; align-items: center; justify-content: center; width: 72px; height: 72px; border-radius: 50%; background: rgba(211, 84, 0, 0.1); color: #D35400; margin-bottom: 1.5rem;">
      <svg class="ui-icon icon--xl" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
        <circle cx="12" cy="12" r="10"></circle>
        <line x1="12" y1="8" x2="12" y2="12"></line>
        <line x1="12" y1="16" x2="12.01" y2="16"></line>
      </svg>
    </div>
    
    <div style="font-size: 0.85rem; font-weight: 700; letter-spacing: 0.1em; text-transform: uppercase; color: #D35400; margin-bottom: 0.75rem;">
      HTTP 500 — System Notice
    </div>
    
    <h1 style="font-family: 'Montserrat', sans-serif; font-size: 2rem; font-weight: 800; color: #141A70; margin-bottom: 1rem; line-height: 1.25;">
      {{ $errorTitle ?? 'Temporary Service Disruption' }}
    </h1>
    
    <p style="font-family: 'Manrope', sans-serif; font-size: 1.05rem; color: #4A5568; line-height: 1.6; margin-bottom: 2rem;">
      {{ $errorMessage ?? 'We are currently experiencing a temporary database or system service interruption. Our engineering team has been alerted and is restoring full connectivity. Please refresh the page or return shortly.' }}
    </p>

    <div style="display: flex; flex-wrap: wrap; gap: 1rem; justify-content: center; margin-bottom: 2rem;">
      <a href="{{ url('/') }}" class="hero-cta" style="text-decoration: none; display: inline-flex; align-items: center; justify-content: center; padding: 0.8rem 1.8rem; border-radius: 999px; background: #141A70; color: #ffffff; font-weight: 600; font-size: 0.95rem; box-shadow: 0 8px 18px rgba(20, 26, 112, 0.25);">
        Return to Home
      </a>
      <button onclick="window.location.reload()" style="cursor: pointer; display: inline-flex; align-items: center; justify-content: center; padding: 0.8rem 1.8rem; border-radius: 999px; background: transparent; color: #141A70; border: 2px solid #141A70; font-weight: 600; font-size: 0.95rem;">
        Reload Page
      </button>
    </div>

    <div style="border-top: 1px solid rgba(20, 26, 112, 0.08); padding-top: 1.25rem; font-size: 0.875rem; color: #718096;">
      Need urgent support? Contact our technical team at
      <a href="mailto:{{ config('mail.from.address', 'info@thetechcraft.co.ke') }}" style="color: #141A70; font-weight: 600; text-decoration: underline;">
        {{ config('mail.from.address', 'info@thetechcraft.co.ke') }}
      </a>
    </div>
  </div>
</section>
@endsection

