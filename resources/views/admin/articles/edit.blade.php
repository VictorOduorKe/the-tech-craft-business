@extends('layouts.admin')

@section('title', 'Edit Article - ' . $article->title)

@section('content')
<div class="dashboard-header-block">
  <div>
    <a href="{{ route('admin.articles.index') }}" class="back-link">
      &larr; Back to Articles
    </a>
    <h1 class="page-heading">Edit Article</h1>
    <p class="page-subheading">Update article content, categorization, and SEO metadata.</p>
  </div>
</div>

<div class="content-panel" style="max-width: 900px;">
  <div class="panel-body">
    <form method="POST" action="{{ route('admin.articles.update', $article) }}">
      @csrf
      @method('PUT')

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="title">Article Title <span class="required-indicator">*</span></label>
          <input type="text" id="title" name="title" class="form-input" value="{{ old('title', $article->title) }}" required />
        </div>

        <div class="form-group">
          <label class="form-label" for="category">Category <span class="required-indicator">*</span></label>
          <select id="category" name="category" class="form-input" required>
            <option value="">Select category...</option>
            @foreach ($categories as $cat)
              <option value="{{ $cat }}" {{ old('category', $article->category) === $cat ? 'selected' : '' }}>{{ $cat }}</option>
            @endforeach
          </select>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="excerpt">Excerpt / Meta Summary <span class="required-indicator">*</span></label>
        <textarea id="excerpt" name="excerpt" class="form-input" rows="3" required>{{ old('excerpt', $article->excerpt) }}</textarea>
      </div>

      <div class="form-group">
        <label class="form-label" for="body">Article Body (Markdown or HTML supported) <span class="required-indicator">*</span></label>
        <textarea id="body" name="body" class="form-input" rows="12" required>{{ old('body', $article->body) }}</textarea>
      </div>

      <div class="form-row--2col">
        <div class="form-group">
          <label class="form-label" for="seo_title">SEO Title (Optional)</label>
          <input type="text" id="seo_title" name="seo_title" class="form-input" value="{{ old('seo_title', $article->seo_title) }}" />
        </div>

        <div class="form-group">
          <label class="form-label" for="published_at">Publication Date</label>
          <input type="datetime-local" id="published_at" name="published_at" class="form-input" value="{{ old('published_at', $article->published_at ? $article->published_at->format('Y-m-d\TH:i') : '') }}" />
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="seo_description">SEO Meta Description (Optional)</label>
        <textarea id="seo_description" name="seo_description" class="form-input" rows="2">{{ old('seo_description', $article->seo_description) }}</textarea>
      </div>

      <div class="form-group" style="margin-top: 0.5rem;">
        <label class="form-checkbox" style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
          <input type="checkbox" name="is_published" value="1" {{ old('is_published', $article->is_published) ? 'checked' : '' }} />
          <span style="font-weight: 600; color: #1e293b;">Publish immediately on public website</span>
        </label>
      </div>

      <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
        <button type="submit" class="primary-button">
          <x-icon name="check" class="btn-icon" />
          <span>Update Article</span>
        </button>
        <a href="{{ route('admin.articles.index') }}" class="secondary-button">Cancel</a>
      </div>
    </form>
  </div>
</div>
@endsection
