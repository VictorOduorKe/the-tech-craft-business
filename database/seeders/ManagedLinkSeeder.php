<?php

namespace Database\Seeders;

use App\Models\ManagedLink;
use App\Models\SocialLink;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ManagedLinkSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Migrate from existing social_links table if records exist
        if (Schema::hasTable('social_links')) {
            $existingSocials = SocialLink::all();
            foreach ($existingSocials as $social) {
                ManagedLink::updateOrCreate(
                    ['slug' => Str::slug('social-' . ($social->platform ?: 'link-' . $social->id))],
                    [
                        'name' => $social->platform ?: 'Social Link',
                        'url' => $social->url,
                        'category' => 'social',
                        'icon' => $social->icon ?: 'link',
                        'display_label' => $social->label ?: $social->platform,
                        'open_in_new_tab' => true,
                        'is_active' => (bool) $social->is_active,
                        'sort_order' => (int) ($social->order_index ?? 0),
                        'description' => 'Migrated from social media settings',
                    ]
                );
            }
        }

        // 2. Default essential links across core categories
        $defaultLinks = [
            // Social Media (fallback defaults if not already migrated)
            [
                'name' => 'LinkedIn',
                'slug' => 'social-linkedin',
                'url' => 'https://linkedin.com/company/thetechcraft',
                'category' => 'social',
                'icon' => 'link',
                'display_label' => 'Follow us on LinkedIn',
                'open_in_new_tab' => true,
                'is_active' => true,
                'sort_order' => 1,
                'description' => 'Official corporate LinkedIn profile',
            ],
            [
                'name' => 'GitHub',
                'slug' => 'social-github',
                'url' => 'https://github.com/thetechcraft',
                'category' => 'social',
                'icon' => 'code',
                'display_label' => 'View our GitHub repositories',
                'open_in_new_tab' => true,
                'is_active' => true,
                'sort_order' => 2,
                'description' => 'Open source projects and code examples',
            ],
            [
                'name' => 'X (Twitter)',
                'slug' => 'social-x',
                'url' => 'https://x.com/thetechcraft',
                'category' => 'social',
                'icon' => 'link',
                'display_label' => 'Follow us on X',
                'open_in_new_tab' => true,
                'is_active' => true,
                'sort_order' => 3,
                'description' => 'Latest engineering updates and technology threads',
            ],

            // Website / Navigation
            [
                'name' => 'Our Practice Areas & Solutions',
                'slug' => 'nav-solutions',
                'url' => '/solutions',
                'category' => 'website',
                'icon' => 'business',
                'display_label' => 'Solutions',
                'open_in_new_tab' => false,
                'is_active' => true,
                'sort_order' => 1,
                'description' => 'Overview of engineering, cloud, infrastructure and advisory services',
            ],
            [
                'name' => 'Project Portfolio',
                'slug' => 'nav-projects',
                'url' => '/projects',
                'category' => 'portfolio',
                'icon' => 'work',
                'display_label' => 'Project Portfolio',
                'open_in_new_tab' => false,
                'is_active' => true,
                'sort_order' => 2,
                'description' => 'Delivered enterprise projects and case studies',
            ],
            [
                'name' => 'Collaborator Roster & Network',
                'slug' => 'nav-network',
                'url' => '/network',
                'category' => 'partnerships',
                'icon' => 'handshake',
                'display_label' => 'Collaborator Directory',
                'open_in_new_tab' => false,
                'is_active' => true,
                'sort_order' => 3,
                'description' => 'Verified network of independent consultants and enterprise partners',
            ],
            [
                'name' => 'Articles & Technology Insights',
                'slug' => 'nav-articles',
                'url' => '/articles',
                'category' => 'website',
                'icon' => 'article',
                'display_label' => 'Insights & Articles',
                'open_in_new_tab' => false,
                'is_active' => true,
                'sort_order' => 4,
                'description' => 'Engineering thought leadership and technical deep-dives',
            ],

            // Contact & Inquiries
            [
                'name' => 'Public Inquiry Tracker',
                'slug' => 'contact-inquiry-status',
                'url' => '/inquiries/status',
                'category' => 'contact',
                'icon' => 'search',
                'display_label' => 'Track Inquiry Status',
                'open_in_new_tab' => false,
                'is_active' => true,
                'sort_order' => 1,
                'description' => 'Real-time client tracking page for submitted service requests',
            ],
            [
                'name' => 'Request Consultation',
                'slug' => 'contact-consultation',
                'url' => '/contact',
                'category' => 'contact',
                'icon' => 'mail',
                'display_label' => 'Request Consultation',
                'open_in_new_tab' => false,
                'is_active' => true,
                'sort_order' => 2,
                'description' => 'Direct contact form to engage our senior architects',
            ],
        ];

        foreach ($defaultLinks as $linkData) {
            ManagedLink::firstOrCreate(
                ['slug' => $linkData['slug']],
                $linkData
            );
        }
    }
}
