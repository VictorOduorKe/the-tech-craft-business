<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>@yield('title', 'Portal') | TheTechCraft Network</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="{{ asset('styles.min.css') }}?v={{ file_exists(public_path('styles.min.css')) ? filemtime(public_path('styles.min.css')) : '1.0' }}" />
    <script src="{{ asset('admin-nav.js') }}?v={{ file_exists(public_path('admin-nav.js')) ? filemtime(public_path('admin-nav.js')) : '1.0' }}" defer></script>
  </head>
  <body class="dashboard-body">
    <div class="dashboard-shell">
      <div class="sidebar-backdrop" id="sidebar-backdrop" aria-hidden="true"></div>

      <aside class="dashboard-sidebar" id="admin-sidebar" aria-label="Portal navigation">
        <div class="sidebar-header">
          <a class="brand brand--sidebar" href="{{ route('home') }}">
            <span class="brand__mark" aria-hidden="true"><span class="brand__mark-inner">T</span></span>
            <span class="brand__wordmark">
              <span class="brand__title">TheTechCraft</span>
              <span class="brand__subtitle">Partner Network</span>
            </span>
          </a>
          <button type="button" class="sidebar-close-btn" id="sidebar-close-btn" aria-label="Close navigation menu">
            <x-icon name="close" class="sidebar-icon" />
          </button>
        </div>

        <nav class="sidebar-nav">
          @yield('portal_nav')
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
            <a href="{{ route('home') }}" class="topbar-public-link">
              <x-icon name="home" class="topbar-icon" />
              <span>Back to Main Website</span>
            </a>
          </div>
          <div class="topbar-right">
            <span class="status-indicator status-indicator--online">Active Member</span>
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
  </body>
</html>
