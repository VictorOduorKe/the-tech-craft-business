@extends('layouts.admin')

@section('title', 'Articles & Insights')

@section('content')
<div class="dashboard-header-block">
  <div>
    <h1 class="page-heading">Articles & Thought Leadership</h1>
    <p class="page-subheading">Author and manage engineering insights, architecture whitepapers, and corporate updates.</p>
  </div>
  <a href="{{ route('admin.articles.create') }}" class="primary-button">
    <x-icon name="add" class="btn-icon" />
    <span>Write Article</span>
  </a>
</div>

<div class="content-panel">
  <div class="panel-body">
    @if ($articles->isEmpty())
      <div class="empty-state">
        <p>No articles published yet. Click "Write Article" to publish engineering insights.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Title</th>
              <th>Category</th>
              <th>Author</th>
              <th>Published</th>
              <th>Status</th>
              <th style="text-align: right;">Actions</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($articles as $article)
              <tr>
                <td>
                  <strong>{{ $article->title }}</strong>
                  <div class="text-muted" style="font-size: 0.8rem; color: #64748b;">/articles/{{ $article->slug }}</div>
                </td>
                <td>{{ $article->category }}</td>
                <td>{{ $article->author ? $article->author->name : 'Staff Writer' }}</td>
                <td>{{ $article->published_at ? $article->published_at->format('M d, Y') : 'Not Set' }}</td>
                <td>
                  @if ($article->is_published)
                    <span class="status-pill status-pill--active">Published</span>
                  @else
                    <span class="status-pill" style="background: #f1f5f9; color: #475569;">Draft</span>
                  @endif
                </td>
                <td style="text-align: right;">
                  <div style="display: inline-flex; gap: 0.5rem; align-items: center;">
                    <a href="{{ route('articles.show', $article->slug) }}" target="_blank" class="secondary-button" style="padding: 0.35rem 0.65rem; font-size: 0.8rem;" title="View public article" aria-label="View public article">
                      <x-icon name="open_in_new" class="table-action-icon" ariaLabel="Open public article" />
                    </a>
                    <a href="{{ route('admin.articles.edit', $article) }}" class="secondary-button" style="padding: 0.35rem 0.65rem; font-size: 0.8rem;">
                      Edit
                    </a>
                    <form method="POST" action="{{ route('admin.articles.destroy', $article) }}" onsubmit="return confirm('Delete article \'{{ $article->title }}\'?');" style="display: inline;">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="secondary-button" style="padding: 0.35rem 0.65rem; font-size: 0.8rem; color: #dc2626; border-color: #fca5a5;">
                        Delete
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>
</div>
@endsection
