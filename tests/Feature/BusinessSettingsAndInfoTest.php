<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\ActivityLog;
use App\Models\BusinessAddress;
use App\Models\SiteSetting;
use App\Models\SocialLink;
use App\Models\User;
use App\Services\BusinessAddressService;
use App\Services\BusinessSettingsService;
use App\Services\BusinessSocialLinksService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class BusinessSettingsAndInfoTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private User $standardUser;
    private BusinessSettingsService $settingsService;
    private BusinessAddressService $addressService;
    private BusinessSocialLinksService $socialService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => UserRole::SUPER_ADMIN,
            'status' => UserStatus::ACTIVE,
        ]);

        $this->standardUser = User::factory()->create([
            'role' => UserRole::COLLABORATOR,
            'status' => UserStatus::ACTIVE,
        ]);

        $this->settingsService = app(BusinessSettingsService::class);
        $this->addressService = app(BusinessAddressService::class);
        $this->socialService = app(BusinessSocialLinksService::class);

        // Ensure clean caches
        $this->settingsService->clearCache();
        $this->addressService->clearCache();
        $this->socialService->clearCache();
    }

    /**
     * 1. Business settings are loaded from MySQL and cached.
     */
    public function test_business_settings_are_retrieved_from_mysql(): void
    {
        SiteSetting::updateOrCreate(['key' => 'business_name'], ['value' => 'Apex Tech Solutions', 'group' => 'business']);
        SiteSetting::updateOrCreate(['key' => 'business_email'], ['value' => 'contact@apextech.co.ke', 'group' => 'business']);

        $this->settingsService->clearCache();

        $this->assertEquals('Apex Tech Solutions', $this->settingsService->get('business_name'));
        $this->assertEquals('contact@apextech.co.ke', $this->settingsService->get('business_email'));
    }

    /**
     * 2. Admin can update business settings and cache is invalidated.
     */
    public function test_admin_can_update_business_settings_and_cache_invalidates(): void
    {
        $payload = [
            'business_name' => 'TheTechCraft Ltd',
            'business_tagline' => 'Engineering Excellence for Africa',
            'business_description' => 'Leading enterprise digital consultancy.',
            'business_email' => 'corp@thetechcraft.co.ke',
            'support_email' => 'support@thetechcraft.co.ke',
            'business_phone' => '+254 711 222 333',
            'business_whatsapp' => '+254 711 222 334',
            'business_address' => '14 Riverside Drive, Hanover Block',
            'business_city' => 'Nairobi',
            'business_county' => 'Nairobi County',
            'business_country' => 'Kenya',
            'business_postal_code' => '00200',
            'google_maps_url' => 'https://maps.google.com/?q=Nairobi',
            'business_office_hours' => 'Mon - Fri: 8:00 AM - 5:00 PM EAT',
            'hero_badge' => 'Pioneering Technology Systems',
            'hero_headline' => 'Next-Generation Enterprise Architecture',
            'hero_subheadline' => 'Delivering resilient software and mission-critical cloud solutions.',
            'hero_primary_cta_text' => 'Initiate Engagement',
            'hero_secondary_cta_text' => 'Review Case Studies',
            'meta_title' => 'TheTechCraft | Premier Technology Partner',
            'meta_description' => 'Enterprise software and infrastructure engineering.',
        ];

        $response = $this->actingAs($this->admin)
            ->put(route('admin.settings.business.update'), $payload);

        $response->assertRedirect(route('admin.settings.business'));
        $response->assertSessionHas('status');

        $this->assertEquals('TheTechCraft Ltd', $this->settingsService->get('business_name'));
        $this->assertEquals('corp@thetechcraft.co.ke', $this->settingsService->get('business_email'));
        $this->assertEquals('+254 711 222 333', $this->settingsService->get('business_phone'));

        // Verify activity log recorded the modification
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->admin->id,
            'action' => 'update_business_settings',
        ]);
    }

    /**
     * 3. Business address CRUD and primary toggle.
     */
    public function test_business_address_management_and_primary_switch(): void
    {
        // 1. Create first address as primary
        $address1 = $this->addressService->create([
            'address_label' => 'Main Innovation Center',
            'address_line' => 'Westlands Commercial Hub',
            'city' => 'Nairobi',
            'county' => 'Nairobi',
            'country' => 'Kenya',
            'postal_code' => '00100',
            'phone' => '+254 700 111 222',
            'email' => 'westlands@thetechcraft.co.ke',
            'map_url' => 'https://maps.google.com/?q=Westlands',
            'is_primary' => true,
            'is_active' => true,
            'display_order' => 1,
        ], $this->admin->id);

        $this->assertTrue($address1->fresh()->is_primary);
        $this->assertEquals($address1->id, $this->addressService->getPrimary()->id);

        // 2. Create second address and mark it as primary
        $address2 = $this->addressService->create([
            'address_label' => 'Mombasa Regional Branch',
            'address_line' => 'Nyali City Mall, 3rd Floor',
            'city' => 'Mombasa',
            'county' => 'Mombasa',
            'country' => 'Kenya',
            'postal_code' => '80100',
            'phone' => '+254 700 333 444',
            'email' => 'mombasa@thetechcraft.co.ke',
            'map_url' => 'https://maps.google.com/?q=Mombasa',
            'is_primary' => true,
            'is_active' => true,
            'display_order' => 2,
        ], $this->admin->id);

        // First address must now have is_primary = false
        $this->assertFalse($address1->fresh()->is_primary);
        $this->assertTrue($address2->fresh()->is_primary);
        $this->assertEquals($address2->id, $this->addressService->getPrimary()->id);

        // 3. Switch primary back via controller action
        $switchResponse = $this->actingAs($this->admin)
            ->post(route('admin.settings.addresses.primary', $address1));

        $switchResponse->assertRedirect(route('admin.settings.addresses'));
        $this->assertTrue($address1->fresh()->is_primary);
        $this->assertFalse($address2->fresh()->is_primary);

        // 4. Toggle active status
        $toggleResponse = $this->actingAs($this->admin)
            ->post(route('admin.settings.addresses.toggle', $address2));

        $toggleResponse->assertRedirect(route('admin.settings.addresses'));
        $this->assertFalse($address2->fresh()->is_active);

        // 5. Delete address
        $deleteResponse = $this->actingAs($this->admin)
            ->delete(route('admin.settings.addresses.destroy', $address2));

        $deleteResponse->assertRedirect(route('admin.settings.addresses'));
        $this->assertDatabaseMissing('business_addresses', ['id' => $address2->id]);
    }

    /**
     * 4. Social media CRUD, active toggle, and HTTPS enforcement.
     */
    public function test_social_media_crud_and_https_validation(): void
    {
        // Invalid non-HTTPS URL should fail validation
        $invalidResponse = $this->actingAs($this->admin)
            ->post(route('admin.settings.social.store'), [
                'platform' => 'InsecurePlatform',
                'label' => 'Insecure Link',
                'url' => 'http://insecure-link.com/profile',
                'icon' => 'link',
                'order_index' => 1,
            ]);

        $invalidResponse->assertSessionHasErrors(['url']);

        // Valid HTTPS URL succeeds
        $validResponse = $this->actingAs($this->admin)
            ->post(route('admin.settings.social.store'), [
                'platform' => 'LinkedIn',
                'label' => 'TheTechCraft on LinkedIn',
                'url' => 'https://linkedin.com/company/thetechcraft-official',
                'icon' => 'linkedin',
                'order_index' => 1,
                'is_active' => 1,
            ]);

        $validResponse->assertRedirect(route('admin.settings.social'));

        $link = SocialLink::where('url', 'https://linkedin.com/company/thetechcraft-official')->first();
        $this->assertNotNull($link);
        $this->assertTrue($link->is_active);

        // Toggle link active status
        $toggleResponse = $this->actingAs($this->admin)
            ->post(route('admin.settings.social.toggle', $link));

        $toggleResponse->assertRedirect(route('admin.settings.social'));
        $this->assertFalse($link->fresh()->is_active);

        // Deactivated link should not appear in active links
        $activeLinks = $this->socialService->getActive();
        $this->assertFalse($activeLinks->contains('id', $link->id));
    }

    /**
     * 5. Public pages render database-driven business info.
     */
    public function test_public_pages_render_database_driven_business_info(): void
    {
        // Configure specific unique values
        SiteSetting::updateOrCreate(['key' => 'business_name'], ['value' => 'TheTechCraft Corporation']);
        SiteSetting::updateOrCreate(['key' => 'business_email'], ['value' => 'corporate-test@thetechcraft.co.ke']);
        SiteSetting::updateOrCreate(['key' => 'business_phone'], ['value' => '+254 788 999 000']);
        SiteSetting::updateOrCreate(['key' => 'business_office_hours'], ['value' => 'Mon - Sat: 7:30 AM - 6:00 PM EAT']);

        $uniqueAddress = BusinessAddress::create([
            'address_label' => 'Global Technology HQ',
            'address_line' => 'One Riverside Drive, Penthouse Level',
            'city' => 'Nairobi',
            'county' => 'Nairobi',
            'country' => 'Kenya',
            'phone' => '+254 788 999 000',
            'email' => 'corporate-test@thetechcraft.co.ke',
            'map_url' => 'https://maps.google.com/?q=Riverside+Nairobi',
            'is_primary' => true,
            'is_active' => true,
            'display_order' => 1,
        ]);

        $uniqueSocial = SocialLink::create([
            'platform' => 'YouTube',
            'label' => 'TheTechCraft Engineering Channel',
            'url' => 'https://youtube.com/@TheTechCraftOfficial',
            'icon' => 'video',
            'order_index' => 1,
            'is_active' => true,
        ]);

        $this->settingsService->clearCache();
        $this->addressService->clearCache();
        $this->socialService->clearCache();

        // 1. Check Homepage
        $homeResponse = $this->get(route('home'));
        $homeResponse->assertOk();
        $homeResponse->assertSee('corporate-test@thetechcraft.co.ke');
        $homeResponse->assertSee('https://youtube.com/@TheTechCraftOfficial');
        $homeResponse->assertSee('One Riverside Drive, Penthouse Level');

        // 2. Check Contact Page
        $contactResponse = $this->get(route('contact'));
        $contactResponse->assertOk();
        $contactResponse->assertSee('Global Technology HQ');
        $contactResponse->assertSee('One Riverside Drive, Penthouse Level');
        $contactResponse->assertSee('corporate-test@thetechcraft.co.ke');
        $contactResponse->assertSee('+254 788 999 000');
        $contactResponse->assertSee('Mon - Sat: 7:30 AM - 6:00 PM EAT');

        // 3. Check About Page
        $aboutResponse = $this->get(route('about'));
        $aboutResponse->assertOk();
        $aboutResponse->assertSee('TheTechCraft Corporation');
        $aboutResponse->assertSee('One Riverside Drive, Penthouse Level');
    }

    /**
     * 6. Non-administrators cannot modify business settings.
     */
    public function test_non_administrator_cannot_access_or_modify_settings(): void
    {
        // Guest redirected to login
        $this->get(route('admin.settings.business'))->assertRedirect(route('login'));
        $this->get(route('admin.settings.addresses'))->assertRedirect(route('login'));
        $this->get(route('admin.settings.social'))->assertRedirect(route('login'));

        // Collaborator gets 403 Forbidden
        $this->actingAs($this->standardUser)
            ->get(route('admin.settings.business'))
            ->assertForbidden();

        $this->actingAs($this->standardUser)
            ->get(route('admin.settings.addresses'))
            ->assertForbidden();

        $this->actingAs($this->standardUser)
            ->get(route('admin.settings.social'))
            ->assertForbidden();
    }
}

