<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SocialLink;
use App\Services\BusinessSettingsService;
use App\Services\BusinessSocialLinksService;
use App\Services\IconCatalogue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        protected BusinessSettingsService $settingsService,
        protected BusinessSocialLinksService $socialLinksService
    ) {}

    public function business(): View
    {
        $all = $this->settingsService->getAll();

        $settings = [
            // General Information
            'business_name' => $all['business_name'] ?? 'TheTechCraft',
            'business_tagline' => $all['business_tagline'] ?? 'Your Business Solution Partner',
            'business_description' => $all['business_description'] ?? '',
            'business_email' => $all['business_email'] ?? ($all['contact_email'] ?? ''),
            'support_email' => $all['support_email'] ?? '',
            'business_phone' => $all['business_phone'] ?? ($all['contact_phone'] ?? ''),
            'business_whatsapp' => $all['business_whatsapp'] ?? '',
            'business_address' => $all['business_address'] ?? ($all['physical_address'] ?? ''),
            'business_city' => $all['business_city'] ?? 'Nairobi',
            'business_county' => $all['business_county'] ?? '',
            'business_country' => $all['business_country'] ?? 'Kenya',
            'business_postal_code' => $all['business_postal_code'] ?? '',
            'google_maps_url' => $all['google_maps_url'] ?? '',
            'business_office_hours' => $all['business_office_hours'] ?? ($all['office_hours'] ?? ''),

            // Hero Composition
            'hero_badge' => $all['hero_badge'] ?? ($all['hero_eyebrow'] ?? 'Technology Solutions for Modern Businesses'),
            'hero_headline' => $all['hero_headline'] ?? "We turn business challenges into\npractical technology solutions.",
            'hero_subheadline' => $all['hero_subheadline'] ?? ($all['hero_description'] ?? 'We design, develop and deliver practical digital solutions that help businesses and institutions solve challenges, improve operations and embrace new opportunities.'),
            'hero_primary_cta_text' => $all['hero_primary_cta_text'] ?? ($all['hero_primary_cta_label'] ?? 'Start a Project'),
            'hero_secondary_cta_text' => $all['hero_secondary_cta_text'] ?? ($all['hero_secondary_cta_label'] ?? 'Explore Our Solutions'),

            // SEO Meta
            'meta_title' => $all['meta_title'] ?? 'TheTechCraft | Enterprise Software & Cloud Infrastructure',
            'meta_description' => $all['meta_description'] ?? 'Elite engineering and technical consulting for enterprises in Kenya and across East Africa.',
        ];

        return view('admin.settings.business', compact('settings'));
    }

    public function updateBusiness(Request $request): RedirectResponse
    {
        $businessEmail = $request->input('business_email') ?? $request->input('contact_email');
        $businessPhone = $request->input('business_phone') ?? $request->input('contact_phone');
        $businessAddress = $request->input('business_address') ?? $request->input('physical_address');
        $businessHours = $request->input('business_office_hours') ?? $request->input('office_hours');

        $request->merge([
            'business_name' => $request->input('business_name', 'TheTechCraft'),
            'business_tagline' => $request->input('business_tagline', 'Your Business Solution Partner'),
            'business_city' => $request->input('business_city', 'Nairobi'),
            'business_country' => $request->input('business_country', 'Kenya'),
            'business_email' => $businessEmail,
            'business_phone' => $businessPhone,
            'business_address' => $businessAddress,
            'business_office_hours' => $businessHours,
        ]);

        $validated = $request->validate([
            // General Information
            'business_name' => ['required', 'string', 'max:255'],
            'business_tagline' => ['required', 'string', 'max:255'],
            'business_description' => ['nullable', 'string', 'max:1000'],
            'business_email' => ['required', 'email', 'max:255'],
            'support_email' => ['nullable', 'email', 'max:255'],
            'business_phone' => ['required', 'string', 'max:50'],
            'business_whatsapp' => ['nullable', 'string', 'max:50'],
            'business_address' => ['required', 'string', 'max:255'],
            'business_city' => ['required', 'string', 'max:100'],
            'business_county' => ['nullable', 'string', 'max:100'],
            'business_country' => ['required', 'string', 'max:100'],
            'business_postal_code' => ['nullable', 'string', 'max:50'],
            'google_maps_url' => ['nullable', 'url', 'starts_with:https://', 'max:500'],
            'business_office_hours' => ['required', 'string', 'max:255'],

            // Hero Composition
            'hero_badge' => ['required', 'string', 'max:100'],
            'hero_headline' => ['required', 'string', 'max:255'],
            'hero_subheadline' => ['required', 'string', 'max:1000'],
            'hero_primary_cta_text' => ['required', 'string', 'max:100'],
            'hero_secondary_cta_text' => ['required', 'string', 'max:100'],

            // SEO Meta
            'meta_title' => ['required', 'string', 'max:255'],
            'meta_description' => ['required', 'string', 'max:500'],
        ]);

        // Keep legacy backward-compatible alias keys synchronized
        $validated['contact_email'] = $validated['business_email'];
        $validated['contact_phone'] = $validated['business_phone'];
        $validated['physical_address'] = $validated['business_address'];
        $validated['office_hours'] = $validated['business_office_hours'];
        $validated['hero_eyebrow'] = $validated['hero_badge'];
        $validated['hero_description'] = $validated['hero_subheadline'];
        $validated['hero_primary_cta_label'] = $validated['hero_primary_cta_text'];
        $validated['hero_secondary_cta_label'] = $validated['hero_secondary_cta_text'];

        $this->settingsService->updateMany($validated, auth()->id());

        return redirect()->route('admin.settings.business')
            ->with('status', 'Business & brand settings updated successfully in MySQL!');
    }

    public function social(): View
    {
        $socialLinks = $this->socialLinksService->getAll();
        $icons = IconCatalogue::list();

        return view('admin.settings.social', compact('socialLinks', 'icons'));
    }

    public function editSocial(SocialLink $socialLink): View
    {
        $icons = IconCatalogue::list();

        return view('admin.settings.social-edit', compact('socialLink', 'icons'));
    }

    public function storeSocial(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'platform' => ['required', 'string', 'max:50'],
            'label' => ['required', 'string', 'max:100'],
            'url' => ['required', 'url', 'starts_with:https://', 'max:255'],
            'icon' => ['required', 'string', 'in:'.implode(',', IconCatalogue::list())],
            'order_index' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
        ]);

        $data = array_merge($validated, [
            'order_index' => $validated['order_index'] ?? 0,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $link = $this->socialLinksService->create($data, auth()->id());

        return redirect()->route('admin.settings.social')
            ->with('status', "Social link '{$link->label}' added successfully!");
    }

    public function updateSocial(Request $request, SocialLink $socialLink): RedirectResponse
    {
        $validated = $request->validate([
            'platform' => ['required', 'string', 'max:50'],
            'label' => ['required', 'string', 'max:100'],
            'url' => ['required', 'url', 'starts_with:https://', 'max:255'],
            'icon' => ['required', 'string', 'in:'.implode(',', IconCatalogue::list())],
            'order_index' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
        ]);

        $data = array_merge($validated, [
            'order_index' => $validated['order_index'] ?? 0,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->socialLinksService->update($socialLink, $data, auth()->id());

        return redirect()->route('admin.settings.social')
            ->with('status', "Social link '{$socialLink->label}' updated successfully!");
    }

    public function toggleSocial(SocialLink $socialLink): RedirectResponse
    {
        $updated = $this->socialLinksService->toggleActive($socialLink, auth()->id());
        $statusText = $updated->is_active ? 'activated' : 'deactivated';

        return redirect()->route('admin.settings.social')
            ->with('status', "Social link '{$socialLink->label}' {$statusText}.");
    }

    public function destroySocial(SocialLink $socialLink): RedirectResponse
    {
        $label = $socialLink->label;
        $this->socialLinksService->delete($socialLink, auth()->id());

        return redirect()->route('admin.settings.social')
            ->with('status', "Social link '{$label}' removed successfully.");
    }
}
