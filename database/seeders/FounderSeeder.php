<?php

namespace Database\Seeders;

use App\Models\Founder;
use Illuminate\Database\Seeder;

class FounderSeeder extends Seeder
{
    /**
     * Seed initial leadership profiles in MySQL.
     */
    public function run(): void
    {
        $alex = Founder::firstOrCreate(
            ['name' => 'Alex Ndegwa'],
            [
                'role' => 'Founder & Principal Systems Architect',
                'short_description' => 'Systems engineer dedicated to designing high-reliability distributed engines, cloud infrastructure, and technical delivery frameworks.',
                'display_order' => 1,
                'is_active' => true,
            ]
        );

        if ($alex->wasRecentlyCreated || $alex->socialLinks()->count() === 0) {
            $alex->socialLinks()->createMany([
                [
                    'platform_name' => 'LinkedIn',
                    'profile_url' => 'https://linkedin.com/company/thetechcraft',
                    'icon_identifier' => 'linkedin',
                    'accessible_label' => 'Alex Ndegwa on LinkedIn',
                    'display_order' => 0,
                ],
                [
                    'platform_name' => 'GitHub',
                    'profile_url' => 'https://github.com/thetechcraft',
                    'icon_identifier' => 'github',
                    'accessible_label' => 'Alex Ndegwa on GitHub',
                    'display_order' => 1,
                ],
            ]);

            $alex->portfolioLinks()->create([
                'title' => 'Enterprise System Architecture Blueprint',
                'url' => 'https://thetechcraft.co.ke/solutions',
                'description' => 'Modular enterprise architecture and automated CI/CD deployment pipelines.',
                'display_order' => 0,
            ]);
        }

        $brenda = Founder::firstOrCreate(
            ['name' => 'Brenda Mutua'],
            [
                'role' => 'Co-Founder & Head of Product Delivery',
                'short_description' => 'Technology operations specialist leading client solution scoping, agile delivery milestones, and engineering quality assurance.',
                'display_order' => 2,
                'is_active' => true,
            ]
        );

        if ($brenda->wasRecentlyCreated || $brenda->socialLinks()->count() === 0) {
            $brenda->socialLinks()->createMany([
                [
                    'platform_name' => 'LinkedIn',
                    'profile_url' => 'https://linkedin.com/company/thetechcraft',
                    'icon_identifier' => 'linkedin',
                    'accessible_label' => 'Brenda Mutua on LinkedIn',
                    'display_order' => 0,
                ],
                [
                    'platform_name' => 'X',
                    'profile_url' => 'https://x.com/thetechcraft',
                    'icon_identifier' => 'x',
                    'accessible_label' => 'Brenda Mutua on X',
                    'display_order' => 1,
                ],
            ]);

            $brenda->portfolioLinks()->create([
                'title' => 'Client Delivery & Collaboration Governance',
                'url' => 'https://thetechcraft.co.ke/network',
                'description' => 'Structured hybrid collaboration network governance model.',
                'display_order' => 0,
            ]);
        }
    }
}

