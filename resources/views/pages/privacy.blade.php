@extends('layouts.app')

@section('title', 'Privacy Policy | TheTechCraft')
@section('description', 'TheTechCraft data protection and privacy policies for clients, collaborators, and partner organizations.')

@section('content')
<div class="page-banner">
  <div class="page-banner__inner">
    <span class="page-kicker">Legal & Governance</span>
    <h1 class="page-title">Privacy Policy</h1>
    <p class="page-description">How TheTechCraft collects, manages, and safeguards organizational and technical information.</p>
  </div>
</div>

<section class="content-section">
  <div class="section-inner section-inner--narrow">
    <article class="prose-content">
      <h2>1. Information We Collect</h2>
      <p>TheTechCraft collects information submitted through project inquiries, collaborator applications, partner registrations, and direct corporate correspondence. This includes names, verified corporate email addresses, phone numbers, organizational details, technical skills, and uploaded documents.</p>

      <h2>2. Use of Information</h2>
      <p>Data provided to TheTechCraft is used strictly to evaluate business inquiries, prepare project proposals, manage collaboration contracts, and administer platform access. We do not sell or lease corporate or personal information to third parties.</p>

      <h2>3. Document & Attachment Protection</h2>
      <p>All private attachments, resumes, project architecture specifications, and non-disclosure agreements uploaded to the platform are stored in non-public server storage and protected behind authenticated, role-authorized download endpoints.</p>

      <h2>4. Data Retention and Security</h2>
      <p>We maintain strict administrative, technical, and physical safeguards against unauthorized access, data alteration, disclosure, or destruction. We employ HTTPS encryption, CSRF protection, and audit logging.</p>

      <h2>5. Contact Us</h2>
      <p>If you have questions regarding this Privacy Policy, please
        @if (!empty($businessSettings['business_email']))
          email <a href="mailto:{{ $businessSettings['business_email'] }}">{{ $businessSettings['business_email'] }}</a>.
        @else
          reach out to our team via our <a href="{{ route('contact') }}">contact form</a>.
        @endif
      </p>
    </article>
  </div>
</section>
@endsection
