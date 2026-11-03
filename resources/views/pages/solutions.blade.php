@extends('layouts.app')

@section('title', 'Solutions & Services | TheTechCraft')
@section('description', 'Explore TheTechCraft solutions spanning Custom Software Engineering, Enterprise Web Platforms, ICT Infrastructure, Cloud Systems, and Strategic IT Consulting.')

@section('content')
<div class="page-banner">
  <div class="page-banner__inner">
    <span class="page-kicker">Our Solutions</span>
    <h1 class="page-title">Digital Solutions Built for Measurable Progress</h1>
    <p class="page-description">We design, engineer, and deploy reliable digital infrastructure and software tailored to solve practical operational challenges.</p>
  </div>
</div>

<section class="content-section">
  <div class="section-inner">
    <div class="solutions-catalog-grid">
      @foreach ($services as $service)
        <article class="solution-catalog-card">
          <div class="solution-catalog-card__header">
            <div class="solution-card__icon-wrap">
              <x-icon :name="$service->icon" class="solution-icon" />
            </div>
            <span class="solution-category-tag">{{ $service->category }}</span>
          </div>
          <h2 class="solution-catalog-title">
            <a href="{{ route('solutions.show', $service->slug) }}">{{ $service->name }}</a>
          </h2>
          <p class="solution-catalog-summary">{{ $service->summary }}</p>

          @if ($service->deliverables)
            <div class="deliverables-preview">
              <h3 class="deliverables-heading">Key Deliverables:</h3>
              <ul class="deliverables-list">
                @foreach (array_slice($service->deliverables, 0, 3) as $deliverable)
                  <li><x-icon name="check" class="check-icon" /> <span>{{ $deliverable }}</span></li>
                @endforeach
              </ul>
            </div>
          @endif

          <div class="solution-catalog-card__footer">
            <a href="{{ route('solutions.show', $service->slug) }}" class="primary-button primary-button--small">
              View Service Details
            </a>
            <a href="{{ route('contact') }}?service={{ $service->id }}" class="secondary-button secondary-button--small">
              Inquire
            </a>
          </div>
        </article>
      @endforeach
    </div>
  </div>
</section>
@endsection
