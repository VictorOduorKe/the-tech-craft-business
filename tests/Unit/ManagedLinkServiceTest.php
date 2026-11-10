<?php

namespace Tests\Unit;

use App\Models\ManagedLink;
use App\Services\ManagedLinkService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ManagedLinkServiceTest extends TestCase
{
    use RefreshDatabase;

    private ManagedLinkService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(ManagedLinkService::class);
    }

    public function test_is_valid_safe_url_accepts_valid_protocols(): void
    {
        $this->assertTrue(ManagedLinkService::isValidSafeUrl('https://thetechcraft.co.ke'));
        $this->assertTrue(ManagedLinkService::isValidSafeUrl('http://example.com/test'));
        $this->assertTrue(ManagedLinkService::isValidSafeUrl('mailto:info@thetechcraft.co.ke'));
        $this->assertTrue(ManagedLinkService::isValidSafeUrl('tel:+254700000000'));
        $this->assertTrue(ManagedLinkService::isValidSafeUrl('/solutions'));
        $this->assertTrue(ManagedLinkService::isValidSafeUrl('/contact?ref=footer'));
    }

    public function test_is_valid_safe_url_rejects_malicious_protocols(): void
    {
        $this->assertFalse(ManagedLinkService::isValidSafeUrl('javascript:alert(document.cookie)'));
        $this->assertFalse(ManagedLinkService::isValidSafeUrl('JAVASCRIPT:alert(1)'));
        $this->assertFalse(ManagedLinkService::isValidSafeUrl('data:text/html,<script>alert(1)</script>'));
        $this->assertFalse(ManagedLinkService::isValidSafeUrl('vbscript:msgbox(1)'));
        $this->assertFalse(ManagedLinkService::isValidSafeUrl('file:///etc/passwd'));
        $this->assertFalse(ManagedLinkService::isValidSafeUrl('//protocol-relative-untrusted.com'));
    }

    public function test_model_safe_url_accessor_neutralizes_malicious_content(): void
    {
        $link = new ManagedLink([
            'name' => 'Malicious Probe',
            'url' => 'javascript:alert(1)',
            'category' => 'custom',
        ]);

        $this->assertSame('#unsafe-link-blocked', $link->safe_url);

        $safeLink = new ManagedLink([
            'name' => 'Safe Link',
            'url' => 'https://thetechcraft.co.ke/about',
            'category' => 'website',
        ]);

        $this->assertSame('https://thetechcraft.co.ke/about', $safeLink->safe_url);
    }

    public function test_model_target_and_rel_attributes_for_new_tab(): void
    {
        $newTabLink = new ManagedLink([
            'name' => 'External Partner',
            'url' => 'https://external-partner.com',
            'open_in_new_tab' => true,
        ]);

        $this->assertSame('_blank', $newTabLink->target);
        $this->assertSame('noopener noreferrer', $newTabLink->rel);

        $internalLink = new ManagedLink([
            'name' => 'Contact Page',
            'url' => '/contact',
            'open_in_new_tab' => false,
        ]);

        $this->assertSame('_self', $internalLink->target);
        $this->assertNull($internalLink->rel);
    }

    public function test_model_auto_generates_unique_slug_from_name(): void
    {
        $link1 = ManagedLink::create([
            'name' => 'Support Center',
            'url' => 'https://support.thetechcraft.co.ke',
            'category' => 'contact',
        ]);

        $this->assertSame('support-center', $link1->slug);

        $link2 = ManagedLink::create([
            'name' => 'Support Center',
            'url' => 'https://support2.thetechcraft.co.ke',
            'category' => 'contact',
        ]);

        $this->assertSame('support-center-2', $link2->slug);
    }

    public function test_scopes_filter_active_category_and_ordered(): void
    {
        ManagedLink::create([
            'name' => 'Active Social B',
            'url' => 'https://x.com/thetechcraft',
            'category' => 'social',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        ManagedLink::create([
            'name' => 'Active Social A',
            'url' => 'https://linkedin.com/company/thetechcraft',
            'category' => 'social',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        ManagedLink::create([
            'name' => 'Inactive Social',
            'url' => 'https://facebook.com/thetechcraft',
            'category' => 'social',
            'sort_order' => 3,
            'is_active' => false,
        ]);

        ManagedLink::create([
            'name' => 'Active Website',
            'url' => '/solutions',
            'category' => 'website',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $activeSocial = ManagedLink::query()->active()->category('social')->ordered()->get();

        $this->assertCount(2, $activeSocial);
        $this->assertSame('Active Social A', $activeSocial->first()->name);
        $this->assertSame('Active Social B', $activeSocial->last()->name);
    }

    public function test_scope_search_matches_query_terms(): void
    {
        ManagedLink::create([
            'name' => 'GitHub Repositories',
            'url' => 'https://github.com/thetechcraft',
            'category' => 'social',
            'display_label' => 'Open Source Repos',
            'description' => 'Public source code',
        ]);

        ManagedLink::create([
            'name' => 'LinkedIn Company',
            'url' => 'https://linkedin.com/company/thetechcraft',
            'category' => 'social',
        ]);

        $this->assertCount(1, ManagedLink::query()->search('repos')->get());
        $this->assertCount(1, ManagedLink::query()->search('github.com')->get());
        $this->assertCount(2, ManagedLink::query()->search('thetechcraft')->get());
        $this->assertCount(0, ManagedLink::query()->search('nonexistent-term')->get());
    }

    public function test_service_crud_and_cache_management(): void
    {
        Cache::flush();

        $link = $this->service->create([
            'name' => 'Advisory Desk',
            'url' => 'mailto:advisory@thetechcraft.co.ke',
            'category' => 'contact',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('managed_links', ['name' => 'Advisory Desk']);
        $this->assertTrue($this->service->getActive()->contains('id', $link->id));

        // Toggle active
        $this->service->toggleActive($link);
        $this->assertFalse($link->fresh()->is_active);
        $this->assertFalse($this->service->getActive()->contains('id', $link->id));

        // Update
        $this->service->update($link, ['display_label' => 'Technical Advisory']);
        $this->assertSame('Technical Advisory', $link->fresh()->display_label);

        // Delete
        $this->service->delete($link);
        $this->assertDatabaseMissing('managed_links', ['id' => $link->id]);
    }
}
