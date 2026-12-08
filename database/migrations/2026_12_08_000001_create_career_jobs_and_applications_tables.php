<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('career_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->string('slug', 255)->unique();
            $table->string('department', 120)->nullable()->default('General');
            $table->string('location', 150)->nullable()->default('Noida / Gurugram');
            $table->string('employment_type', 60)->default('Full-Time');
            $table->string('experience_required', 80)->nullable();
            $table->string('salary_display', 120)->nullable();
            $table->text('summary')->nullable();
            $table->longText('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('job_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('career_job_id')->nullable()->constrained('career_jobs')->nullOnDelete();
            $table->string('position_title', 255);
            $table->string('full_name', 120);
            $table->string('email', 150);
            $table->string('phone', 40);
            $table->string('experience', 80);
            $table->string('current_company', 150)->nullable();
            $table->string('resume_path', 255);
            $table->string('resume_original_name', 255)->nullable();
            $table->text('cover_letter')->nullable();
            $table->string('status', 40)->default('new')->index(); // new, shortlisted, interview, hired, rejected
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });

        // Shift legacy UTC-stored inquiry/subscriber timestamps (+05:30 IST) to match Asia/Kolkata
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            if (Schema::hasTable('inquiries')) {
                DB::statement('UPDATE inquiries SET created_at = DATE_ADD(created_at, INTERVAL 330 MINUTE), updated_at = DATE_ADD(updated_at, INTERVAL 330 MINUTE) WHERE created_at IS NOT NULL');
            }
            if (Schema::hasTable('subscribers')) {
                DB::statement('UPDATE subscribers SET created_at = DATE_ADD(created_at, INTERVAL 330 MINUTE), updated_at = DATE_ADD(updated_at, INTERVAL 330 MINUTE) WHERE created_at IS NOT NULL');
            }
        }

        // Seed initial open roles if table is empty
        if (DB::table('career_jobs')->count() === 0) {
            $now = now();
            DB::table('career_jobs')->insert([
                [
                    'title' => 'Senior Investment Advisor',
                    'slug' => 'senior-investment-advisor',
                    'department' => 'Commercial & Luxury',
                    'location' => 'Noida Sector 85 & Gurugram',
                    'employment_type' => 'Full-Time',
                    'experience_required' => '3-6 Years',
                    'salary_display' => 'Competitive + Incentives',
                    'summary' => 'Consult HNIs, corporate buyers & NRI clients across flagship NCR launches with transparent builder inventory.',
                    'description' => "Key Responsibilities:\n- Advise HNI, corporate, and NRI investors on RERA-verified commercial and luxury residential portfolios across Noida and Gurugram.\n- Conduct site walkthroughs, financial ROI projections, and direct developer allocation coordination.\n- Build long-term client relationships with complete post-allotment assistance.\n\nRequirements:\n- 3-6 years of proven consultative sales experience in real estate or wealth advisory.\n- Strong communication, presentation, and negotiation skills.",
                    'is_active' => true,
                    'sort_order' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'title' => 'Client Relations & Site Inspection Specialist',
                    'slug' => 'client-relations-site-inspection-specialist',
                    'department' => 'CRM & Operations',
                    'location' => 'Noida',
                    'employment_type' => 'Full-Time',
                    'experience_required' => '1-3 Years',
                    'salary_display' => 'Best in Industry',
                    'summary' => 'Coordinate VIP client site visits, RERA documentation handovers, and developer allocation desks.',
                    'description' => "Key Responsibilities:\n- Coordinate scheduled site visits, client onboarding, and builder desk follow-ups.\n- Maintain CRM inquiry status updates, documentation checklists, and client satisfaction metrics.\n\nRequirements:\n- 1-3 years experience in client servicing, CRM operations, or real estate coordination.\n- Organized, detail-oriented, and fluent in English and Hindi.",
                    'is_active' => true,
                    'sort_order' => 2,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'title' => 'Digital Marketing Executive',
                    'slug' => 'digital-marketing-executive',
                    'department' => 'General',
                    'location' => 'Noida',
                    'employment_type' => 'Full-Time',
                    'experience_required' => '1-3 Years',
                    'salary_display' => 'Best in Industry',
                    'summary' => 'Manage performance campaigns, SEO landing pages, and lead generation funnels for RNR Infra projects.',
                    'description' => "Key Responsibilities:\n- Plan and optimize Meta, Google Search, and YouTube campaigns for real estate launches.\n- Improve organic search rankings, ad creatives, and landing page conversion rates.\n\nRequirements:\n- Hands-on experience with Google Ads, Meta Ads Manager, GA4, and SEO best practices.",
                    'is_active' => true,
                    'sort_order' => 3,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'title' => 'HR & Talent Acquisition Executive',
                    'slug' => 'hr-talent-acquisition-executive',
                    'department' => 'General',
                    'location' => 'Noida',
                    'employment_type' => 'Full-Time',
                    'experience_required' => '1-4 Years',
                    'salary_display' => 'Best in Industry',
                    'summary' => 'Drive end-to-end hiring, onboarding, and team engagement for sales, marketing, and operations desks.',
                    'description' => "Key Responsibilities:\n- Source, screen, and schedule interviews for advisory, marketing, and CRM openings.\n- Coordinate onboarding, attendance/HR documentation, and performance review cycles.\n\nRequirements:\n- 1-4 years in recruitment / HR operations, preferably in real estate or corporate services.",
                    'is_active' => true,
                    'sort_order' => 4,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            if (Schema::hasTable('inquiries')) {
                DB::statement('UPDATE inquiries SET created_at = DATE_SUB(created_at, INTERVAL 330 MINUTE), updated_at = DATE_SUB(updated_at, INTERVAL 330 MINUTE) WHERE created_at IS NOT NULL');
            }
            if (Schema::hasTable('subscribers')) {
                DB::statement('UPDATE subscribers SET created_at = DATE_SUB(created_at, INTERVAL 330 MINUTE), updated_at = DATE_SUB(updated_at, INTERVAL 330 MINUTE) WHERE created_at IS NOT NULL');
            }
        }

        Schema::dropIfExists('job_applications');
        Schema::dropIfExists('career_jobs');
    }
};
