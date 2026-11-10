@extends('layouts.app')

@section('title', 'Become a Technical Collaborator | TheTechCraft')
@section('description', 'Submit an application to join TheTechCraft technical collaborator network. Approved collaborators are invited to deliver client projects.')

@section('content')
<div class="page-banner">
  <div class="page-banner__inner">
    <a href="{{ route('network.index') }}" class="back-link">&larr; Back to Network</a>
    <span class="page-kicker">Network Application</span>
    <h1 class="page-title">Apply as a Technical Collaborator</h1>
    <p class="page-description">Collaborate on curated client systems, backend engineering, cloud migrations, and digital platforms. Applications are reviewed manually by administration.</p>
  </div>
</div>

<section class="content-section">
  <div class="section-inner section-inner--narrow">
    @if ($isOpen ?? false)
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

        <form method="POST" action="{{ route('network.apply.collaborator.store') }}" enctype="multipart/form-data" class="application-form">
          @csrf

          <div class="form-group">
            <label for="name" class="form-label">Full Name <span class="required">*</span></label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required class="form-input @error('name') form-input--error @enderror" placeholder="e.g. Alex Mwangi" />
            @error('name') <p class="form-error">{{ $message }}</p> @enderror
          </div>

          <div class="form-row form-row--2col">
            <div class="form-group">
              <label for="email" class="form-label">Email Address <span class="required">*</span></label>
              <input type="email" id="email" name="email" value="{{ old('email') }}" required class="form-input @error('email') form-input--error @enderror" placeholder="name@domain.com" />
              @error('email') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="form-group">
              <label for="phone" class="form-label">Phone Number</label>
              <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" class="form-input" placeholder="+254 700 000 000" />
            </div>
          </div>

          <div class="form-group">
            <label for="website_or_portfolio" class="form-label">Portfolio, GitHub, or LinkedIn URL</label>
            <input type="url" id="website_or_portfolio" name="website_or_portfolio" value="{{ old('website_or_portfolio') }}" class="form-input" placeholder="https://github.com/yourhandle" />
          </div>

          <div class="form-group">
            <label for="skills_or_services" class="form-label">Primary Technical Skills & Stack <span class="required">*</span></label>
            <textarea id="skills_or_services" name="skills_or_services" rows="3" required class="form-input @error('skills_or_services') form-input--error @enderror" placeholder="e.g. PHP / Laravel, MySQL, Linux System Administration, Docker, REST APIs">{{ old('skills_or_services') }}</textarea>
            @error('skills_or_services') <p class="form-error">{{ $message }}</p> @enderror
          </div>

          <div class="form-group">
            <label for="message" class="form-label">Professional Background & Project Experience <span class="required">*</span></label>
            <textarea id="message" name="message" rows="5" required class="form-input @error('message') form-input--error @enderror" placeholder="Tell us about the systems you have built, your engineering background, and your availability.">{{ old('message') }}</textarea>
            @error('message') <p class="form-error">{{ $message }}</p> @enderror
          </div>

          <div class="form-group">
            <x-file-upload
              id="resume"
              name="resume"
              label="Upload CV / Resume"
              subhint="PDF or Word (max 10MB)"
              accept=".pdf,.doc,.docx"
            />
          </div>

          <div class="form-footer">
            <button type="submit" class="primary-button primary-button--cta">
              Submit Application
            </button>
            <p class="form-privacy-note">Applications are held in strict confidence and reviewed solely by TheTechCraft operations.</p>
          </div>
        </form>
      </div>
    @else
      <div class="empty-state-box collaboration-closed-box" style="padding: 48px 32px; text-align: center; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
        <div style="display: inline-flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 50%; background: #fef3c7; color: #d97706; margin-bottom: 20px;">
          <x-icon name="lock" class="system-icon system-icon--large" />
        </div>

        @if (($status ?? 'CLOSED') === 'CAPACITY REACHED')
          <h2 style="font-size: 1.5rem; font-weight: 700; color: #0f172a; margin-bottom: 12px;">Collaboration Capacity Reached</h2>
          <p style="font-size: 1.05rem; line-height: 1.7; color: #475569; max-width: 580px; margin: 0 auto 24px;">
            Thank you for your interest in collaborating with TheTechCraft. We have currently reached our collaboration capacity and are no longer accepting applications.
          </p>
        @else
          <h2 style="font-size: 1.5rem; font-weight: 700; color: #0f172a; margin-bottom: 12px;">Applications Currently Closed</h2>
          <p style="font-size: 1.05rem; line-height: 1.7; color: #475569; max-width: 580px; margin: 0 auto 24px;">
            Collaboration applications are currently closed.<br /><br />
            We are not accepting new collaboration applications at this time. Please check back when the next opportunity becomes available.
          </p>
        @endif

        <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
          <a href="{{ route('network.index') }}" class="primary-button">View Collaborator Network</a>
          <a href="{{ route('contact') }}" class="secondary-button">Contact Our Team</a>
        </div>
      </div>
    @endif
  </div>
</section>
@push('scripts')
  <script src="{{ asset('file-upload.js') }}?v={{ file_exists(public_path('file-upload.js')) ? filemtime(public_path('file-upload.js')) : '1.0' }}" defer></script>
@endpush
@endsection
