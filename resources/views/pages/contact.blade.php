@extends('layouts.app')

@section('title', 'Contact & Project Inquiries | TheTechCraft')
@section('description', 'Submit a general message or structured project inquiry to TheTechCraft. Receive a unique tracking reference code upon submission.')

@section('content')
<div class="page-banner">
  <div class="page-banner__inner">
    <span class="page-kicker">Get in Touch</span>
    <h1 class="page-title">Start a Conversation with TheTechCraft</h1>
    <p class="page-description">Whether you have a specific software project or need preliminary technical consultation, submit your inquiry below to connect directly with our engineering team.</p>
  </div>
</div>

<section class="content-section">
  <div class="section-inner section-inner--split">
    <div class="contact-info-panel">
      <h2>Direct Contact Details</h2>
      <p>Our team is based in Nairobi, Kenya and coordinates deliveries across East Africa and international clients.</p>

      <div class="contact-card-list">
        @if (isset($addresses) && $addresses->isNotEmpty())
          @foreach ($addresses as $address)
            <div class="contact-detail-card">
              <x-icon name="location" class="contact-detail-icon" />
              <div>
                <strong>{{ $address->address_label }}@if ($address->is_primary) (HQ) @endif</strong>
                <p>{{ $address->formatted_address }}</p>
                @if ($address->phone)
                  <p style="font-size: 0.85rem; margin-top: 0.25rem;"><a href="tel:{{ preg_replace('/[^\d+]/', '', $address->phone) }}">{{ $address->phone }}</a></p>
                @endif
                @if ($address->email)
                  <p style="font-size: 0.85rem; margin-top: 0.15rem;"><a href="mailto:{{ $address->email }}">{{ $address->email }}</a></p>
                @endif
                @if ($address->map_url)
                  <p style="font-size: 0.82rem; margin-top: 0.35rem;"><a href="{{ $address->map_url }}" target="_blank" rel="noopener noreferrer" style="color: #2563eb;">View on Google Maps &nearr;</a></p>
                @endif
              </div>
            </div>
          @endforeach
        @elseif (!empty($settings['address']))
          <div class="contact-detail-card">
            <x-icon name="location" class="contact-detail-icon" />
            <div>
              <strong>Physical Location</strong>
              <p>{{ $settings['address'] }}</p>
            </div>
          </div>
        @endif

        @if (!empty($settings['email']))
          <div class="contact-detail-card">
            <x-icon name="mail" class="contact-detail-icon" />
            <div>
              <strong>Official Email</strong>
              <p><a href="mailto:{{ $settings['email'] }}">{{ $settings['email'] }}</a></p>
            </div>
          </div>
        @endif

        @if (!empty($settings['phone']))
          <div class="contact-detail-card">
            <x-icon name="phone" class="contact-detail-icon" />
            <div>
              <strong>Telephone</strong>
              <p><a href="tel:{{ preg_replace('/[^\d+]/', '', $settings['phone']) }}">{{ $settings['phone'] }}</a></p>
            </div>
          </div>
        @endif

        @if (!empty($settings['whatsapp']))
          <div class="contact-detail-card">
            <x-icon name="chat" class="contact-detail-icon" />
            <div>
              <strong>WhatsApp Business</strong>
              <p><a href="https://wa.me/{{ preg_replace('/[^\d]/', '', $settings['whatsapp']) }}" target="_blank" rel="noopener noreferrer">{{ $settings['whatsapp'] }}</a></p>
            </div>
          </div>
        @endif

        @if (!empty($settings['hours']))
          <div class="contact-detail-card">
            <x-icon name="support" class="contact-detail-icon" />
            <div>
              <strong>Office Working Hours</strong>
              <p>{{ $settings['hours'] }}</p>
            </div>
          </div>
        @endif

        @if ((!isset($addresses) || $addresses->isEmpty()) && empty($settings['address']) && empty($settings['email']) && empty($settings['phone']) && empty($settings['hours']))
          <div class="contact-detail-card">
            <x-icon name="info" class="contact-detail-icon" />
            <div>
              <strong>Contact Notice</strong>
              <p>Direct contact details will be posted shortly. Please submit the form to reach our engineering team.</p>
            </div>
          </div>
        @endif
      </div>

      <div class="inquiry-lookup-box">
        <h3>Already submitted an inquiry?</h3>
        <p>Check the status and review progress using your unique tracking reference code.</p>
        <a href="{{ route('inquiries.status') }}" class="secondary-button secondary-button--small">Check Inquiry Status &rarr;</a>
      </div>
    </div>

    <div class="contact-form-panel">
      <div class="form-card">
        <h2 class="form-title">Submit an Inquiry</h2>
        <p class="form-subtitle">Choose whether you are sending a general message or requesting a structured project scope.</p>

        @if ($errors->any())
          <div class="alert alert--danger" role="alert">
            <ul class="alert-list">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        <form method="POST" action="{{ route('inquiries.store') }}" enctype="multipart/form-data" class="inquiry-form">
          @csrf

          <div class="form-group">
            <label class="form-label">Inquiry Nature <span class="required">*</span></label>
            <div class="radio-toggle-group">
              <label class="radio-pill">
                <input type="radio" name="type" value="project" {{ old('type', 'project') === 'project' ? 'checked' : '' }} />
                <span>Structured Project Inquiry</span>
              </label>
              <label class="radio-pill">
                <input type="radio" name="type" value="general" {{ old('type') === 'general' ? 'checked' : '' }} />
                <span>General Contact</span>
              </label>
            </div>
          </div>

          <div class="form-row form-row--2col">
            <div class="form-group">
              <label for="name" class="form-label">Your Full Name <span class="required">*</span></label>
              <input type="text" id="name" name="name" value="{{ old('name') }}" required class="form-input @error('name') form-input--error @enderror" placeholder="e.g. Samuel Ochieng" />
              @error('name') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="form-group">
              <label for="email" class="form-label">Email Address <span class="required">*</span></label>
              <input type="email" id="email" name="email" value="{{ old('email') }}" required class="form-input @error('email') form-input--error @enderror" placeholder="name@company.com" />
              @error('email') <p class="form-error">{{ $message }}</p> @enderror
            </div>
          </div>

          <div class="form-row form-row--2col">
            <div class="form-group">
              <label for="phone" class="form-label">Telephone / WhatsApp</label>
              <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" class="form-input" placeholder="+254 700 000 000" />
            </div>

            <div class="form-group">
              <label for="organization" class="form-label">Organization or Business</label>
              <input type="text" id="organization" name="organization" value="{{ old('organization') }}" class="form-input" placeholder="e.g. Apex Holdings" />
            </div>
          </div>

          <div class="form-group">
            <label for="service_id" class="form-label">Requested Solution Domain</label>
            <select id="service_id" name="service_id" class="form-input">
              <option value="">-- Select a Solution (Optional) --</option>
              @foreach ($services as $service)
                <option value="{{ $service->id }}" {{ (old('service_id', request('service')) == $service->id) ? 'selected' : '' }}>
                  {{ $service->name }} ({{ $service->category }})
                </option>
              @endforeach
            </select>
          </div>

          <div class="form-group">
            <label for="description" class="form-label">Message or Project Description <span class="required">*</span></label>
            <textarea id="description" name="description" rows="5" required class="form-input @error('description') form-input--error @enderror" placeholder="Describe the operational challenge, required features, or goals of your inquiry.">{{ old('description') }}</textarea>
            @error('description') <p class="form-error">{{ $message }}</p> @enderror
          </div>

          <div class="form-row form-row--2col">
            <div class="form-group">
              <label for="timeline" class="form-label">Expected Timeline</label>
              <input type="text" id="timeline" name="timeline" value="{{ old('timeline') }}" class="form-input" placeholder="e.g. 1 to 3 months" />
            </div>

            <div class="form-group">
              <label for="budget_range" class="form-label">Estimated Budget Range</label>
              <input type="text" id="budget_range" name="budget_range" value="{{ old('budget_range') }}" class="form-input" placeholder="e.g. KES 500,000 - 1,500,000" />
            </div>
          </div>

          <div class="form-group">
            <x-file-upload
              id="attachment"
              name="attachment"
              label="Supporting Document"
              subhint="PDF, Word, or Image (max 10MB)"
              accept=".pdf,.doc,.docx,.png,.jpg,.webp"
            />
          </div>

          <button type="submit" class="primary-button primary-button--full">
            Submit Inquiry & Get Reference Code
          </button>
        </form>
      </div>
    </div>
  </div>
</section>
@push('scripts')
  <script src="{{ asset('file-upload.js') }}?v={{ file_exists(public_path('file-upload.js')) ? filemtime(public_path('file-upload.js')) : '1.0' }}" defer></script>
@endpush
@endsection
