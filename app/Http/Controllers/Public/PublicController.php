<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Article;
use App\Models\CollaborationSetting;
use App\Models\CollaboratorProfile;
use App\Models\Founder;
use App\Models\Inquiry;
use App\Models\PartnerProfile;
use App\Models\Project;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\SocialLink;
use App\Models\Testimonial;
use App\Services\BusinessAddressService;
use App\Services\BusinessSettingsService;
use App\Services\BusinessSocialLinksService;
use App\Services\ManagedLinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function home(): View
    {
        $services = Service::where('is_published', true)->orderBy('order_index')->take(6)->get();
        $projects = Project::with(['images', 'featuredImage'])->where('is_published', true)->orderBy('order_index')->take(3)->get();
        $testimonials = Testimonial::where('is_published', true)->orderBy('order_index')->take(3)->get();
        $articles = Article::where('is_published', true)->latest('published_at')->take(3)->get();
        $managedSocial = app(ManagedLinkService::class)->getSocialLinks();
        $socialLinks = $managedSocial->isNotEmpty() ? $managedSocial : app(BusinessSocialLinksService::class)->getActive();

        $allSettings = app(BusinessSettingsService::class)->getAll();
        $primaryAddress = app(BusinessAddressService::class)->getPrimary();

        $settings = [
            'headline' => $allSettings['hero_headline'] ?? null,
            'eyebrow' => $allSettings['hero_badge'] ?? ($allSettings['hero_eyebrow'] ?? null),
            'description' => $allSettings['hero_subheadline'] ?? ($allSettings['hero_description'] ?? null),
            'primary_cta' => $allSettings['hero_primary_cta_text'] ?? ($allSettings['hero_primary_cta_label'] ?? null),
            'secondary_cta' => $allSettings['hero_secondary_cta_text'] ?? ($allSettings['hero_secondary_cta_label'] ?? null),
            'contact_email' => $allSettings['business_email'] ?? ($allSettings['contact_email'] ?? null),
            'contact_phone' => $allSettings['business_phone'] ?? ($allSettings['contact_phone'] ?? null),
            'contact_address' => $primaryAddress?->formatted_address ?? ($allSettings['business_address'] ?? null),
        ];

        return view('pages.home', compact('services', 'projects', 'testimonials', 'articles', 'socialLinks', 'settings'));
    }

    public function solutions(): View
    {
        $services = Service::where('is_published', true)->orderBy('order_index')->get();

        return view('pages.solutions', compact('services'));
    }

    public function solutionDetail(string $slug): View
    {
        $service = Service::where('slug', $slug)->where('is_published', true)->firstOrFail();
        $relatedProjects = $service->projects()->where('is_published', true)->take(3)->get();

        return view('pages.solution-detail', compact('service', 'relatedProjects'));
    }

    public function projects(): View
    {
        $projects = Project::with(['images', 'featuredImage'])
            ->where('is_published', true)
            ->orderBy('order_index')
            ->get();

        return view('pages.projects', compact('projects'));
    }

    public function projectDetail(string $slug): View
    {
        $project = Project::with(['services', 'client', 'images', 'featuredImage'])
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        return view('pages.project-detail', compact('project'));
    }

    public function about(): View
    {
        $allSettings = app(BusinessSettingsService::class)->getAll();
        $primaryAddress = app(BusinessAddressService::class)->getPrimary();

        $settings = [
            'name' => $allSettings['business_name'] ?? 'TheTechCraft',
            'tagline' => $allSettings['business_tagline'] ?? null,
            'address' => $primaryAddress?->formatted_address ?? ($allSettings['business_address'] ?? null),
            'phone' => $allSettings['business_phone'] ?? null,
            'email' => $allSettings['business_email'] ?? null,
            'office_hours' => $allSettings['business_office_hours'] ?? null,
        ];

        $founders = Founder::with(['socialLinks', 'portfolioLinks'])
            ->active()
            ->ordered()
            ->get();

        return view('pages.about', compact('settings', 'founders'));
    }

    public function network(): View
    {
        $collaborators = CollaboratorProfile::with('user')
            ->where('is_published', true)
            ->whereHas('user', fn ($q) => $q->whereNull('deleted_at'))
            ->get();

        $partners = PartnerProfile::where('is_published', true)
            ->whereHas('user', fn ($q) => $q->whereNull('deleted_at'))
            ->get();

        return view('pages.network', compact('collaborators', 'partners'));
    }

    public function applyCollaborator(): View
    {
        $setting = CollaborationSetting::current();
        $isOpen = CollaborationSetting::isOpen();
        $status = $setting->getStatusString();

        $closedMessage = ($status === 'CAPACITY REACHED')
            ? 'Thank you for your interest in collaborating with TheTechCraft. We have currently reached our collaboration capacity and are no longer accepting applications.'
            : 'Collaboration applications are currently closed. We are not accepting new collaboration applications at this time. Please check back when the next opportunity becomes available.';

        return view('pages.apply-collaborator', compact('setting', 'isOpen', 'status', 'closedMessage'));
    }

    public function submitCollaboratorApplication(Request $request): RedirectResponse|Response
    {
        if (! CollaborationSetting::isOpen()) {
            $setting = CollaborationSetting::current();
            $status = $setting->getStatusString();
            $message = ($status === 'CAPACITY REACHED')
                ? 'Thank you for your interest in collaborating with TheTechCraft. We have currently reached our collaboration capacity and are no longer accepting applications.'
                : 'Collaboration applications are currently closed. We are not accepting new collaboration applications at this time. Please check back when the next opportunity becomes available.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'status' => $status,
                ], 403);
            }

            return response()->view('pages.apply-collaborator', [
                'setting' => $setting,
                'isOpen' => false,
                'status' => $status,
                'closedMessage' => $message,
                'error' => $message,
            ], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'website_or_portfolio' => ['nullable', 'url', 'max:255'],
            'skills_or_services' => ['required', 'string', 'max:1000'],
            'message' => ['required', 'string', 'max:3000'],
            'resume' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        ]);

        $resumePath = null;
        if ($request->hasFile('resume')) {
            $resumePath = $request->file('resume')->store('private/resumes', 'local');
        }

        $application = Application::create([
            'type' => 'collaborator',
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'website_or_portfolio' => $validated['website_or_portfolio'] ?? null,
            'skills_or_services' => $validated['skills_or_services'],
            'message' => $validated['message'],
            'resume_path' => $resumePath,
            'status' => 'pending',
        ]);

        ActivityLog::log('application.submitted', $application, [
            'type' => 'collaborator',
            'email' => $validated['email'],
        ]);

        return redirect()->route('network.index')->with('status', 'Your collaborator application has been submitted successfully! Our team will review your credentials and contact you with an invitation link.');
    }

    public function applyPartner(): View
    {
        return view('pages.apply-partner');
    }

    public function submitPartnerApplication(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'organization_name' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'website_or_portfolio' => ['nullable', 'url', 'max:255'],
            'skills_or_services' => ['required', 'string', 'max:1000'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        $application = Application::create([
            'type' => 'partner',
            'organization_name' => $validated['organization_name'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'website_or_portfolio' => $validated['website_or_portfolio'] ?? null,
            'skills_or_services' => $validated['skills_or_services'],
            'message' => $validated['message'],
            'status' => 'pending',
        ]);

        ActivityLog::log('application.submitted', $application, [
            'type' => 'partner',
            'organization' => $validated['organization_name'],
        ]);

        return redirect()->route('network.index')->with('status', 'Your business partnership application has been received! Our business development team will review your proposal and get in touch.');
    }

    public function articles(): View
    {
        $articles = Article::with('author')->where('is_published', true)->latest('published_at')->paginate(9);

        return view('pages.articles', compact('articles'));
    }

    public function articleDetail(string $slug): View
    {
        $article = Article::with('author')->where('slug', $slug)->where('is_published', true)->firstOrFail();

        return view('pages.article-detail', compact('article'));
    }

    public function contact(): View
    {
        $services = Service::where('is_published', true)->orderBy('order_index')->get();
        $allSettings = app(BusinessSettingsService::class)->getAll();
        $primaryAddress = app(BusinessAddressService::class)->getPrimary();
        $addresses = app(BusinessAddressService::class)->getActive();

        $settings = [
            'address' => $primaryAddress?->formatted_address ?? ($allSettings['business_address'] ?? null),
            'phone' => $allSettings['business_phone'] ?? null,
            'whatsapp' => $allSettings['business_whatsapp'] ?? null,
            'email' => $allSettings['business_email'] ?? null,
            'hours' => $allSettings['business_office_hours'] ?? null,
        ];

        return view('pages.contact', compact('services', 'settings', 'addresses'));
    }

    public function submitInquiry(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:general,project'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'organization' => ['nullable', 'string', 'max:255'],
            'service_id' => ['nullable', 'exists:services,id'],
            'description' => ['required', 'string', 'max:5000'],
            'timeline' => ['nullable', 'string', 'max:100'],
            'budget_range' => ['nullable', 'string', 'max:100'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,png,jpg,webp', 'max:10240'],
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('private/inquiries', 'local');
        }

        $reference = Inquiry::generateReference();

        $inquiry = Inquiry::create([
            'reference' => $reference,
            'type' => $validated['type'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'organization' => $validated['organization'] ?? null,
            'service_id' => $validated['service_id'] ?? null,
            'description' => $validated['description'],
            'timeline' => $validated['timeline'] ?? null,
            'budget_range' => $validated['budget_range'] ?? null,
            'attachment_path' => $attachmentPath,
            'status' => 'new',
        ]);

        ActivityLog::log('inquiry.submitted', $inquiry, [
            'reference' => $reference,
            'email' => $validated['email'],
        ]);

        return redirect()->route('inquiries.status', ['ref' => $reference])
            ->with('status', "Your inquiry has been received! Your tracking reference code is {$reference}.");
    }

    public function inquiryStatus(Request $request): View
    {
        $reference = $request->query('ref');
        $inquiry = null;

        if ($reference) {
            $inquiry = Inquiry::with('service')->where('reference', $reference)->first();
        }

        return view('pages.inquiry-status', compact('reference', 'inquiry'));
    }

    public function privacy(): View
    {
        return view('pages.privacy');
    }

    public function terms(): View
    {
        return view('pages.terms');
    }
}
