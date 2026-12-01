<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta
      name="description"
      content="@yield('description', 'TheTechCraft designs, develops, and delivers practical digital solutions and collaboration systems for modern businesses and institutions.')"
    />
    <meta name="theme-color" content="#141A70" />
    <title>@yield('title', 'TheTechCraft | Your Business Solution Partner')</title>
    <link rel="canonical" href="{{ url()->current() }}" />
    <meta property="og:type" content="website" />
    <meta property="og:url" content="{{ url()->current() }}" />
    <meta property="og:title" content="@yield('title', 'TheTechCraft | Your Business Solution Partner')" />
    <meta property="og:description" content="@yield('description', 'TheTechCraft designs, develops, and delivers practical digital solutions and collaboration systems for modern businesses and institutions.')" />
    <meta property="og:site_name" content="TheTechCraft" />
    <meta property="og:image" content="{{ asset('assets/images/logo.svg') }}" />
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="@yield('title', 'TheTechCraft | Your Business Solution Partner')" />
    <meta name="twitter:description" content="@yield('description', 'TheTechCraft designs, develops, and delivers practical digital solutions and collaboration systems for modern businesses and institutions.')" />
    <meta name="twitter:image" content="{{ asset('assets/images/logo.svg') }}" />

    <script type="application/ld+json">
    {!! json_encode(array_filter([
      '@context' => 'https://schema.org',
      '@type' => 'Corporation',
      'name' => $businessSettings['business_name'] ?? 'TheTechCraft',
      'url' => config('app.url', 'https://business.thetechcraft.co.ke'),
      'logo' => asset('assets/logo.svg'),
      'description' => $businessSettings['business_description'] ?? 'Enterprise software engineering, cloud systems architecture, and technical consulting.',
      'address' => $primaryAddress ? [
        '@type' => 'PostalAddress',
        'streetAddress' => $primaryAddress->address_line,
        'addressLocality' => $primaryAddress->city,
        'addressRegion' => $primaryAddress->county,
        'postalCode' => $primaryAddress->postal_code,
        'addressCountry' => $primaryAddress->country,
      ] : (!empty($businessSettings['business_city']) ? [
        '@type' => 'PostalAddress',
        'addressLocality' => $businessSettings['business_city'],
        'addressCountry' => $businessSettings['business_country'] ?? 'KE',
      ] : null),
      'contactPoint' => !empty($businessSettings['business_email']) ? [
        '@type' => 'ContactPoint',
        'contactType' => 'Customer Operations',
        'email' => $businessSettings['business_email'],
        'telephone' => $businessSettings['business_phone'] ?? null,
      ] : null,
      'sameAs' => (!empty($businessSocialLinks) && $businessSocialLinks->isNotEmpty()) ? $businessSocialLinks->pluck('url')->values()->all() : null,
    ]), JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
    </script>
    @yield('head_preload')

    {{-- DNS-prefetch and preconnect to Google Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />

    {{-- Optimized Non-render-blocking Google Fonts with display=swap and strictly required weights --}}
    <link
      rel="preload"
      as="style"
      href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600&family=Montserrat:wght@500;600;700;800&family=Roboto+Slab:wght@500&family=Space+Mono:wght@400&display=swap"
    />
    <link
      rel="stylesheet"
      href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600&family=Montserrat:wght@500;600;700;800&family=Roboto+Slab:wght@500&family=Space+Mono:wght@400&display=swap"
      media="print"
      onload="this.media='all'"
    />
    <noscript>
      <link
        rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600&family=Montserrat:wght@500;600;700;800&family=Roboto+Slab:wght@500&family=Space+Mono:wght@400&display=swap"
      />
    </noscript>

    {{-- Cache-busted Production Minified Stylesheet --}}
    <link rel="stylesheet" href="{{ asset('styles.min.css') }}?v={{ file_exists(public_path('styles.min.css')) ? filemtime(public_path('styles.min.css')) : '1.0' }}" />
  </head>
  <body>
    <div class="page-shell">
      <header class="site-header">
        <a class="brand" href="{{ route('home') }}" aria-label="TheTechCraft home">
          <img src="{{ asset('assets/logo.svg') }}" alt="TheTechCraft Logo" class="brand__logo-img" width="52" height="52" decoding="async" />
          <span class="brand__wordmark">
            <span class="brand__title">TheTechCraft</span>
            <span class="brand__tagline">
              <span>Your Business Solution</span>
              <span>Partner</span>
            </span>
          </span>
        </a>

        <nav class="desktop-nav" aria-label="Main navigation">
          <a href="{{ route('solutions.index') }}" class="{{ request()->routeIs('solutions.*') ? 'nav-link--active' : '' }}">Solutions</a>
          <a href="{{ route('projects.index') }}" class="{{ request()->routeIs('projects.*') ? 'nav-link--active' : '' }}">Projects</a>
          <a href="{{ route('about') }}" class="{{ request()->routeIs('about') ? 'nav-link--active' : '' }}">About</a>
          <a href="{{ route('network.index') }}" class="{{ request()->routeIs('network.*') ? 'nav-link--active' : '' }}">Our Network</a>
        </nav>

        <div class="header-actions">
          @auth
            @if (auth()->user()->isAdmin())
              <a class="nav-link nav-link--auth" href="{{ route('admin.dashboard') }}">Admin</a>
            @elseif (auth()->user()->isCollaborator())
              <a class="nav-link nav-link--auth" href="{{ route('collaborator.dashboard') }}">Portal</a>
            @elseif (auth()->user()->isPartner())
              <a class="nav-link nav-link--auth" href="{{ route('partner.dashboard') }}">Partner</a>
            @endif
          @endauth
          <a class="primary-button primary-button--header" href="{{ route('contact') }}"><span class="btn-text--desktop">Request a Consultation</span><span class="btn-text--mobile">Inquiry</span></a>
          <button
            type="button"
            class="mobile-nav-toggle"
            id="mobileNavToggle"
            aria-expanded="false"
            aria-controls="mobileNavMenu"
            aria-label="Toggle navigation menu"
          >
            <span class="mobile-nav-toggle__bar" aria-hidden="true"></span>
            <span class="mobile-nav-toggle__bar" aria-hidden="true"></span>
            <span class="mobile-nav-toggle__bar" aria-hidden="true"></span>
          </button>
        </div>

        <div id="mobileNavMenu" class="mobile-nav-menu" hidden aria-label="Mobile navigation">
          <nav class="mobile-nav" aria-label="Mobile navigation links">
            <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'nav-link--active' : '' }}">Home</a>
            <a href="{{ route('solutions.index') }}" class="{{ request()->routeIs('solutions.*') ? 'nav-link--active' : '' }}">Solutions</a>
            <a href="{{ route('projects.index') }}" class="{{ request()->routeIs('projects.*') ? 'nav-link--active' : '' }}">Projects</a>
            <a href="{{ route('about') }}" class="{{ request()->routeIs('about') ? 'nav-link--active' : '' }}">About</a>
            <a href="{{ route('network.index') }}" class="{{ request()->routeIs('network.*') ? 'nav-link--active' : '' }}">Our Network</a>
            <a href="{{ route('articles.index') }}" class="{{ request()->routeIs('articles.*') ? 'nav-link--active' : '' }}">Insights</a>
            <a href="{{ route('contact') }}" class="{{ request()->routeIs('contact') ? 'nav-link--active' : '' }}">Contact</a>
            <div class="mobile-nav__actions">
              @auth
                @if (auth()->user()->isAdmin())
                  <a class="secondary-button" href="{{ route('admin.dashboard') }}">Admin Dashboard</a>
                @elseif (auth()->user()->isCollaborator())
                  <a class="secondary-button" href="{{ route('collaborator.dashboard') }}">Collaborator Portal</a>
                @elseif (auth()->user()->isPartner())
                  <a class="secondary-button" href="{{ route('partner.dashboard') }}">Partner Portal</a>
                @endif
              @else
                <a class="secondary-button" href="{{ route('login') }}">Sign In</a>
              @endauth
              <a class="primary-button primary-button--header" href="{{ route('contact') }}"><span class="btn-text--desktop">Request a Consultation</span><span class="btn-text--mobile">Inquiry</span></a>
            </div>
          </nav>
        </div>
      </header>

      <main id="main-content">
        @if (session('status'))
          <div class="site-notice site-notice--success" role="status">
            <div class="site-notice__inner">
              <x-icon name="check" class="site-notice__icon" />
              <span>{{ session('status') }}</span>
            </div>
          </div>
        @endif

        @yield('content')
      </main>

      <footer class="site-footer" aria-label="Site footer">
        <div class="footer-inner">
          <div class="footer-grid">
            <div class="footer-brand">
              <a class="brand brand--footer" href="{{ route('home') }}">
                <span class="brand__mark" aria-hidden="true"><span class="brand__mark-inner">T</span></span>
                <span class="brand__wordmark">
                  <span class="brand__title">TheTechCraft</span>
                  <span class="brand__subtitle">Your Business Solution Partner</span>
                </span>
              </a>
              <p class="footer-description">
                An independent technology solutions business connecting practical digital delivery, professional technical expertise, and collaborative enterprise partnership.
              </p>
              <div class="footer-socials">
                @if (!empty($businessSocialLinks) && $businessSocialLinks->isNotEmpty())
                  @foreach ($businessSocialLinks as $social)
                    <a href="{{ $social->safe_url ?? $social->url }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $social->label ?? $social->platform ?? $social->name }}" class="social-icon-link" title="{{ $social->label ?? $social->name }}">
                      <x-icon :name="$social->icon ?? 'link'" class="social-icon" />
                    </a>
                  @endforeach
                @endif
              </div>
            </div>

            <div class="footer-col">
              <h3 class="footer-heading">Solutions</h3>
              <ul class="footer-links">
                <li><a href="{{ route('solutions.index') }}">Software Engineering</a></li>
                <li><a href="{{ route('solutions.index') }}">Web Solutions</a></li>
                <li><a href="{{ route('solutions.index') }}">ICT Infrastructure</a></li>
                <li><a href="{{ route('solutions.index') }}">Cloud & Systems</a></li>
                <li><a href="{{ route('solutions.index') }}">IT Consulting</a></li>
                <li><a href="{{ route('solutions.index') }}">Technical Support</a></li>
              </ul>
            </div>

            <div class="footer-col">
              <h3 class="footer-heading">Company & Network</h3>
              <ul class="footer-links">
                <li><a href="{{ route('about') }}">About Us</a></li>
                <li><a href="{{ route('projects.index') }}">Project Portfolio</a></li>
                <li><a href="{{ route('network.index') }}">Collaborator Directory</a></li>
                <li><a href="{{ route('network.apply.collaborator') }}">Become a Collaborator</a></li>
                <li><a href="{{ route('network.apply.partner') }}">Become a Partner</a></li>
                <li><a href="{{ route('articles.index') }}">Insights & Articles</a></li>
              </ul>
            </div>

            <div class="footer-col">
              <h3 class="footer-heading">Contact & Inquiries</h3>
              <address class="footer-contact-info">
                @if ($primaryAddress)
                  <p class="contact-line">
                    <x-icon name="location" class="contact-icon" />
                    <span>{{ $primaryAddress->formatted_address }}</span>
                  </p>
                @elseif (!empty($businessSettings['business_address']))
                  <p class="contact-line">
                    <x-icon name="location" class="contact-icon" />
                    <span>{{ $businessSettings['business_address'] }}</span>
                  </p>
                @endif

                @if (!empty($businessSettings['business_email']))
                  <p class="contact-line">
                    <x-icon name="mail" class="contact-icon" />
                    <a href="mailto:{{ $businessSettings['business_email'] }}">{{ $businessSettings['business_email'] }}</a>
                  </p>
                @endif

                @if (!empty($businessSettings['business_phone']))
                  <p class="contact-line">
                    <x-icon name="phone" class="contact-icon" />
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $businessSettings['business_phone']) }}">{{ $businessSettings['business_phone'] }}</a>
                  </p>
                @endif

                @if (empty($primaryAddress) && empty($businessSettings['business_address']) && empty($businessSettings['business_email']) && empty($businessSettings['business_phone']))
                  <p class="contact-line contact-line--empty" style="color: #94a3b8; font-size: 0.85rem;">
                    <span>Contact details will be announced shortly.</span>
                  </p>
                @endif
              </address>
              <div class="footer-inquiry-box">
                <a href="{{ route('inquiries.status') }}" class="track-inquiry-link">Track Inquiry Status &rarr;</a>
              </div>
            </div>
          </div>

          <div class="footer-bottom">
            <p class="copyright">&copy; {{ date('Y') }} TheTechCraft. All rights reserved.</p>
            <div class="footer-legal-links">
              <a href="{{ route('privacy') }}">Privacy Policy</a>
              <span class="legal-separator" aria-hidden="true">&bull;</span>
              <a href="{{ route('terms') }}">Terms & Conditions</a>
              <span class="legal-separator" aria-hidden="true">&bull;</span>
              <a href="{{ route('login') }}">Staff & Partner Login</a>
            </div>
          </div>
        </div>
      </footer>
    </div>

    <script>
      (function() {
        var toggle = document.getElementById('mobileNavToggle');
        var menu = document.getElementById('mobileNavMenu');
        if (toggle && menu) {
          function setMobileMenuOpen(open) {
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            menu.hidden = !open;
            menu.classList.toggle('mobile-nav-menu--open', open);
          }

          toggle.addEventListener('click', function(e) {
            e.stopPropagation();
            var expanded = toggle.getAttribute('aria-expanded') === 'true';
            setMobileMenuOpen(!expanded);
          });

          menu.querySelectorAll('a').forEach(function(link) {
            link.addEventListener('click', function() {
              setMobileMenuOpen(false);
            });
          });

          document.addEventListener('click', function(e) {
            if (!menu.hidden && !menu.contains(e.target) && !toggle.contains(e.target)) {
              setMobileMenuOpen(false);
            }
          });

          document.addEventListener('keydown', function(e) {
            if ((e.key === 'Escape' || e.key === 'Esc') && !menu.hidden) {
              setMobileMenuOpen(false);
              toggle.focus();
            }
          });

          window.addEventListener('resize', function() {
            if (window.innerWidth > 1024 && !menu.hidden) {
              setMobileMenuOpen(false);
            }
          });
        }

        window.addEventListener('error', function(event) {
          if (!event.error && !event.message) return;
          try {
            var token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            fetch('/api/telemetry/errors', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token || '',
                'Accept': 'application/json'
              },
              body: JSON.stringify({
                message: event.message || (event.error && event.error.message) || 'Client script runtime error',
                stack_trace: event.error && event.error.stack ? event.error.stack : null,
                url: window.location.href,
                category: 'browser.uncaught'
              })
            }).catch(function() {});
          } catch(e) {}
        });
      })();
    </script>
    @stack('scripts')
  </body>
</html>
