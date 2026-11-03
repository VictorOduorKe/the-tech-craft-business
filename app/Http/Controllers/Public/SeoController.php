<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $services = Service::where('is_published', true)->orderBy('order_index')->get();
        $projects = Project::where('is_published', true)->orderBy('order_index')->get();
        $articles = Article::where('is_published', true)->whereNotNull('published_at')->latest('published_at')->get();

        $staticPages = [
            route('home'),
            route('about'),
            route('solutions.index'),
            route('projects.index'),
            route('network.index'),
            route('network.apply.collaborator'),
            route('network.apply.partner'),
            route('articles.index'),
            route('contact'),
            route('privacy'),
            route('terms'),
        ];

        $content = view('seo.sitemap', compact('staticPages', 'services', 'projects', 'articles'))->render();

        return response($content, 200, [
            'Content-Type' => 'application/xml',
        ]);
    }

    public function robots(): Response
    {
        $appUrl = config('app.url', 'https://business.thetechcraft.co.ke');
        $sitemapUrl = "{$appUrl}/sitemap.xml";

        $content = <<<TXT
User-agent: *
Allow: /
Disallow: /admin/
Disallow: /collaborator/
Disallow: /partner/
Disallow: /api/
Disallow: /storage/projects/

Sitemap: {$sitemapUrl}
TXT;

        return response($content, 200, [
            'Content-Type' => 'text/plain',
        ]);
    }
}
