@extends('layouts.app')

@section('title', 'Insights & Engineering Notes | TheTechCraft')
@section('description', 'Articles, thought leadership, and technical perspectives on digital engineering and business solutions.')

@section('content')
<div class="page-banner">
  <div class="page-banner__inner">
    <span class="page-kicker">Insights</span>
    <h1 class="page-title">Technical Perspectives & Engineering Notes</h1>
    <p class="page-description">Practical guidance on software architecture, cloud platforms, and technology decision-making.</p>
  </div>
</div>

<section class="content-section">
  <div class="section-inner">
    <div class="article-catalog-grid">
      @forelse ($articles as $article)
        <article class="article-catalog-card">
          <span class="article-category">{{ $article->category }}</span>
          <h2 class="article-catalog-title">
            <a href="{{ route('articles.show', $article->slug) }}">{{ $article->title }}</a>
          </h2>
          <p class="article-catalog-excerpt">{{ $article->excerpt }}</p>
          <div class="article-meta-row">
            <span>By {{ $article->author->name }}</span>
            <span>&bull;</span>
            <time datetime="{{ $article->published_at?->toDateString() }}">{{ $article->published_at?->format('M d, Y') }}</time>
          </div>
          <a href="{{ route('articles.show', $article->slug) }}" class="card-link">Read Full Article &rarr;</a>
        </article>
      @empty
        <p class="empty-state">No articles published yet.</p>
      @endforelse
    </div>

    @if ($articles->hasPages())
      <div class="pagination-wrapper">
        {{ $articles->links() }}
      </div>
    @endif
  </div>
</section>
@endsection
