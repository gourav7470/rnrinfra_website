<?php

use App\Models\CareerJob;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('career_jobs')) {
            return;
        }

        // Deactivate initial placeholder roles only if they have no submitted applications
        $placeholderSlugs = [
            'senior-investment-advisor',
            'client-relations-site-inspection-specialist',
            'hr-talent-acquisition-executive',
        ];
        CareerJob::whereIn('slug', $placeholderSlugs)
            ->doesntHave('applications')
            ->delete();

        $defaultLocation = 'C-12/6, Cotton Jersey, Sector 85, NOIDA';

        $jobs = [
            [
                'title' => 'Digital Marketing Executive',
                'slug' => 'digital-marketing-executive',
                'department' => 'General',
                'location' => $defaultLocation,
                'employment_type' => 'Full-Time',
                'experience_required' => '1-4 Years',
                'salary_display' => 'Best in Industry',
                'summary' => 'We are looking for a results-driven Digital Marketing professional who specializes in B2B lead generation through digital campaigns, SEO, and performance marketing.',
                'description' => "Role Overview\nWe are looking for a results-driven Digital Marketing professional who specializes in lead generation through digital campaigns, paid ads, and search engine optimization.\n\nRequirements\n• 1-4 years of hands-on experience in Google Ads, Meta Ads, LinkedIn campaigns, and SEO.\n• Strong analytical skills with GA4, Search Console, and conversion tracking.\n• Experience planning ad creatives, landing pages, and lead funnels.",
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'title' => 'Customer Care Executive',
                'slug' => 'customer-care-executive',
                'department' => 'General',
                'location' => $defaultLocation,
                'employment_type' => 'Full-Time',
                'experience_required' => '0-3 Years',
                'salary_display' => 'Best in Industry',
                'summary' => 'We are looking for a customer-focused Customer Support Executive to handle customer queries, resolve issues efficiently, and ensure a positive experience.',
                'description' => "Role Overview\nHandle inbound and outbound client interactions professionally, provide accurate project and account information, and maintain high customer satisfaction scores.\n\nRequirements\n• Excellent verbal and written communication skills in English and Hindi.\n• Active listening, problem-solving mindset, and patience.\n• Familiarity with CRM tools and ticket follow-up tracking.",
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'title' => 'HR Recruiter',
                'slug' => 'hr-recruiter',
                'department' => 'General',
                'location' => $defaultLocation,
                'employment_type' => 'Full-Time',
                'experience_required' => '1-4 Years',
                'salary_display' => 'Best in Industry',
                'summary' => 'We are looking for an enthusiastic and target-driven HR Recruiter to manage end-to-end hiring. The ideal candidate should be skilled in bulk and lateral hiring.',
                'description' => "Role Overview\nManage end-to-end talent acquisition including sourcing, screening, scheduling interviews, salary negotiation, and smooth onboarding.\n\nRequirements\n• 1-4 years of recruitment experience across sales, support, marketing, and operations roles.\n• Proficiency with job portals, LinkedIn Recruiter, and structured applicant tracking.\n• Strong coordination and interpersonal skills.",
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'title' => 'Hiring Freshers',
                'slug' => 'hiring-freshers',
                'department' => 'General',
                'location' => $defaultLocation,
                'employment_type' => 'Full-Time',
                'experience_required' => 'Fresher / 0-1 Year',
                'salary_display' => 'Competitive + Training',
                'summary' => 'We are looking for enthusiastic and motivated freshers to join our growing team. This is a great opportunity to start your career, learn new skills, and grow rapidly.',
                'description' => "Role Overview\nKickstart your corporate career with structured mentorship across client advisory, CRM operations, lead generation, digital marketing, or back-office desks.\n\nRequirements\n• Recent graduates / final-year pass-outs with strong eagerness to learn.\n• Good communication skills and basic computer proficiency.\n• Positive attitude and team-player mindset.",
                'is_active' => true,
                'sort_order' => 4,
            ],
            [
                'title' => 'B2B Lead Generation Executive',
                'slug' => 'b2b-lead-generation-executive',
                'department' => 'General',
                'location' => $defaultLocation,
                'employment_type' => 'Full-Time',
                'experience_required' => '1-5 Years',
                'salary_display' => 'Competitive + Incentives',
                'summary' => 'We are looking for a proactive and target-oriented B2B Lead Generation Executive responsible for identifying, qualifying, and generating high-quality business leads to support the sales pipeline.',
                'description' => "Role Overview\nWe are looking for a proactive and target-oriented B2B Lead Generation Executive responsible for identifying, qualifying, and generating high-quality business leads to support the sales pipeline. The ideal candidate should have experience in outbound outreach, digital prospecting, and building strong lead funnels for B2B sales processes.\n\nRequirements\n• 1-5 years of experience in B2B lead generation or inside sales.\n• Strong experience in outbound prospecting and appointment setting.\n• Familiarity with LinkedIn Sales Navigator, CRM tracking, and cold outreach.",
                'is_active' => true,
                'sort_order' => 5,
            ],
            [
                'title' => 'Accounts Executive',
                'slug' => 'accounts-executive',
                'department' => 'General',
                'location' => $defaultLocation,
                'employment_type' => 'Full-Time',
                'experience_required' => '1-4 Years',
                'salary_display' => 'Best in Industry',
                'summary' => 'We are looking for a detail-oriented Accountant / Accounts Executive to manage day-to-day accounting operations, ensure accurate financial records, and support compliance.',
                'description' => "Role Overview\nManage bookkeeping, GST/TDS reconciliations, vendor billing, bank statements, payroll inputs, and monthly financial reporting.\n\nRequirements\n• B.Com / M.Com or equivalent accounting qualification with 1-4 years experience.\n• Proficiency in Tally Prime, Excel, GST filing support, and TDS compliance.\n• High accuracy and attention to financial detail.",
                'is_active' => true,
                'sort_order' => 6,
            ],
            [
                'title' => 'IT Executive',
                'slug' => 'it-executive',
                'department' => 'General',
                'location' => $defaultLocation,
                'employment_type' => 'Full-Time',
                'experience_required' => '1-4 Years',
                'salary_display' => 'Best in Industry',
                'summary' => 'Manage internal IT infrastructure, workstation setups, network connectivity, software licenses, and day-to-day technical support across teams.',
                'description' => "Role Overview\nEnsure uninterrupted IT operations, hardware/software troubleshooting, Wi-Fi/firewall maintenance, and user onboarding setups across workstations.\n\nRequirements\n• 1-4 years of IT desktop & network support experience.\n• Hands-on knowledge of Windows, routers, printers, Google Workspace/M365, and data backup.",
                'is_active' => true,
                'sort_order' => 7,
            ],
            [
                'title' => 'Listing Specialist',
                'slug' => 'listing-specialist',
                'department' => 'General',
                'location' => $defaultLocation,
                'employment_type' => 'Full-Time',
                'experience_required' => '1-3 Years',
                'salary_display' => 'Best in Industry',
                'summary' => 'Curate, optimize, and maintain high-converting online property and marketplace listings with accurate specifications, pricing, and SEO keywords.',
                'description' => "Role Overview\nCreate, audit, and optimize online listings across portals and catalogs to maximize visibility, accuracy, and buyer inquiries.\n\nRequirements\n• 1-3 years experience managing digital listings, catalog uploads, and SEO descriptions.\n• Strong attention to detail, Excel/CSV skills, and crisp English writing.",
                'is_active' => true,
                'sort_order' => 8,
            ],
            [
                'title' => 'Quality Analyst',
                'slug' => 'quality-analyst',
                'department' => 'General',
                'location' => $defaultLocation,
                'employment_type' => 'Full-Time',
                'experience_required' => '1-4 Years',
                'salary_display' => 'Best in Industry',
                'summary' => 'Audit client communication, CRM updates, and operational workflows to uphold service excellence, compliance, and continuous process improvement.',
                'description' => "Role Overview\nMonitor calls, emails, and operational deliverables against quality scorecards, identify training gaps, and deliver actionable QA feedback.\n\nRequirements\n• 1-4 years experience as a QA / Process Auditor in advisory, BPO, or operations.\n• Analytical reporting skills in Excel/Sheets and strong coaching ability.",
                'is_active' => true,
                'sort_order' => 9,
            ],
            [
                'title' => 'Amazon Global Business Manager',
                'slug' => 'amazon-global-business-manager',
                'department' => 'General',
                'location' => $defaultLocation,
                'employment_type' => 'Full-Time',
                'experience_required' => '2-5 Years',
                'salary_display' => 'Competitive Package',
                'summary' => 'Lead international marketplace expansion, Amazon Seller Central operations, PPC advertising, inventory planning, and global P&L growth.',
                'description' => "Role Overview\nOwn end-to-end marketplace account strategy, international storefront growth, Amazon Ads optimization, FBA inventory coordination, and account health.\n\nRequirements\n• 2-5 years experience managing Amazon Global Selling (US/UK/EU/UAE) or Seller Central accounts.\n• Strong command over ACOS/TACOS optimization, listing compliance, and marketplace analytics.",
                'is_active' => true,
                'sort_order' => 10,
            ],
            [
                'title' => 'Associate DevOps Engineer – Automation & Python',
                'slug' => 'associate-devops-engineer-automation-python',
                'department' => 'General',
                'location' => $defaultLocation,
                'employment_type' => 'Full-Time',
                'experience_required' => '1-3 Years',
                'salary_display' => 'Competitive Package',
                'summary' => 'Build Python automation workflows, streamline CI/CD pipelines, manage cloud servers/Linux deployments, and enhance system reliability.',
                'description' => "Role Overview\nDesign automation tools in Python, support Git-based CI/CD deployments, monitor server health/uptime, and improve operational tooling.\n\nRequirements\n• 1-3 years experience with Python scripting, Linux, Git, and cloud hosting (AWS/cPanel/Docker).\n• Understanding of REST APIs, cron automation, and deployment monitoring.",
                'is_active' => true,
                'sort_order' => 11,
            ],
            [
                'title' => 'Content Writer',
                'slug' => 'content-writer',
                'department' => 'General',
                'location' => $defaultLocation,
                'employment_type' => 'Full-Time',
                'experience_required' => '1-4 Years',
                'salary_display' => 'Best in Industry',
                'summary' => 'Craft persuasive website copy, SEO blog articles, ad scripts, email newsletters, and investment brochures aligned with brand voice.',
                'description' => "Role Overview\nResearch and write original, SEO-friendly articles, landing page copy, project overviews, and social media messaging.\n\nRequirements\n• 1-4 years of content/copywriting experience with a strong portfolio.\n• Exceptional command over English grammar, SEO keyword integration, and storytelling.",
                'is_active' => true,
                'sort_order' => 12,
            ],
        ];

        foreach ($jobs as $job) {
            CareerJob::updateOrCreate(['slug' => $job['slug']], $job);
        }
    }

    public function down(): void
    {
        // Keep seeded jobs safely
    }
};
