@extends('layouts.app')

@section('title', 'Project Portfolio & Case Studies | TheTechCraft')
@section('description', 'Review TheTechCraft portfolio of delivered digital systems, enterprise tracking platforms, and software solutions.')

@section('content')
<div class="page-banner">
  <div class="page-banner__inner">
    <span class="page-kicker">Portfolio</span>
    <h1 class="page-title">Selected Projects & Delivered Systems</h1>
    <p class="page-description">Every project is built around real operational challenges, rigorous engineering, and measurable client outcomes.</p>
  </div>
</div>

<section class="content-section">
  <div class="section-inner">
    <div class="project-portfolio-grid">
      @forelse ($projects as $project)
        <article class="portfolio-item-card">
          @if ($project->primary_image || $project->cover_image)
            <div class="portfolio-item-card__media">
              <a href="{{ route('projects.show', $project->slug) }}" aria-label="View {{ $project->name }} case study">
                <x-project-image :project="$project" sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 400px" width="800" height="450" class="portfolio-card-img" />
              </a>
            </div>
          @endif
          <div class="portfolio-item-card__body">
            <div class="portfolio-item-card__header">
              <span class="project-industry">{{ $project->industry }}</span>
              <span class="status-pill status-pill--completed">{{ ucfirst(str_replace('_', ' ', $project->status)) }}</span>
            </div>
            <h2 class="portfolio-item-title">
              <a href="{{ route('projects.show', $project->slug) }}">{{ $project->name }}</a>
            </h2>
            <p class="portfolio-item-summary">{{ $project->summary }}</p>

            @if ($project->technologies)
              <div class="tag-cloud">
                @foreach ($project->technologies as $tech)
                  <span class="tag">{{ $tech }}</span>
                @endforeach
              </div>
            @endif

            <div class="portfolio-item-footer">
              <a href="{{ route('projects.show', $project->slug) }}" class="primary-button primary-button--small">
                Read Case Study &rarr;
              </a>
            </div>
          </div>
        </article>
      @empty
        <p class="empty-state">No public project case studies are published at this time.</p>
      @endforelse
    </div>
  </div>
</section>
@endsection
