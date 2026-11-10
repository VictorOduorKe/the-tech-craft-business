<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Project;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoAndTelemetryTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_xml_renders_correctly(): void
    {
        $service = Service::create([
            'category' => 'Cloud Solutions',
            'name' => 'Zero Downtime Migrations',
            'slug' => 'zero-downtime-migrations',
            'icon' => 'cloud',
            'summary' => 'Live database migration solutions',
            'description' => 'Zero-downtime database and container migration methodologies.',
            'is_published' => true,
        ]);

        $project = Project::create([
            'name' => 'East African Cargo Tracking',
            'slug' => 'east-african-cargo-tracking',
            'industry' => 'Logistics',
            'summary' => 'Real-time telemetry and freight visibility',
            'status' => 'completed',
            'is_published' => true,
        ]);

        $user = User::factory()->create();

        $article = Article::create([
            'author_id' => $user->id,
            'title' => 'Scaling Distributed PostgreSQL Clusters',
            'slug' => 'scaling-distributed-postgresql-clusters',
            'category' => 'Database Engineering',
            'excerpt' => 'High availability connection pooling and replication topologies.',
            'body' => 'Detailed whitepaper on Patroni, Citus, and PgBouncer architectures.',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml');
        $response->assertSee(route('home'));
        $response->assertSee(route('solutions.show', $service->slug));
        $response->assertSee(route('projects.show', $project->slug));
        $response->assertSee(route('articles.show', $article->slug));
    }

    public function test_robots_txt_renders_disallow_rules(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $response->assertSee('User-agent: *');
        $response->assertSee('Disallow: /admin/');
        $response->assertSee('Disallow: /collaborator/');
        $response->assertSee('Disallow: /partner/');
        $response->assertSee('Sitemap:');
    }

    public function test_meta_tags_and_structured_data_are_rendered(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('<meta property="og:type" content="website" />', false);
        $response->assertSee('<meta name="twitter:card" content="summary_large_image" />', false);
        $response->assertSee('"@type": "Corporation"', false);
        $response->assertSee('"name": "TheTechCraft"', false);
    }
}
