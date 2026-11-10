<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Inquiry;
use App\Models\Project;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ContentSeeder::class);
    }

    public function test_all_public_pages_respond_with_http_200(): void
    {
        $service = Service::first();
        $project = Project::first();
        $article = Article::first();

        $routes = [
            '/',
            '/solutions',
            "/solutions/{$service->slug}",
            '/projects',
            "/projects/{$project->slug}",
            '/about',
            '/network',
            '/network/apply/collaborator',
            '/network/apply/partner',
            '/insights',
            "/insights/{$article->slug}",
            '/contact',
            '/inquiries/status',
            '/privacy',
            '/terms',
        ];

        foreach ($routes as $route) {
            $response = $this->get($route);
            $response->assertOk();
        }
    }

    public function test_collaborator_application_stores_record_and_redirects(): void
    {
        // Explicitly open applications for this submission test
        \App\Models\CollaborationSetting::create([
            'is_open' => true,
            'required_collaborators' => 5,
        ]);

        $data = [
            'name' => 'Wanjiku Kamau',
            'email' => 'wanjiku@example.com',
            'phone' => '+254712345678',
            'website_or_portfolio' => 'https://github.com/wanjiku',
            'skills_or_services' => 'Backend Laravel, MySQL, Docker',
            'message' => 'Passionate backend engineer with 5 years experience in financial applications.',
        ];

        $response = $this->post('/network/apply/collaborator', $data);

        $response->assertRedirect('/network');
        $this->assertDatabaseHas('applications', [
            'type' => 'collaborator',
            'email' => 'wanjiku@example.com',
            'status' => 'pending',
        ]);
    }

    public function test_partner_application_stores_record_and_redirects(): void
    {
        $data = [
            'organization_name' => 'Savannah Systems Ltd',
            'name' => 'Brian Otieno',
            'email' => 'brian@savannah.co.ke',
            'phone' => '+254722334455',
            'website_or_portfolio' => 'https://savannah.co.ke',
            'skills_or_services' => 'Enterprise Hardware & SAN Storage',
            'message' => 'Looking to partner on regional government and institutional tenders.',
        ];

        $response = $this->post('/network/apply/partner', $data);

        $response->assertRedirect('/network');
        $this->assertDatabaseHas('applications', [
            'type' => 'partner',
            'organization_name' => 'Savannah Systems Ltd',
            'email' => 'brian@savannah.co.ke',
            'status' => 'pending',
        ]);
    }

    public function test_inquiry_submission_generates_reference_and_can_be_tracked(): void
    {
        $service = Service::first();

        $data = [
            'type' => 'project',
            'name' => 'Alice Kiprotich',
            'email' => 'alice@apexholdings.co.ke',
            'phone' => '+254733445566',
            'organization' => 'Apex Holdings',
            'service_id' => $service->id,
            'description' => 'We require an automated warehouse inventory management platform.',
            'timeline' => '2-3 months',
            'budget_range' => 'KES 1,000,000 - 2,000,000',
        ];

        $response = $this->post('/inquiries', $data);

        $inquiry = Inquiry::where('email', 'alice@apexholdings.co.ke')->first();
        $this->assertNotNull($inquiry);
        $this->assertStringStartsWith('INQ-', $inquiry->reference);

        $response->assertRedirect(route('inquiries.status', ['ref' => $inquiry->reference]));

        // Verify status page lookup
        $statusResponse = $this->get(route('inquiries.status', ['ref' => $inquiry->reference]));
        $statusResponse->assertOk()
            ->assertSee($inquiry->reference)
            ->assertSee('Alice Kiprotich')
            ->assertSee('Apex Holdings');
    }

    public function test_inquiry_validation_rejects_missing_required_fields(): void
    {
        $response = $this->from('/contact')->post('/inquiries', [
            'type' => 'project',
            'name' => '',
            'email' => 'invalid-email',
            'description' => '',
        ]);

        $response->assertRedirect('/contact');
        $response->assertSessionHasErrors(['name', 'email', 'description']);
    }
}
