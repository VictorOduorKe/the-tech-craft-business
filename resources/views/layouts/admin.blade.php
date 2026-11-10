<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>@yield('title', 'Admin Dashboard') | TheTechCraft Operations</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="{{ asset('styles.min.css') }}?v={{ file_exists(public_path('styles.min.css')) ? filemtime(public_path('styles.min.css')) : '1.0' }}" />
    <script src="{{ asset('admin-nav.js') }}?v={{ file_exists(public_path('admin-nav.js')) ? filemtime(public_path('admin-nav.js')) : '1.0' }}" defer></script>
    <script src="{{ asset('file-upload.js') }}?v={{ file_exists(public_path('file-upload.js')) ? filemtime(public_path('file-upload.js')) : '1.0' }}" defer></script>
  </head>
  <body class="dashboard-body">
    <div class="dashboard-shell">
      <div class="sidebar-backdrop" id="sidebar-backdrop" aria-hidden="true"></div>

      <aside class="dashboard-sidebar" id="admin-sidebar" aria-label="Administration navigation">
        <div class="sidebar-header">
          <a class="brand brand--sidebar" href="{{ route('admin.dashboard') }}">
            <span class="brand__mark" aria-hidden="true"><span class="brand__mark-inner">T</span></span>
            <span class="brand__wordmark">
              <span class="brand__title">TheTechCraft</span>
              <span class="brand__subtitle">Operations Portal</span>
            </span>
          </a>
          <button type="button" class="sidebar-close-btn" id="sidebar-close-btn" aria-label="Close navigation menu">
            <x-icon name="close" class="sidebar-icon" />
          </button>
        </div>

        <nav class="sidebar-nav">
          <div class="sidebar-group">
            <span class="sidebar-group-title">Overview</span>
            <a href="{{ route('admin.dashboard') }}" class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'sidebar-link--active' : '' }}">
              <x-icon name="dashboard" class="sidebar-icon" />
              <span>Dashboard</span>
            </a>
          </div>

          <div class="sidebar-group">
            <span class="sidebar-group-title">Business & Clients</span>
            <a href="{{ route('admin.inquiries.index') }}" class="sidebar-link {{ request()->routeIs('admin.inquiries.*') ? 'sidebar-link--active' : '' }}">
              <x-icon name="mail" class="sidebar-icon" />
              <span>Inquiries</span>
            </a>
            <a href="{{ route('admin.projects.index') }}" class="sidebar-link {{ request()->routeIs('admin.projects.*') ? 'sidebar-link--active' : '' }}">
              <x-icon name="work" class="sidebar-icon" />
              <span>Projects</span>
            </a>
            <a href="{{ route('admin.services.index') }}" class="sidebar-link {{ request()->routeIs('admin.services.*') ? 'sidebar-link--active' : '' }}">
              <x-icon name="business" class="sidebar-icon" />
              <span>Services</span>
            </a>
          </div>

          <div class="sidebar-group">
            <span class="sidebar-group-title">Network & Roster</span>
            <a href="{{ route('admin.collaboration.index') }}" class="sidebar-link {{ request()->routeIs('admin.collaboration.*') ? 'sidebar-link--active' : '' }}">
              <x-icon name="handshake" class="sidebar-icon" />
              <span>Collaboration Management</span>
            </a>
            <a href="{{ route('admin.applications.index') }}" class="sidebar-link {{ request()->routeIs('admin.applications.*') ? 'sidebar-link--active' : '' }}">
              <x-icon name="folder" class="sidebar-icon" />
              <span>Applications</span>
            </a>
            <a href="{{ route('admin.invitations.index') }}" class="sidebar-link {{ request()->routeIs('admin.invitations.*') ? 'sidebar-link--active' : '' }}">
              <x-icon name="mail" class="sidebar-icon" />
              <span>Account Invitations</span>
            </a>
            <a href="{{ route('admin.collaborators.index') }}" class="sidebar-link {{ request()->routeIs('admin.collaborators.*') ? 'sidebar-link--active' : '' }}">
              <x-icon name="groups" class="sidebar-icon" />
              <span>Collaborators</span>
            </a>
            <a href="{{ route('admin.partners.index') }}" class="sidebar-link {{ request()->routeIs('admin.partners.*') ? 'sidebar-link--active' : '' }}">
              <x-icon name="handshake" class="sidebar-icon" />
              <span>Business Partners</span>
            </a>
          </div>

          <div class="sidebar-group">
            <span class="sidebar-group-title">Marketing & Content</span>
            <a href="{{ route('admin.testimonials.index') }}" class="sidebar-link {{ request()->routeIs('admin.testimonials.*') ? 'sidebar-link--active' : '' }}">
              <x-icon name="star" class="sidebar-icon" />
              <span>Testimonials</span>
            </a>
            <a href="{{ route('admin.articles.index') }}" class="sidebar-link {{ request()->routeIs('admin.articles.*') ? 'sidebar-link--active' : '' }}">
              <x-icon name="article" class="sidebar-icon" />
              <span>Articles & Insights</span>
            </a>
            <a href="{{ route('admin.founders.index') }}" class="sidebar-link {{ request()->routeIs('admin.founders.*') ? 'sidebar-link--active' : '' }}">
              <x-icon name="groups" class="sidebar-icon" />
              <span>Founders & Leadership</span>
            </a>
            <a href="{{ route('admin.links.index') }}" class="sidebar-link {{ request()->routeIs('admin.links.*') ? 'sidebar-link--active' : '' }}">
              <x-icon name="link" class="sidebar-icon" />
              <span>Link Management</span>
            </a>
            <a href="{{ route('admin.icons.index') }}" class="sidebar-link {{ request()->routeIs('admin.icons.*') ? 'sidebar-link--active' : '' }}">
              <x-icon name="devices" class="sidebar-icon" />
              <span>Icon Management</span>
            </a>
          </div>

          <div class="sidebar-group">
            <span class="sidebar-group-title">System Monitoring</span>
            <a href="{{ route('admin.monitoring.analytics') }}" class="sidebar-link {{ request()->routeIs('admin.monitoring.analytics*') || request()->routeIs('admin.monitoring.index') ? 'sidebar-link--active' : '' }}">
              <x-icon name="dashboard" class="sidebar-icon" />
              <span>Analytics Dashboard</span>
            </a>
            <a href="{{ route('admin.monitoring.user-activities') }}" class="sidebar-link {{ request()->routeIs('admin.monitoring.user-activities*') ? 'sidebar-link--active' : '' }}">
              <x-icon name="person" class="sidebar-icon" />
              <span>User Activities</span>
            </a>
            <a href="{{ route('admin.monitoring.operations') }}" class="sidebar-link {{ request()->routeIs('admin.monitoring.operations*') ? 'sidebar-link--active' : '' }}">
              <x-icon name="settings" class="sidebar-icon" />
              <span>System Operations</span>
            </a>
            <a href="{{ route('admin.monitoring.authentication') }}" class="sidebar-link {{ request()->routeIs('admin.monitoring.authentication*') ? 'sidebar-link--active' : '' }}">
              <x-icon name="security" class="sidebar-icon" />
              <span>Authentication Monitoring</span>
            </a>
            <a href="{{ route('admin.monitoring.errors') }}" class="sidebar-link {{ request()->routeIs('admin.monitoring.errors*') ? 'sidebar-link--active' : '' }}">
              <x-icon name="warning" class="sidebar-icon" />
              <span>Error Monitoring</span>
            </a>
            <a href="{{ route('admin.monitoring.health') }}" class="sidebar-link {{ request()->routeIs('admin.monitoring.health*') ? 'sidebar-link--active' : '' }}">
              <x-icon name="devices" class="sidebar-icon" />
              <span>System Health</span>
            </a>
          </div>

          <div class="sidebar-group">
            <span class="sidebar-group-title">Platform Controls</span>
            <a href="{{ route('admin.security.index') }}" class="sidebar-link {{ request()->routeIs('admin.security.*') ? 'sidebar-link--active' : '' }}">
              <x-icon name="security" class="sidebar-icon" />
              <span>Security Monitoring</span>
            </a>
            <a href="{{ route('admin.settings.business') }}" class="sidebar-link {{ request()->routeIs('admin.settings.business') ? 'sidebar-link--active' : '' }}">
              <x-icon name="settings" class="sidebar-icon" />
              <span>Business Settings</span>
            </a>
            <a href="{{ route('admin.settings.addresses') }}" class="sidebar-link {{ request()->routeIs('admin.settings.addresses*') ? 'sidebar-link--active' : '' }}">
              <x-icon name="location" class="sidebar-icon" />
              <span>Addresses & Locations</span>
            </a>
            <a href="{{ route('admin.settings.social') }}" class="sidebar-link {{ request()->routeIs('admin.settings.social') ? 'sidebar-link--active' : '' }}">
              <x-icon name="link" class="sidebar-icon" />
              <span>Social Media</span>
            </a>
            @if (auth()->user()?->isSuperAdmin())
              <a href="{{ route('admin.diagnostics.database') }}" class="sidebar-link {{ request()->routeIs('admin.diagnostics.database') ? 'sidebar-link--active' : '' }}">
                <x-icon name="database" class="sidebar-icon" />
                <span>DB Diagnostics</span>
              </a>
              <a href="{{ route('admin.diagnostics.errors') }}" class="sidebar-link {{ request()->routeIs('admin.diagnostics.errors*') ? 'sidebar-link--active' : '' }}">
                <x-icon name="security" class="sidebar-icon" />
                <span>Error Monitoring</span>
              </a>
              <a href="{{ route('admin.users.index') }}" class="sidebar-link {{ request()->routeIs('admin.users.*') ? 'sidebar-link--active' : '' }}">
                <x-icon name="groups" class="sidebar-icon" />
                <span>User Management</span>
              </a>
            @endif
          </div>
        </nav>

        <div class="sidebar-footer">
          <div class="user-meta">
            <span class="user-name">{{ auth()->user()->name }}</span>
            <span class="user-role-badge">{{ auth()->user()->role->label() }}</span>
          </div>
          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="logout-button" title="Sign out">
              <x-icon name="logout" class="sidebar-icon" />
              <span>Sign Out</span>
            </button>
          </form>
        </div>
      </aside>

      <div class="dashboard-main-wrapper" id="dashboard-main-wrapper">
        <header class="dashboard-topbar">
          <div class="topbar-left">
            <button
              type="button"
              class="sidebar-toggle-btn"
              id="sidebar-toggle-btn"
              aria-controls="admin-sidebar"
              aria-expanded="false"
              aria-label="Open navigation menu"
            >
              <x-icon name="menu" class="topbar-icon" />
            </button>
            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="topbar-public-link">
              <x-icon name="home" class="topbar-icon" />
              <span>View Public Website</span>
            </a>
          </div>
          <div class="topbar-right">
            <span class="status-indicator status-indicator--online">System Online</span>
          </div>
        </header>

        <main class="dashboard-content">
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

          @yield('content')
        </main>
      </div>
    </div>
    @stack('scripts')
  </body>
</html>
