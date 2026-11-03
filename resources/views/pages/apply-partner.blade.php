@extends('layouts.app')

@section('title', 'Become a Business Partner | TheTechCraft')
@section('description', 'Submit an organizational partnership application to TheTechCraft for joint technology ventures and corporate collaboration.')

@section('content')
<div class="page-banner">
  <div class="page-banner__inner">
    <a href="{{ route('network.index') }}" class="back-link">&larr; Back to Network</a>
    <span class="page-kicker">Enterprise Partnership</span>
    <h1 class="page-title">Become a Business Partner</h1>
    <p class="page-description">Partner with TheTechCraft for joint venture software implementations, technology co-delivery, and enterprise consulting.</p>
  </div>
</div>

<section class="content-section">
  <div class="section-inner section-inner--narrow">
    <div class="form-card">
      @if ($errors->any())
        <div class="alert alert--danger" role="alert">
          <ul class="alert-list">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <form method="POST" action="{{ route('network.apply.partner.store') }}" class="application-form">
        @csrf

        <div class="form-group">
          <label for="organization_name" class="form-label">Organization / Business Legal Name <span class="required">*</span></label>
          <input type="text" id="organization_name" name="organization_name" value="{{ old('organization_name') }}" required class="form-input @error('organization_name') form-input--error @enderror" placeholder="e.g. Apex Enterprise Technologies Ltd" />
          @error('organization_name') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div class="form-row form-row--2col">
          <div class="form-group">
            <label for="name" class="form-label">Primary Contact Person <span class="required">*</span></label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required class="form-input" placeholder="e.g. Jane Mutua" />
          </div>

          <div class="form-group">
            <label for="email" class="form-label">Official Corporate Email <span class="required">*</span></label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required class="form-input @error('email') form-input--error @enderror" placeholder="partner@company.com" />
            @error('email') <p class="form-error">{{ $message }}</p> @enderror
          </div>
        </div>

        <div class="form-row form-row--2col">
          <div class="form-group">
            <label for="phone" class="form-label">Contact Phone</label>
            <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" class="form-input" placeholder="+254 700 000 000" />
          </div>

          <div class="form-group">
            <label for="website_or_portfolio" class="form-label">Corporate Website URL</label>
            <input type="url" id="website_or_portfolio" name="website_or_portfolio" value="{{ old('website_or_portfolio') }}" class="form-input" placeholder="https://company.com" />
          </div>
        </div>

        <div class="form-group">
          <label for="skills_or_services" class="form-label">Business Domain & Partnership Capabilities <span class="required">*</span></label>
          <textarea id="skills_or_services" name="skills_or_services" rows="3" required class="form-input @error('skills_or_services') form-input--error @enderror" placeholder="Describe your industry domain, client portfolio focus, or software products.">{{ old('skills_or_services') }}</textarea>
          @error('skills_or_services') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div class="form-group">
          <label for="message" class="form-label">Partnership Proposal & Scope <span class="required">*</span></label>
          <textarea id="message" name="message" rows="5" required class="form-input @error('message') form-input--error @enderror" placeholder="Outline how your organization wishes to collaborate with TheTechCraft.">{{ old('message') }}</textarea>
          @error('message') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div class="form-footer">
          <button type="submit" class="primary-button primary-button--cta">
            Submit Partnership Application
          </button>
        </div>
      </form>
    </div>
  </div>
</section>
@endsection
