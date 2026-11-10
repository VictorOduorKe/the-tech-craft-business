@extends('layouts.app')

@section('title', ($service->seo_title ?? $service->name) . ' | TheTechCraft')
@section('description', $service->seo_description ?? $service->summary)

@section('content')
<div class="page-banner">
  <div class="page-banner__inner">
    <a href="{{ route('solutions.index') }}" class="back-link">&larr; Back to all solutions</a>
    <span class="page-kicker">{{ $service->category }}</span>
    <h1 class="page-title">{{ $service->name }}</h1>
    <p class="page-description">{{ $service->summary }}</p>
  </div>
</div>

<section class="content-section">
  <div class="section-inner section-inner--sidebar">
    <div class="detail-main">
      <article class="prose-content">
        <h2>Overview & Technical Scope</h2>
        <p>{{ $service->description }}</p>

        @if ($service->deliverables && count($service->deliverables) > 0)
          <h2>What We Deliver</h2>
          <ul class="deliverables-detailed-list">
            @foreach ($service->deliverables as $deliverable)
              <li>
                <x-icon name="check" class="check-icon" />
                <strong>{{ $deliverable }}</strong>
              </li>
            @endforeach
          </ul>
        @endif

        @if ($service->faqs && count($service->faqs) > 0)
          <h2>Frequently Asked Questions</h2>
          <div class="faq-accordion">
            @foreach ($service->faqs as $faq)
              <details class="faq-item">
                <summary class="faq-question">{{ $faq['question'] }}</summary>
                <div class="faq-answer">
                  <p>{{ $faq['answer'] }}</p>
                </div>
              </details>
            @endforeach
          </div>
        @endif
      </article>

      @if ($relatedProjects->isNotEmpty())
        <div class="related-block">
          <h2>Related Project Deliveries</h2>
          <div class="project-grid">
            @foreach ($relatedProjects as $project)
              <article class="project-card">
                <div class="project-card__content">
                  <span class="project-industry">{{ $project->industry }}</span>
                  <h3 class="project-title">
                    <a href="{{ route('projects.show', $project->slug) }}">{{ $project->name }}</a>
                  </h3>
                  <p class="project-summary">{{ $project->summary }}</p>
                  <div class="project-card__footer">
                    <a href="{{ route('projects.show', $project->slug) }}" class="card-link" aria-label="View {{ $project->name }} case study">
                      <span>View Case Study</span>
                      <span aria-hidden="true">&rarr;</span>
                    </a>
                  </div>
                </div>
              </article>
            @endforeach
          </div>
        </div>
      @endif
    </div>

    <aside class="detail-sidebar">
      <div class="sidebar-box">
        <h3>Ready to start?</h3>
        <p>Talk with our engineering team to assess your requirements and receive a structured project proposal.</p>
        <a href="{{ route('contact') }}?service={{ $service->id }}" class="primary-button primary-button--full">
          Request a Proposal
        </a>
      </div>

      <div class="sidebar-box sidebar-box--muted">
        <h3>Need advisory first?</h3>
        <p>We provide exploratory consultations to help you evaluate technical constraints before committing to implementation.</p>
        @if (!empty($businessSettings['business_email']))
          <a href="mailto:{{ $businessSettings['business_email'] }}" class="text-link">{{ $businessSettings['business_email'] }}</a>
        @else
          <a href="{{ route('contact') }}" class="text-link">Contact our engineering team &rarr;</a>
        @endif
      </div>
    </aside>
  </div>
</section>
@endsection
