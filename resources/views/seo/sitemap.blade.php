{!! '<' . '?xml version="1.0" encoding="UTF-8"?' . '>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  @foreach ($staticPages as $url)
    <url>
      <loc>{{ $url }}</loc>
      <changefreq>{{ $url === route('home') ? 'daily' : 'weekly' }}</changefreq>
      <priority>{{ $url === route('home') ? '1.0' : '0.8' }}</priority>
    </url>
  @endforeach

  @foreach ($services as $service)
    <url>
      <loc>{{ route('solutions.show', $service->slug) }}</loc>
      <lastmod>{{ $service->updated_at->toAtomString() }}</lastmod>
      <changefreq>weekly</changefreq>
      <priority>0.9</priority>
    </url>
  @endforeach

  @foreach ($projects as $project)
    <url>
      <loc>{{ route('projects.show', $project->slug) }}</loc>
      <lastmod>{{ $project->updated_at->toAtomString() }}</lastmod>
      <changefreq>monthly</changefreq>
      <priority>0.7</priority>
    </url>
  @endforeach

  @foreach ($articles as $article)
    <url>
      <loc>{{ route('articles.show', $article->slug) }}</loc>
      <lastmod>{{ ($article->published_at ?? $article->updated_at)->toAtomString() }}</lastmod>
      <changefreq>monthly</changefreq>
      <priority>0.7</priority>
    </url>
  @endforeach
</urlset>
