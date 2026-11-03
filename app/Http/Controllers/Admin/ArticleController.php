<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Article;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function index(): View
    {
        $articles = Article::with('author')->latest('published_at')->latest()->get();

        return view('admin.articles.index', compact('articles'));
    }

    public function create(): View
    {
        $categories = [
            'Technology Insights',
            'Cloud Infrastructure',
            'Software Craftsmanship',
            'Industry Trends',
            'Case Studies',
            'Digital Transformation',
        ];

        return view('admin.articles.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'excerpt' => ['required', 'string', 'max:500'],
            'body' => ['required', 'string'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'is_published' => ['boolean'],
            'published_at' => ['nullable', 'date'],
        ]);

        $slug = Str::slug($validated['title']);
        $originalSlug = $slug;
        $counter = 1;
        while (Article::where('slug', $slug)->exists()) {
            $slug = "{$originalSlug}-".$counter++;
        }

        $isPublished = $request->boolean('is_published', true);
        $publishedAt = $validated['published_at'] ?? ($isPublished ? now() : null);

        $article = Article::create([
            'author_id' => $request->user()->id,
            'title' => $validated['title'],
            'slug' => $slug,
            'category' => $validated['category'],
            'excerpt' => $validated['excerpt'],
            'body' => $validated['body'],
            'seo_title' => $validated['seo_title'] ?? null,
            'seo_description' => $validated['seo_description'] ?? null,
            'is_published' => $isPublished,
            'published_at' => $publishedAt,
        ]);

        ActivityLog::log('article.created', $article);

        return redirect()->route('admin.articles.index')
            ->with('status', "Article '{$article->title}' created successfully!");
    }

    public function edit(Article $article): View
    {
        $categories = [
            'Technology Insights',
            'Cloud Infrastructure',
            'Software Craftsmanship',
            'Industry Trends',
            'Case Studies',
            'Digital Transformation',
        ];

        return view('admin.articles.edit', compact('article', 'categories'));
    }

    public function update(Request $request, Article $article): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'excerpt' => ['required', 'string', 'max:500'],
            'body' => ['required', 'string'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'is_published' => ['boolean'],
            'published_at' => ['nullable', 'date'],
        ]);

        $isPublished = $request->boolean('is_published', true);
        $publishedAt = $validated['published_at'] ?? ($isPublished && ! $article->published_at ? now() : $article->published_at);

        $article->update([
            'title' => $validated['title'],
            'category' => $validated['category'],
            'excerpt' => $validated['excerpt'],
            'body' => $validated['body'],
            'seo_title' => $validated['seo_title'] ?? null,
            'seo_description' => $validated['seo_description'] ?? null,
            'is_published' => $isPublished,
            'published_at' => $publishedAt,
        ]);

        ActivityLog::log('article.updated', $article);

        return redirect()->route('admin.articles.index')
            ->with('status', "Article '{$article->title}' updated successfully!");
    }

    public function destroy(Article $article): RedirectResponse
    {
        $title = $article->title;
        $article->delete();

        ActivityLog::log('article.deleted', null, ['title' => $title]);

        return redirect()->route('admin.articles.index')
            ->with('status', "Article '{$title}' deleted successfully.");
    }
}
