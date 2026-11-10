@extends('layouts.app')

@section('title', 'TheTechCraft | Technology Solutions for Modern Businesses')
@section('description', 'Modern technology solutions that help businesses solve challenges, improve operations, and embrace new opportunities.')

@section('head_preload')
  <link
    rel="preload"
    as="image"
    type="image/webp"
    href="{{ asset('assets/images/hero-bg-1280.webp') }}"
    imagesrcset="{{ asset('assets/images/hero-bg-640.webp') }} 640w,
                 {{ asset('assets/images/hero-bg-960.webp') }} 960w,
                 {{ asset('assets/images/hero-bg-1280.webp') }} 1280w,
                 {{ asset('assets/images/hero-bg-1920.webp') }} 1920w"
    imagesizes="(max-width: 640px) 100vw, (max-width: 1024px) 100vw, 55vw"
    fetchpriority="high"
  />
@endsection

@section('content')
  {{-- Hero Section Preserving the Authoritative Design Reference & Curves --}}
  <section class="hero" aria-labelledby="hero-title">
    {{-- Authentic Architectural Building Background on Right --}}
    <div class="hero__bg" aria-hidden="true">
      <picture>
        <source
          type="image/avif"
          srcset="{{ asset('assets/images/hero-bg-640.avif') }} 640w,
                  {{ asset('assets/images/hero-bg-960.avif') }} 960w,
                  {{ asset('assets/images/hero-bg-1280.avif') }} 1280w,
                  {{ asset('assets/images/hero-bg-1920.avif') }} 1920w"
          sizes="(max-width: 640px) 100vw, (max-width: 1024px) 100vw, 55vw"
        />
        <source
          type="image/webp"
          srcset="{{ asset('assets/images/hero-bg-640.webp') }} 640w,
                  {{ asset('assets/images/hero-bg-960.webp') }} 960w,
                  {{ asset('assets/images/hero-bg-1280.webp') }} 1280w,
                  {{ asset('assets/images/hero-bg-1920.webp') }} 1920w"
          sizes="(max-width: 640px) 100vw, (max-width: 1024px) 100vw, 55vw"
        />
        <img
          src="{{ asset('assets/images/hero-bg-1280.webp') }}"
          alt=""
          class="hero__bg-img"
          width="1920"
          height="943"
          fetchpriority="high"
          decoding="async"
        />
      </picture>
    </div>

    {{-- Authoritative Curved Boundary & Accent Swoosh SVGs (Desktop) --}}
    <svg class="hero__curves-svg hero__curves-svg--desktop" viewBox="0 0 1000 600" preserveAspectRatio="none" aria-hidden="true" focusable="false">
      <defs>
        {{-- Deep Navy Surface Gradient --}}
        <linearGradient id="heroNavyPanelGrad" x1="0%" y1="0%" x2="100%" y2="100%">
          <stop offset="0%" stop-color="#141a70" />
          <stop offset="45%" stop-color="#162247" />
          <stop offset="100%" stop-color="#1a274c" />
        </linearGradient>

        {{-- Soft Steel Blue Boundary Rim Gradient --}}
        <linearGradient id="heroRimGrad" x1="0%" y1="0%" x2="100%" y2="100%">
          <stop offset="0%" stop-color="#2844a4" />
          <stop offset="50%" stop-color="#35589c" />
          <stop offset="100%" stop-color="#4d77bf" />
        </linearGradient>
      </defs>

      {{-- 1. Main Left Navy Panel --}}
      <path
        class="hero-svg__panel"
        d="M 0,0 L 616.0,0 C 644.1,115.5 620.5,433.1 359.0,600 L 0,600 Z"
        fill="url(#heroNavyPanelGrad)"
      />

      {{-- 2. Refined Boundary Rim Stroke --}}
      <path
        class="hero-svg__rim"
        d="M 616.0,0 C 644.1,115.5 620.5,433.1 359.0,600"
        fill="none"
        stroke="url(#heroRimGrad)"
        stroke-width="4"
        vector-effect="non-scaling-stroke"
      />

      {{-- 3. Iconic Floating Dark Crescent Ribbon Swoosh in Building Photograph --}}
      <path
        class="hero-svg__swoosh"
        d="M 669.9,150.3 C 683.5,232.2 600.1,504.3 359.4,600 L 359.4,600 C 590.0,500.0 672.0,238.0 659.0,158.0 Z"
        fill="#0b101d"
        opacity="0.96"
      />
    </svg>

    {{-- Authoritative Curved Boundary & Accent Swoosh SVGs (Mobile) --}}
    <svg class="hero__curves-svg hero__curves-svg--mobile" viewBox="0 0 500 700" preserveAspectRatio="none" aria-hidden="true" focusable="false">
      <defs>
        <linearGradient id="heroNavyMob" x1="0%" y1="0%" x2="100%" y2="100%">
          <stop offset="0%" stop-color="#141a70" />
          <stop offset="65%" stop-color="#182346" />
          <stop offset="100%" stop-color="#1b284c" />
        </linearGradient>
      </defs>
      <path d="M 0,0 L 500,0 L 500,430 C 420,500 260,530 0,620 Z" fill="url(#heroNavyMob)" />
      <path d="M 500,430 C 420,500 260,530 0,620" fill="none" stroke="#2844a4" stroke-width="3" vector-effect="non-scaling-stroke" />
      <path d="M 500,390 C 400,470 230,520 40,640 L 30,630 C 220,510 390,460 500,390 Z" fill="#0b101d" opacity="0.95" />
      <path d="M 0,620 C 180,550 340,510 420,460 C 370,500 200,560 0,640 Z" fill="#35589c" opacity="0.7" />
    </svg>

    <div class="hero__content">
      <p class="eyebrow">{{ $settings['eyebrow'] ?? 'Technology Solutions for Modern Businesses' }}</p>
      <h1 id="hero-title">
        {!! nl2br(e($settings['headline'] ?? "We turn business challenges into\npractical technology solutions.")) !!}
      </h1>
      <p class="cta-line">
        <span class="cta-line__label">Let's Build Something </span>
        <span class="cta-line__highlight">That Works.</span>
      </p>
      <div class="hero__actions">
        <a class="primary-button primary-button--cta" href="{{ route('contact') }}">
          {{ $settings['primary_cta'] ?? 'Start a Project' }} <span aria-hidden="true">+</span>
          <span class="visually-hidden"> with TheTechCraft</span>
        </a>
      </div>
    </div>
  </section>

  {{-- Business Introduction & Value Proposition --}}
  <section class="content-section" id="introduction" aria-labelledby="intro-title">
    <div class="section-inner section-inner--split">
      <div>
        <p class="section-kicker">Who We Are</p>
        <h2 id="intro-title">Technology built around your business.</h2>
      </div>
      <div>
        <p class="section-intro">
          TheTechCraft operates as an independent technology solutions business connecting practical digital delivery with professional technical expertise and business collaboration.
        </p>
        <p class="section-subtext">
          We own and coordinate client project relationships end-to-end, assembling vetted technical collaborators and business partners around approved project scopes.
        </p>
      </div>
    </div>
  </section>

  {{-- Featured Solutions Grid --}}
  <section class="content-section content-section--muted" id="solutions" aria-labelledby="solutions-title">
    <div class="section-inner">
      <div class="section-header-block">
        <div>
          <p class="section-kicker">Core Capabilities</p>
          <h2 id="solutions-title">Engineered for real-world enterprise operations.</h2>
        </div>
        <a href="{{ route('solutions.index') }}" class="view-all-link">All Solutions &rarr;</a>
      </div>

      <div class="solution-grid">
        @forelse ($services as $index => $service)
          <article class="solution-card">
            <span class="solution-card__number" aria-hidden="true">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
            <div class="solution-card__icon-wrap">
              <x-icon :name="$service->icon" class="solution-icon" />
            </div>
            <h3>{{ $service->name }}</h3>
            <p>{{ $service->summary }}</p>
            <a href="{{ route('solutions.show', $service->slug) }}" class="card-link">Learn more &rarr;</a>
          </article>
        @empty
          <article class="solution-card">
            <span class="solution-card__number" aria-hidden="true">01</span>
            <h3>Custom Software Engineering</h3>
            <p>Thoughtful software and systems that make everyday business work more effective.</p>
          </article>
        @endforelse
      </div>
    </div>
  </section>

  {{-- Featured Projects Showcase --}}
  <section class="content-section content-section--projects" id="projects" aria-labelledby="projects-title">
    <div class="section-inner">
      <div class="section-header-block">
        <div>
          <p class="section-kicker">Proven Delivery</p>
          <h2 id="projects-title">Selected project case studies.</h2>
        </div>
        <a href="{{ route('projects.index') }}" class="view-all-link" aria-label="View complete project portfolio">
          <span>View Portfolio</span>
          <span aria-hidden="true">&rarr;</span>
        </a>
      </div>

      <div class="project-grid">
        @forelse ($projects as $project)
          <article class="project-card">
            <div class="project-card__media">
              <a href="{{ route('projects.show', $project->slug) }}" aria-label="View {{ $project->name }} case study" tabindex="-1">
                <x-project-image
                  :project="$project"
                  sizes="(max-width: 640px) 100vw, (max-width: 991px) 50vw, 380px"
                  width="800"
                  height="450"
                  class="project-card-img"
                  loading="lazy"
                />
              </a>
            </div>
            <div class="project-card__content">
              @if ($project->industry)
                <span class="project-industry">{{ $project->industry }}</span>
              @endif
              <h3 class="project-title">
                <a href="{{ route('projects.show', $project->slug) }}">{{ $project->name }}</a>
              </h3>
              <p class="project-summary">{{ $project->summary }}</p>
              @if (!empty($project->technologies) && is_array($project->technologies))
                <div class="tag-cloud" aria-label="Key technologies">
                  @foreach (array_slice($project->technologies, 0, 3) as $tech)
                    <span class="tag">{{ $tech }}</span>
                  @endforeach
                </div>
              @endif
              <div class="project-card__footer">
                <a href="{{ route('projects.show', $project->slug) }}" class="card-link" aria-label="View {{ $project->name }} case study">
                  <span>View Case Study</span>
                  <span aria-hidden="true">&rarr;</span>
                </a>
              </div>
            </div>
          </article>
        @empty
          <p class="empty-state">Project case studies are being published.</p>
        @endforelse
      </div>
    </div>
  </section>

  {{-- Our Structured Approach --}}
  <section class="content-section content-section--navy" id="approach" aria-labelledby="approach-title">
    <div class="section-inner">
      <div class="text-center-block">
        <p class="section-kicker section-kicker--orange">Delivery Discipline</p>
        <h2 id="approach-title" class="text-white">From business challenge to delivered solution.</h2>
        <p class="section-intro section-intro--light">
          We combine structured software engineering standards with agile team assembly, ensuring every delivery is accountable, secure, and maintainable.
        </p>
      </div>

      <div class="process-grid">
        <div class="process-step">
          <span class="process-number">01</span>
          <h3 class="process-step-title">Technical Assessment</h3>
          <p>We evaluate your requirements, operational constraints, and architecture to build an accurate delivery scope.</p>
        </div>
        <div class="process-step">
          <span class="process-number">02</span>
          <h3 class="process-step-title">Team Assembly</h3>
          <p>We match vetted technical collaborators and business specialists tailored to your specific technology stack.</p>
        </div>
        <div class="process-step">
          <span class="process-number">03</span>
          <h3 class="process-step-title">Milestone Execution</h3>
          <p>Iterative development with rigorous code reviews, automated security checks, and transparent progress reports.</p>
        </div>
        <div class="process-step">
          <span class="process-number">04</span>
          <h3 class="process-step-title">Handoff & Support</h3>
          <p>Production deployment, infrastructure documentation, staff onboarding, and proactive support SLAs.</p>
        </div>
      </div>
    </div>
  </section>

  {{-- Collaborator & Partner Network Section --}}
  <section class="content-section" id="network" aria-labelledby="network-title">
    <div class="section-inner section-inner--split">
      <div>
        <p class="section-kicker">Collaboration Network</p>
        <h2 id="network-title">Work with TheTechCraft.</h2>
        <p class="section-intro">
          We bring together skilled software engineers, infrastructure specialists, and institutional business partners to deliver exceptional outcomes.
        </p>
      </div>
      <div class="network-cards">
        <div class="network-card">
          <div class="network-card__icon-wrap">
            <x-icon name="groups" class="network-icon" />
          </div>
          <h3>Technical Collaborators</h3>
          <p>Are you an experienced developer, cloud architect, or systems designer? Join our vetted technical roster for project delivery.</p>
          <a href="{{ route('network.apply.collaborator') }}" class="primary-button primary-button--small">
            Apply as Collaborator
          </a>
        </div>

        <div class="network-card">
          <div class="network-card__icon-wrap">
            <x-icon name="handshake" class="network-icon" />
          </div>
          <h3>Business Partners</h3>
          <p>Partner with TheTechCraft for joint technology ventures, corporate digital initiatives, and client implementation referrals.</p>
          <a href="{{ route('network.apply.partner') }}" class="secondary-button secondary-button--small">
            Become a Partner
          </a>
        </div>
      </div>
    </div>
  </section>

  {{-- Testimonials Section --}}
  @if ($testimonials->isNotEmpty())
    <section class="content-section content-section--muted" id="testimonials" aria-labelledby="testimonials-title">
      <div class="section-inner">
        <div class="text-center-block">
          <p class="section-kicker">Client Feedback</p>
          <h2 id="testimonials-title">What our partners say about us.</h2>
        </div>
        <div class="testimonial-grid">
          @foreach ($testimonials as $testimonial)
            <blockquote class="testimonial-card">
              <div class="testimonial-stars" aria-label="{{ $testimonial->rating }} out of 5 stars">
                @for ($i = 0; $i < $testimonial->rating; $i++)
                  <x-icon name="star" class="star-icon" />
                @endfor
              </div>
              <p class="testimonial-quote">"{{ $testimonial->content }}"</p>
              <footer class="testimonial-author">
                <strong>{{ $testimonial->client_name }}</strong>
                <span>{{ $testimonial->client_title ? $testimonial->client_title . ', ' : '' }}{{ $testimonial->company }}</span>
              </footer>
            </blockquote>
          @endforeach
        </div>
      </div>
    </section>
  @endif

  {{-- Latest Insights & Articles --}}
  @if ($articles->isNotEmpty())
    <section class="content-section" id="insights" aria-labelledby="insights-title">
      <div class="section-inner">
        <div class="section-header-block">
          <div>
            <p class="section-kicker">Thought Leadership</p>
            <h2 id="insights-title">Latest insights and engineering notes.</h2>
          </div>
          <a href="{{ route('articles.index') }}" class="view-all-link">All Articles &rarr;</a>
        </div>

        <div class="article-grid">
          @foreach ($articles as $article)
            <article class="article-card">
              <span class="article-category">{{ $article->category }}</span>
              <h3 class="article-title">
                <a href="{{ route('articles.show', $article->slug) }}">{{ $article->title }}</a>
              </h3>
              <p class="article-excerpt">{{ $article->excerpt }}</p>
              <span class="article-date">{{ $article->published_at?->format('M d, Y') ?? 'Recent' }}</span>
            </article>
          @endforeach
        </div>
      </div>
    </section>
  @endif

  {{-- Direct Project Inquiry CTA Banner --}}
  <section class="contact-section" id="contact" aria-labelledby="contact-title">
    <div>
      <p class="section-kicker">Request a Consultation</p>
      <h2 id="contact-title">Let's build something that works.</h2>
      <p class="contact-subtext">Have a project in mind, need infrastructure advice, or want to explore collaboration?</p>
    </div>
    <div class="contact-actions">
      <a class="primary-button primary-button--contact" href="{{ route('contact') }}">
        Request a Consultation
      </a>
      @if (!empty($settings['contact_email']))
        <a class="secondary-button secondary-button--contact" href="mailto:{{ $settings['contact_email'] }}">
          Email Us Directly
        </a>
      @endif
    </div>
  </section>
@endsection
