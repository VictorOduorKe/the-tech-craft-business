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
      </div>

      <div class="sidebar-box sidebar-box--muted">
        <h4>Have a similar challenge?</h4>
        <p>Let's discuss how we can tailor our engineering expertise to your organizational requirements.</p>
        <a href="{{ route('contact') }}" class="primary-button primary-button--full">Start a Conversation</a>
      </div>
    </aside>
  </div>
</section>
@endsection
