@extends('layouts.app')

@section('title', ($article->seo_title ?? $article->title) . ' | TheTechCraft Insights')
@section('description', $article->seo_description ?? $article->excerpt)

@section('content')
<div class="page-banner">
  <div class="page-banner__inner">
    <a href="{{ route('articles.index') }}" class="back-link">&larr; Back to all insights</a>
    <span class="page-kicker">{{ $article->category }}</span>
    <h1 class="page-title">{{ $article->title }}</h1>
    <div class="article-meta-row article-meta-row--light">
      <span>By {{ $article->author->name }}</span>
      <span>&bull;</span>
      <time datetime="{{ $article->published_at?->toDateString() }}">{{ $article->published_at?->format('F d, Y') }}</time>
    </div>
  </div>
</div>

<section class="content-section">
  <div class="section-inner section-inner--narrow">
    <article class="prose-content">
      <p class="article-lead">{{ $article->excerpt }}</p>
      <div class="article-body">
        {!! nl2br(e($article->body)) !!}
      </div>
    </article>

    <div class="article-author-card">
      <div class="author-info">
        <h2>About the Author</h2>
        <p><strong>{{ $article->author->name }}</strong> is part of TheTechCraft engineering and architecture team.</p>
      </div>
    </div>
  </div>
</section>
@endsection
