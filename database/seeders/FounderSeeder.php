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
        $Victor = Founder::firstOrCreate(
            ['name' => 'Victor Oduor'],
            [
                'role' => 'Founder & Principal Systems Architect',
                'short_description' => 'Systems engineer dedicated to designing high-reliability distributed engines, cloud infrastructure, and technical delivery frameworks.',
                'display_order' => 1,
                'is_active' => true,
            ]
        );

        if ($Victor->wasRecentlyCreated || $Victor->socialLinks()->count() === 0) {
            $Victor->socialLinks()->createMany([
                [
                    'platform_name' => 'LinkedIn',
                    'profile_url' => 'https://linkedin.com/in/victor-oduor-ke',
                    'icon_identifier' => 'linkedin',
                    'accessible_label' => 'Victor Oduor',
                    'display_order' => 0,
                ],
                [
                    'platform_name' => 'GitHub',
                    'profile_url' => 'https://github.com/VictorOduorKe',
                    'icon_identifier' => 'github',
                    'accessible_label' => 'Victor Oduor on GitHub',
                    'display_order' => 1,
                ],
            ]);

            $Victor->portfolioLinks()->create([
                'title' => 'Enterprise System Architecture Blueprint',
                'url' => 'https://thetechcraft.co.ke/solutions',
                'description' => 'Modular enterprise architecture and automated CI/CD deployment pipelines.',
                'display_order' => 0,
            ]);
        }

        $kevin = Founder::firstOrCreate(
            ['name' => 'Kevin Khaemba'],
            [
                'role' => 'Co-Founder & Head of Business Development',
                'short_description' => 'Business strategist and client engagement lead driving market expansion, partnership development, and revenue growth.',
                'display_order' => 3,
                'is_active' => true,
            ]
        );      
            [
                'role' => 'Co-Founder & Head of Product Delivery',
                'short_description' => 'Technology operations specialist leading client solution scoping, agile delivery milestones, and engineering quality assurance.',
                'display_order' => 2,
                'is_active' => true,
            ]
        ;

        if ($kevin->wasRecentlyCreated || $kevin->socialLinks()->count() === 0) {
            $kevin->socialLinks()->createMany([
                [
                    'platform_name' => 'LinkedIn',
                    'profile_url' => 'https://linkedin.com/in/kevinkhaemba',
                    'icon_identifier' => 'linkedin',
                    'accessible_label' => 'Kevin Khaemba on LinkedIn',
                    'display_order' => 0,
                ],
                [
                    'platform_name' => 'X',
                    'profile_url' => 'https://x.com/thetechcraft',
                    'icon_identifier' => 'x',
                    'accessible_label' => 'Kevin Khaemba on X',
                    'display_order' => 1,
                ],
            ]);

            $kevin->portfolioLinks()->create([
                'title' => 'Client Delivery & Collaboration Governance',
                'url' => 'https://thetechcraft.co.ke/network',
                'description' => 'Structured hybrid collaboration network governance model.',
                'display_order' => 0,
            ]);
        }
    }
}

