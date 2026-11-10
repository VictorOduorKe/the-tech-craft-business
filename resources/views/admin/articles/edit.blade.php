@extends('layouts.admin')

@section('title', 'Edit Article: ' . $article->title)

@section('content')
<x-admin.edit-header
  title="Edit Article: {{ $article->title }}"
  subtitle="Update article content, categorization, and SEO metadata."
  :breadcrumbs="[
    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
    ['label' => 'Articles & Insights', 'url' => route('admin.articles.index')],
    ['label' => $article->title],
    ['label' => 'Edit'],
  ]"
  backUrl="{{ route('admin.articles.index') }}"
  backLabel="Back to Articles"
/>

<div class="content-panel edit-page-panel">
  <div class="panel-body">
    <form method="POST" action="{{ route('admin.articles.update', $article) }}">
      @csrf
      @method('PUT')

      {{-- Section 1: Identity & Categorization --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">Article Identity & Topic Area</h3>
        <p class="edit-form-section__subtitle">Specify the public headline and domain categorization.</p>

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
      </div>

      {{-- Section 2: Editorial Content --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">Editorial Content & Narrative</h3>
        <p class="edit-form-section__subtitle">Compose executive summary and full long-form technical article.</p>

        <div class="form-group">
          <label class="form-label" for="excerpt">Excerpt / Meta Summary <span class="required-indicator">*</span></label>
          <textarea id="excerpt" name="excerpt" class="form-input" rows="3" required>{{ old('excerpt', $article->excerpt) }}</textarea>
          <span class="form-help">Concise summary surfaced on index cards and social previews.</span>
        </div>

        <div class="form-group">
          <label class="form-label" for="body">Article Body (Markdown or HTML supported) <span class="required-indicator">*</span></label>
          <textarea id="body" name="body" class="form-input" rows="12" required>{{ old('body', $article->body) }}</textarea>
        </div>
      </div>

      {{-- Section 3: Search Engine Optimization --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">Search Engine Optimization (SEO)</h3>
        <p class="edit-form-section__subtitle">Optional metadata overrides for search engine indexing.</p>

        <div class="form-group">
          <label class="form-label" for="seo_title">SEO Title (Optional)</label>
          <input type="text" id="seo_title" name="seo_title" class="form-input" value="{{ old('seo_title', $article->seo_title) }}" placeholder="Custom browser tab and SERP title" />
        </div>

        <div class="form-group">
          <label class="form-label" for="seo_description">SEO Meta Description (Optional)</label>
          <textarea id="seo_description" name="seo_description" class="form-input" rows="2" placeholder="Custom snippet for search engines (defaults to excerpt if omitted)">{{ old('seo_description', $article->seo_description) }}</textarea>
        </div>
      </div>

      {{-- Section 4: Schedule & Publishing Status --}}
      <div class="edit-form-section">
        <h3 class="edit-form-section__title">Release Schedule & Publishing Status</h3>
        <p class="edit-form-section__subtitle">Configure public visibility and backdated or scheduled publication dates.</p>

        <div class="form-row--2col">
          <div class="form-group">
            <label class="form-label" for="published_at">Publication Date</label>
            <input type="datetime-local" id="published_at" name="published_at" class="form-input" value="{{ old('published_at', $article->published_at ? $article->published_at->format('Y-m-d\TH:i') : '') }}" />
          </div>

          <div class="form-group" style="justify-content: flex-end;">
            <label class="form-check" style="margin-bottom: 0.6rem;">
              <input type="checkbox" name="is_published" value="1" {{ old('is_published', $article->is_published) ? 'checked' : '' }} />
              <span>Publish immediately on public website</span>
            </label>
          </div>
        </div>
      </div>

      {{-- Dedicated Form Actions --}}
      <div class="edit-form-actions">
        <button type="submit" class="primary-button">
          <x-icon name="check" class="btn-icon" />
          <span>Save Changes</span>
        </button>
        <a href="{{ route('admin.articles.index') }}" class="secondary-button">Cancel</a>
      </div>
    </form>
  </div>
</div>
@endsection
