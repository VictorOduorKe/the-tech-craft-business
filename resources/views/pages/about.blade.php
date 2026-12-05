@extends('layouts.app')

@section('title', 'About Us | TheTechCraft')
@section('description', 'Learn about TheTechCraft, our business philosophy, independent technology agency model, and hybrid collaboration network.')

@section('content')
<div class="page-banner">
  <div class="page-banner__inner">
    <span class="page-kicker">About TheTechCraft</span>
    <h1 class="page-title">Practical Engineering Built for Business Impact</h1>
    <p class="page-description">Connecting professional software delivery, institutional discipline, and collaborative technical execution.</p>
  </div>
</div>

<section class="content-section">
  <div class="section-inner section-inner--split">
    <div>
      <p class="section-kicker">Our Business Model</p>
      <h2>A Hybrid Technology Agency & Collaboration Network</h2>
    </div>
    <div>
      <p class="section-intro">
        TheTechCraft operates as an independent technology solutions business. We are not an open, uncontrolled freelance marketplace.
      </p>
      <p class="section-subtext">
        Instead, TheTechCraft maintains complete ownership of the client relationship, quality standards, and delivery milestones. We assemble vetted, approved technical collaborators and institutional business partners around explicitly defined project scopes.
      </p>
    </div>
  </div>
</section>

<section class="content-section content-section--muted">
  <div class="section-inner">
    <div class="values-grid">
      <div class="value-card">
        <div class="value-card__icon-wrap">
          <x-icon name="security" class="value-icon" />
        </div>
        <h3>Engineering Discipline</h3>
        <p>We prioritize correct, secure, and maintainable software over short-lived trends. Every solution is grounded in clean architecture and automated testing.</p>
      </div>

      <div class="value-card">
        <div class="value-card__icon-wrap">
          <x-icon name="handshake" class="value-icon" />
        </div>
        <h3>Accountable Partnership</h3>
        <p>Clients work with a dedicated technical partner that takes responsibility for project success, transparent communication, and long-term sustainability.</p>
      </div>

      <div class="value-card">
        <div class="value-card__icon-wrap">
          <x-icon name="groups" class="value-icon" />
        </div>
        <h3>Vetted Technical Talent</h3>
        <p>We believe in collective intelligence. Our network brings together senior engineers, systems architects, and infrastructure specialists for high-impact project delivery.</p>
      </div>
    </div>
  </div>
</section>

@if ($founders->isNotEmpty())
<section class="content-section" id="founders-leadership">
  <div class="section-inner">
    <div style="text-align: center; max-width: 760px; margin: 0 auto 2.5rem auto;">
      <p class="section-kicker">Leadership & Vision</p>
      <h2>Meet the People Behind TheTechCraft</h2>
      <p class="section-intro" style="margin-top: 0.5rem; color: #475569;">
        The people bringing ideas, technical expertise and practical solutions together to build TheTechCraft.
      </p>
    </div>

    <div class="founders-grid">
      @foreach ($founders as $founder)
        <div class="founder-card">
          <div class="founder-card__header">
            @if ($founder->image_url)
              <img src="{{ $founder->image_url }}" alt="{{ $founder->name }}" class="founder-card__avatar" width="84" height="84" loading="lazy" decoding="async" />
            @else
              <div class="founder-card__avatar-fallback" aria-label="{{ $founder->name }}">
                {{ $founder->initials }}
              </div>
            @endif
            <div class="founder-card__meta">
              <h3 class="founder-card__name">{{ $founder->name }}</h3>
              <p class="founder-card__role">{{ $founder->role }}</p>
              <div class="founder-phone">
                <strong>Telephone</strong>
                <p><a href="tel:{{ preg_replace('/[^\d+]/', '', $founder['phone']) }}">{{ $founder['phone'] }}</a></p>
              </div>
            </div>
          </div>

          <p class="founder-card__bio">{{ $founder->short_description }}</p>

          @if ($founder->socialLinks->isNotEmpty())
            <div class="founder-card__socials">
              @foreach ($founder->socialLinks as $social)
                <a href="{{ $social->profile_url }}" target="_blank" rel="noopener noreferrer" class="founder-card__social-link" title="{{ $social->accessible_label ?: ($founder->name . ' on ' . $social->platform_name) }}" aria-label="{{ $social->accessible_label ?: ($founder->name . ' on ' . $social->platform_name) }}">
                  <x-icon name="{{ $social->icon_identifier ?: 'link' }}" class="icon-md" />
                </a>
              @endforeach
            </div>
          @endif

          @if ($founder->portfolioLinks->isNotEmpty())
            <div class="founder-card__portfolios">
              <span class="founder-card__portfolio-title">Featured Work & Portfolios</span>
              @foreach ($founder->portfolioLinks as $portfolio)
                <div>
                  <a href="{{ $portfolio->url }}" target="_blank" rel="noopener noreferrer" class="founder-card__portfolio-link">
                    <x-icon name="open_in_new" class="icon-sm" />
                    <span>{{ $portfolio->title }}</span>
                  </a>
                  @if ($portfolio->description)
                    <p class="founder-card__portfolio-desc">{{ $portfolio->description }}</p>
                  @endif
                </div>
              @endforeach
            </div>
          @endif
        </div>
      @endforeach
    </div>
  </div>
</section>
@endif

<section class="content-section">
  <div class="section-inner section-inner--split">
    <div>
      <p class="section-kicker">Leadership & Operations</p>
      <h2>Rooted in African Technology Innovation</h2>
    </div>
    <div>
      <p>
        Headquartered in Mombasa, Kenya, TheTechCraft serves local, regional, and international organizations seeking dependable technology partners.
      </p>
      <dl class="contact-details-list">
        @if (!empty($settings['address']))
          <div>
            <dt>Location</dt>
            <dd>{{ $settings['address'] }}</dd>
          </div>
        @endif
        @if (!empty($settings['office_hours']))
          <div>
            <dt>Working Hours</dt>
            <dd>{{ $settings['office_hours'] }}</dd>
          </div>
        @endif
        @if (!empty($settings['email']) || !empty($settings['phone']))
          <div>
            <dt>Direct Contact</dt>
            <dd>
              @if (!empty($settings['email']))
                <a href="mailto:{{ $settings['email'] }}">{{ $settings['email'] }}</a>
              @endif
              @if (!empty($settings['email']) && !empty($settings['phone'])) &bull; @endif
              @if (!empty($settings['phone']))
                <a href="tel:{{ preg_replace('/[^\d+]/', '', $settings['phone']) }}">{{ $settings['phone'] }}</a>
              @endif
            </dd>
          </div>
        @endif
      </dl>
    </div>
  </div>
</section>
@endsection
