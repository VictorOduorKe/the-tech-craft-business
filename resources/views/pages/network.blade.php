@extends('layouts.app')

@section('title', 'Collaborator & Partner Network | TheTechCraft')
@section('description', 'Discover TheTechCraft technical collaborator network and verified business partners.')

@section('content')
<div class="page-banner">
  <div class="page-banner__inner">
    <span class="page-kicker">Our Network</span>
    <h1 class="page-title">Technical Collaborators & Business Partners</h1>
    <p class="page-description">A curated community of vetted technology professionals and organizational partners executing high-impact solutions together.</p>
  </div>
</div>

<section class="content-section">
  <div class="section-inner">
    <div class="network-join-banner">
      <div class="network-join-content">
        <h2>Join TheTechCraft Network</h2>
        <p>We work with senior software engineers, infrastructure specialists, and business entities. All applications undergo thorough administrative vetting before account activation.</p>
      </div>
      <div class="network-join-actions">
        <a href="{{ route('network.apply.collaborator') }}" class="primary-button">Apply as Collaborator</a>
        <a href="{{ route('network.apply.partner') }}" class="secondary-button secondary-button--network">Become a Partner</a>
      </div>
    </div>

    {{-- Collaborators Roster --}}
    <div class="network-section-block">
      <div class="section-header-block">
        <div>
          <p class="section-kicker">Technical Talent</p>
          <h2>Approved Collaborators</h2>
        </div>
      </div>

      @if ($collaborators->isEmpty())
        <div class="empty-state-box">
          <p>Collaborator profiles are currently being curated and published by system administration.</p>
          <a href="{{ route('network.apply.collaborator') }}" class="primary-button primary-button--small">Apply to Join Our Roster</a>
        </div>
      @else
        <div class="collaborator-grid">
          @foreach ($collaborators as $collab)
            <div class="collaborator-card">
              <h3 class="collaborator-name">{{ $collab->user->name }}</h3>
              <span class="collaborator-title">{{ $collab->title }}</span>
              @if ($collab->bio)
                <p class="collaborator-bio">{{ $collab->bio }}</p>
              @endif
              @if ($collab->skills)
                <div class="tag-cloud">
                  @foreach ($collab->skills as $skill)
                    <span class="tag">{{ $skill }}</span>
                  @endforeach
                </div>
              @endif
            </div>
          @endforeach
        </div>
      @endif
    </div>

    {{-- Business Partners Roster --}}
    <div class="network-section-block">
      <div class="section-header-block">
        <div>
          <p class="section-kicker">Enterprise Alliances</p>
          <h2>Verified Business Partners</h2>
        </div>
      </div>

      @if ($partners->isEmpty())
        <div class="empty-state-box">
          <p>Partner organization profiles are currently being onboarded.</p>
          <a href="{{ route('network.apply.partner') }}" class="secondary-button secondary-button--small">Apply for Partnership</a>
        </div>
      @else
        <div class="partner-grid">
          @foreach ($partners as $partner)
            <div class="partner-card">
              <span class="partner-industry">{{ $partner->industry }}</span>
              <h3 class="partner-org-name">{{ $partner->organization_name }}</h3>
              @if ($partner->description)
                <p class="partner-desc">{{ $partner->description }}</p>
              @endif
              @if ($partner->website_url)
                <a href="{{ $partner->website_url }}" target="_blank" rel="noopener noreferrer" class="card-link">Visit Website &rarr;</a>
              @endif
            </div>
          @endforeach
        </div>
      @endif
    </div>
  </div>
</section>
@endsection
