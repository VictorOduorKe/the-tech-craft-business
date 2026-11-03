<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\BusinessAddress;
use App\Models\Service;
use App\Models\Project;
use App\Models\SiteSetting;
use App\Models\SocialLink;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Seeder;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Initial Site Settings
        $settings = [
            'business_name' => 'TheTechCraft',
            'business_tagline' => 'Your Business Solution Partner',
            'business_email' => 'info@thetechcraft.co.ke',
            'business_phone' => '+254 700 000 000',
            'business_address' => 'Nairobi Innovation Hub, Westlands',
            'business_city' => 'Nairobi',
            'business_country' => 'Kenya',
            'business_office_hours' => 'Mon - Fri: 8:00 AM - 5:00 PM EAT',
            'hero_headline' => "We turn business challenges into\npractical technology solutions.",
            'hero_eyebrow' => 'Technology Solutions for Modern Businesses',
            'hero_badge' => 'Technology Solutions for Modern Businesses',
            'hero_description' => 'We design, develop and deliver practical digital solutions that help businesses and institutions solve challenges, improve operations and embrace new opportunities.',
            'hero_primary_cta_label' => 'Start a Project',
            'hero_primary_cta_text' => 'Start a Project',
            'hero_secondary_cta_label' => 'Explore Solutions',
            'hero_secondary_cta_text' => 'Explore Solutions',
        ];

        foreach ($settings as $key => $value) {
            SiteSetting::updateOrCreate(['key' => $key], ['value' => $value, 'group' => 'general']);
        }

        // 2. Social Links
        $socials = [
            ['platform' => 'LinkedIn', 'url' => 'https://linkedin.com/company/thetechcraft', 'icon' => 'linkedin', 'label' => 'Follow us on LinkedIn', 'order_index' => 1],
            ['platform' => 'GitHub', 'url' => 'https://github.com/thetechcraft', 'icon' => 'github', 'label' => 'View our GitHub repositories', 'order_index' => 2],
            ['platform' => 'X', 'url' => 'https://x.com/thetechcraft', 'icon' => 'x', 'label' => 'Follow us on X', 'order_index' => 3],
        ];

        foreach ($socials as $social) {
            SocialLink::updateOrCreate(['platform' => $social['platform']], $social);
        }

        // 2b. Initial Business Address
        BusinessAddress::updateOrCreate(
            ['address_label' => 'Headquarters'],
            [
                'address_line' => 'Delta Corner Tower, Westlands',
                'city' => 'Nairobi',
                'county' => 'Nairobi County',
                'country' => 'Kenya',
                'postal_code' => '00100',
                'phone' => '+254 700 000 000',
                'email' => 'info@thetechcraft.co.ke',
                'map_url' => 'https://maps.google.com/?q=Delta+Corner+Tower+Nairobi',
                'is_primary' => true,
                'is_active' => true,
                'display_order' => 1,
            ]
        );

        // 3. Core Services
        $services = [
            [
                'category' => 'Software Engineering',
                'name' => 'Custom Software Engineering',
                'slug' => 'custom-software-engineering',
                'icon' => 'code',
                'summary' => 'Tailored software architectures and backend systems built for resilience, scalability, and long-term maintainability.',
                'description' => 'We engineer bespoke software systems that automate intricate business processes, bridge operational silos, and deliver rock-solid reliability under enterprise workloads.',
                'deliverables' => ['Domain-Driven Architectural Blueprint', 'Custom Core API & Microservices', 'Enterprise Database Schemas', 'Automated Integration Testing & CI/CD'],
                'faqs' => [
                    ['question' => 'How do you structure custom engineering engagements?', 'answer' => 'We start with an in-depth technical scoping phase, followed by milestone-driven sprints, continuous code reviews, and transparent demo deliverables.'],
                    ['question' => 'Do you provide maintenance after deployment?', 'answer' => 'Yes, every custom engineering delivery includes warranty support and ongoing service level agreements (SLAs).'],
                ],
                'order_index' => 1,
            ],
            [
                'category' => 'Web Solutions',
                'name' => 'Enterprise Web Applications & Platforms',
                'slug' => 'enterprise-web-applications',
                'icon' => 'devices',
                'summary' => 'High-performance web platforms and digital portals crafted for exceptional usability, security, and responsiveness.',
                'description' => 'From corporate digital experiences to customer-facing self-service portals, we build responsive, accessible web solutions that elevate your brand and drive customer retention.',
                'deliverables' => ['Responsive Semantic Web Applications', 'Client & Partner Dashboards', 'Granular Role-Based Access Controls', 'Audit-Ready Security Hardening'],
                'faqs' => [
                    ['question' => 'What technologies do you leverage for web platforms?', 'answer' => 'We specialize in robust server-rendered Laravel monolithic architectures with progressive enhancement for optimal speed and reliability.'],
                ],
                'order_index' => 2,
            ],
            [
                'category' => 'ICT Infrastructure',
                'name' => 'ICT Infrastructure & Network Engineering',
                'slug' => 'ict-infrastructure-engineering',
                'icon' => 'settings',
                'summary' => 'Reliable network infrastructure, on-premise system configurations, and enterprise hardware deployment.',
                'description' => 'A resilient digital business requires dependable physical and network foundations. We audit, design, and configure secure local network topologies and server environments.',
                'deliverables' => ['Network Topology & Bandwidth Auditing', 'Firewall & VPN Security Hardening', 'Storage Area Network (SAN) Design', 'Disaster Recovery Plan'],
                'faqs' => [
                    ['question' => 'Can you audit existing corporate network configurations?', 'answer' => 'Yes, our infrastructure engineers conduct comprehensive vulnerability, throughput, and hardware lifecycle assessments.'],
                ],
                'order_index' => 3,
            ],
            [
                'category' => 'Cloud and Systems',
                'name' => 'Cloud Architecture & Systems Modernization',
                'slug' => 'cloud-architecture-systems',
                'icon' => 'cloud',
                'summary' => 'Secure cloud migration, server orchestration, containerization, and continuous automated pipelines.',
                'description' => 'We help growing companies transition legacy workloads into secure, cost-optimized cloud and hybrid environments with automated monitoring and failover resilience.',
                'deliverables' => ['Cloud Migration Roadmap', 'Secure VPC & Container Infrastructure', 'Automated Daily Backups & Recovery', 'Continuous Monitoring & Alerts'],
                'faqs' => [
                    ['question' => 'Which cloud providers do you support?', 'answer' => 'We support major public cloud providers (AWS, Google Cloud, DigitalOcean) as well as cPanel and managed VPS private infrastructure.'],
                ],
                'order_index' => 4,
            ],
            [
                'category' => 'IT Consulting',
                'name' => 'Strategic IT & Digital Transformation Consulting',
                'slug' => 'strategic-it-consulting',
                'icon' => 'business',
                'summary' => 'Objective technology guidance to help executives select the right tools, plan tech investments, and minimize risk.',
                'description' => 'Make confident technology decisions. We evaluate vendor software proposals, conduct tech stack feasibility studies, and shape roadmaps aligned with business objectives.',
                'deliverables' => ['Technology Feasibility Reports', 'Vendor Architecture Evaluation', 'Digital Transformation Roadmap', 'Security & Compliance Assessment'],
                'faqs' => [
                    ['question' => 'How can IT consulting assist our leadership team?', 'answer' => 'We act as an objective technical advisory partner, helping you avoid costly architectural missteps and select solutions that scale with your growth.'],
                ],
                'order_index' => 5,
            ],
            [
                'category' => 'Technical Support',
                'name' => 'Managed Technical Support & System Maintenance',
                'slug' => 'managed-technical-support',
                'icon' => 'support',
                'summary' => 'Proactive server maintenance, security patching, uptime monitoring, and rapid troubleshooting support.',
                'description' => 'Keep your critical business systems online 24/7. We provide proactive monitoring, routine security patches, database optimizations, and dedicated technical issue resolution.',
                'deliverables' => ['24/7 Uptime & Error Monitoring', 'Scheduled Security Updates & Patching', 'Database Index Tuning & Optimization', 'Rapid Incident Response SLA'],
                'faqs' => [
                    ['question' => 'What is your incident response turnaround time?', 'answer' => 'Our SLA contracts offer rapid response times ranging from 30 minutes for critical outages to next-business-day for routine maintenance.'],
                ],
                'order_index' => 6,
            ],
        ];

        foreach ($services as $serviceData) {
            Service::updateOrCreate(['slug' => $serviceData['slug']], $serviceData);
        }

        // 4. Portfolio Projects
        $projects = [
            [
                'name' => 'Distributed Supply Chain Tracking Portal',
                'slug' => 'supply-chain-tracking-portal',
                'industry' => 'Logistics & Distribution',
                'summary' => 'Real-time consignment verification and delivery management platform serving regional commercial freight operations.',
                'problem_statement' => 'Manual dispatch tracking led to documentation delays, communication friction between drivers and dispatchers, and poor client milestone visibility.',
                'solution_delivered' => 'Delivered a centralized web platform featuring real-time consignment milestone updates, automated digital dispatch manifests, and an authenticated client portal.',
                'features' => ['Real-Time Consignment Progress Pipeline', 'Role-Restricted Dispatcher & Driver Portals', 'Automated Invoice & Manifest PDF Generation', 'Encrypted Document Vault'],
                'technologies' => ['Laravel', 'MySQL', 'Vanilla JS', 'Tailwind CSS', 'CSS Variables'],
                'status' => 'completed',
                'completion_date' => '2026-08-15',
                'order_index' => 1,
            ],
            [
                'name' => 'Microfinance Member Management System',
                'slug' => 'microfinance-member-management',
                'industry' => 'Financial Services',
                'summary' => 'Secure member ledger, savings tracking, and loan disbursement platform for community financial institutions.',
                'problem_statement' => 'Dispersed branch records on spreadsheets created severe audit discrepancies, slow loan approval cycles, and high risk of manual error.',
                'solution_delivered' => 'Constructed an ACID-compliant, auditable financial records management platform with multi-tier approval workflows and automated SMS notifications.',
                'features' => ['Granular Maker-Checker Approval Workflows', 'Double-Entry Accounting Ledger', 'Automated Daily Financial Statement Generation', 'Two-Factor Authentication for Approvers'],
                'technologies' => ['Laravel', 'MariaDB', 'Docker', 'Blade Components'],
                'status' => 'completed',
                'completion_date' => '2026-09-30',
                'order_index' => 2,
            ],
        ];

        foreach ($projects as $projectData) {
            Project::updateOrCreate(['slug' => $projectData['slug']], $projectData);
        }

        // 5. Testimonials
        $testimonials = [
            [
                'client_name' => 'Grace Wambui',
                'client_title' => 'Chief Operations Officer',
                'company' => 'Amani Logistics Ltd',
                'content' => 'TheTechCraft delivered our consignment tracking platform ahead of schedule. Their technical discipline and attention to our business requirements made our daily operations run with absolute clarity.',
                'rating' => 5,
                'order_index' => 1,
            ],
            [
                'client_name' => 'David Kipchoge',
                'client_title' => 'Director of Technology',
                'company' => 'Apex Financial Advisory',
                'content' => 'Working with TheTechCraft felt like an extension of our internal team. Their modular Laravel architecture gave us the exact security posture and speed our institutional clients demand.',
                'rating' => 5,
                'order_index' => 2,
            ],
        ];

        foreach ($testimonials as $testimonial) {
            Testimonial::updateOrCreate(['company' => $testimonial['company']], $testimonial);
        }

        // 6. Insight Article
        $admin = User::first() ?? User::create([
            'name' => 'TheTechCraft Engineering Team',
            'email' => 'tech@thetechcraft.co.ke',
            'password' => bcrypt('Password123!'),
            'role' => \App\Enums\UserRole::SUPER_ADMIN,
            'status' => \App\Enums\UserStatus::ACTIVE,
        ]);

        Article::updateOrCreate(
            ['slug' => 'building-resilient-digital-platforms-for-african-enterprises'],
            [
                'author_id' => $admin->id,
                'title' => 'Building Resilient Digital Platforms for African Enterprises',
                'category' => 'Technology Architecture',
                'excerpt' => 'Why server-rendered monolithic frameworks and conservative dependency architectures offer superior reliability for modern regional businesses.',
                'body' => "Enterprise platforms thrive on predictability, maintainability, and clean architectures.\n\nWhen evaluating technology for long-term operations, business leaders must prioritize systems that can be maintained effortlessly, upgraded predictably, and hosted securely without ballooning complexity.",
                'is_published' => true,
                'published_at' => now(),
            ]
        );
    }
}
