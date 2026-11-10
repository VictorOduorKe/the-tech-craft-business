@extends('layouts.app')

@section('title', $project->name . ' | TheTechCraft Case Study')
@section('description', $project->summary)

@section('content')
<div class="page-banner">
  <div class="page-banner__inner">
    <a href="{{ route('projects.index') }}" class="back-link">&larr; Back to all projects</a>
    <span class="page-kicker">{{ $project->industry }}</span>
    <h1 class="page-title">{{ $project->name }}</h1>
    <p class="page-description">{{ $project->summary }}</p>
  </div>
</div>

<section class="content-section">
  <div class="section-inner section-inner--sidebar">
    <div class="detail-main">
      <article class="prose-content">
        @if ($project->primary_image || $project->cover_image)
          <div class="project-detail-featured-media">
            <x-project-image :project="$project"
                             variant="large"
                             sizes="(max-width: 640px) 100vw, (max-width: 1024px) 100vw, 1200px"
                             width="1440"
                             height="810"
                             class="project-detail-hero-img"
                             loading="eager"
                             fetchpriority="high" />
          </div>
        @endif

        @if ($project->hasExternalLinks())
          <div class="project-links-section">
            <h2 class="project-links-title">Project Links</h2>
            <div class="project-links-actions">
              @if ($project->hasLiveLink())
                <a href="{{ $project->live_url }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="project-link-button project-link-button--live"
                   aria-label="View live project for {{ $project->name }} (opens in a new tab)">
                  <x-icon name="open_in_new" class="btn-icon" />
                  <span>View Live Project</span>
                </a>
              @endif

              @if ($project->hasGithubLink())
                <a href="{{ $project->github_url }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="project-link-button project-link-button--github"
                   aria-label="View source code on GitHub for {{ $project->name }} (opens in a new tab)">
                  <x-icon name="github" class="btn-icon" />
                  <span>View Source Code</span>
                </a>
              @endif
            </div>
          </div>
        @endif

        @if ($project->problem_statement)
          <h2>The Business Challenge</h2>
          <p>{{ $project->problem_statement }}</p>
        @endif

        @if ($project->solution_delivered)
          <h2>Solution Delivered</h2>
          <p>{{ $project->solution_delivered }}</p>
        @endif

        @if ($project->features && count($project->features) > 0)
          <h2>Core Features & System Capabilities</h2>
          <ul class="deliverables-detailed-list">
            @foreach ($project->features as $feature)
              <li>
                <x-icon name="check" class="check-icon" />
                <span>{{ $feature }}</span>
              </li>
            @endforeach
          </ul>
        @endif

        @if ($project->services->isNotEmpty())
          <h2>Associated Capabilities</h2>
          <div class="tag-cloud">
            @foreach ($project->services as $service)
              <a href="{{ route('solutions.show', $service->slug) }}" class="tag tag--link">
                {{ $service->name }}
              </a>
            @endforeach
          </div>
        @endif

        {{-- Project Architecture & System Gallery --}}
        @if ($project->images->count() > 1)
          <div class="project-gallery-section" style="margin-top: 2.5rem; padding-top: 2rem; border-top: 1px solid #e5e7eb;">
            <h2>Project Architecture & Gallery</h2>
            <div class="project-gallery-grid">
              @foreach ($project->images as $galleryImg)
                <figure class="project-gallery-item">
                  <a href="{{ $galleryImg->high_resolution_url }}" target="_blank" rel="noopener" class="project-gallery-link" title="{{ $galleryImg->alt_text ?? 'View full resolution image' }}">
                    <x-project-image :image="$galleryImg"
                                     variant="medium"
                                     sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 450px"
                                     width="800"
                                     height="500"
                                     class="project-gallery-img" />
                  </a>
                  @if ($galleryImg->alt_text)
                    <figcaption class="project-gallery-caption">{{ $galleryImg->alt_text }}</figcaption>
                  @endif
                </figure>
              @endforeach
            </div>
          </div>
        @endif
      </article>
    </div>

    <aside class="detail-sidebar">
      <div class="sidebar-box">
        <h3>Project Information</h3>
        <dl class="meta-list">
          <dt>Industry</dt>
          <dd>{{ $project->industry }}</dd>

          <dt>Status</dt>
          <dd><span class="status-pill status-pill--active">{{ ucfirst(str_replace('_', ' ', $project->status)) }}</span></dd>

          @if ($project->completion_date)
            <dt>Delivered</dt>
            <dd>{{ $project->completion_date->format('F Y') }}</dd>
          @endif
        </dl>

        @if ($project->technologies && count($project->technologies) > 0)
          <h4>Technologies Used</h4>
          <div class="tag-cloud">
            @foreach ($project->technologies as $tech)
              <span class="tag">{{ $tech }}</span>
            @endforeach
          </div>
        @endif

        @if ($project->hasExternalLinks())
          <div class="sidebar-project-links">
            <h4 class="sidebar-links-heading">Project Links</h4>
            <div class="sidebar-links-list">
              @if ($project->hasLiveLink())
                <a href="{{ $project->live_url }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="project-link-button project-link-button--live"
                   aria-label="View live project for {{ $project->name }} (opens in a new tab)">
                  <x-icon name="open_in_new" class="btn-icon" />
                  <span>View Live Project</span>
                </a>
              @endif

              @if ($project->hasGithubLink())
                <a href="{{ $project->github_url }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="project-link-button project-link-button--github"
                   aria-label="View source code on GitHub for {{ $project->name }} (opens in a new tab)">
                  <x-icon name="github" class="btn-icon" />
                  <span>View Source Code</span>
                </a>
              @endif
            </div>
          </div>
        @endif
      </div>

      <div class="sidebar-box sidebar-box--muted">
        <h3>Have a similar challenge?</h3>
        <p>Let's discuss how we can tailor our engineering expertise to your organizational requirements.</p>
        <a href="{{ route('contact') }}" class="primary-button primary-button--full">Start a Conversation</a>
      </div>
    </aside>
  </div>
</section>
@endsection
