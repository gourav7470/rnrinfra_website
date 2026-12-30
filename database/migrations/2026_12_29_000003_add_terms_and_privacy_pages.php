<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pages')) {
            return;
        }

        Page::firstOrCreate(
            ['slug' => 'privacy-policy'],
            [
                'title' => 'Privacy Policy',
                'hero_pill' => 'DATA PROTECTION & TRANSPARENCY',
                'hero_subtitle' => 'How RNR Infra protects your enquiry details, location preferences, and website privacy.',
                'meta_title' => 'Privacy Policy — RNR Infra',
                'meta_description' => 'Read how RNR Infra collects, protects, and uses customer enquiry details, career resumes, optional cookies, and browser location permissions.',
                'is_published' => true,
                'content' => <<<'HTML'
<div class="space-y-8">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
        <h2>1. Information We Collect</h2>
        <p>When you submit a property consultation form, VIP callback request, newsletter subscription, or career application on <strong>RNR Infra</strong> (<code>rnrinfra.in</code>), we collect only the contact details and preferences you voluntarily provide—such as your full name, phone or WhatsApp number, email address, preferred city, property category, budget range, and any uploaded resume or cover note for job openings.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
        <h2>2. How We Use Your Information</h2>
        <p>Your enquiry details are stored securely in our internal CRM solely to respond to your consultation request, share requested RERA-verified project brochures or floor plans, coordinate developer desk allocations or site visits, and provide market updates you opted into. We never sell or rent your personal phone number or email address to unrelated third-party marketers.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
        <h2>3. Location Detection &amp; Browser Permissions</h2>
        <p>If you grant browser location permission for nearby property discovery, your approximate coordinates are processed inside your browser to match the nearest supported city (such as Noida, Gurugram, Mumbai, Pune, or Goa). Exact GPS coordinates are not stored in our analytics logs. Denying location permission never blocks access to any page or property listing.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
        <h2>4. Cookies, Consent &amp; Optional Analytics</h2>
        <p>Essential session cookies keep forms and shortlisted properties working reliably. Optional analytics (such as first-party session telemetry, Google Analytics 4, or strictly masked Microsoft Clarity recordings when enabled) activate only after your explicit consent. Customer names, emails, phone numbers, and query strings are excluded from third-party analytics payloads. You can manage consent or erase your browser analytics data anytime on our <a href="/analytics-privacy" class="text-cyan-700 font-semibold underline">Analytics &amp; Location Privacy</a> page.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
        <h2>5. Data Security, Retention &amp; Your Rights</h2>
        <p>We apply role-based access controls, encrypted password hashing, CSRF and anti-spam protections, and private storage for candidate resumes. You may request access to, correction of, or deletion of your enquiry or career application records at any time by contacting us.</p>
        <p class="mt-3"><strong>Grievance &amp; Privacy Contact:</strong><br>
        RNR Infra Advisory Desk — C-12/6, Cotton Jersey, Sector 85, NOIDA<br>
        Email: <a href="mailto:info@rnrinfra.in" class="text-cyan-700 font-semibold">info@rnrinfra.in</a> &bull; Phone: <a href="tel:+917011830509" class="text-cyan-700 font-semibold">+91 7011830509</a></p>
    </div>
</div>
HTML,
            ]
        );

        Page::firstOrCreate(
            ['slug' => 'terms-and-conditions'],
            [
                'title' => 'Terms & Conditions',
                'hero_pill' => 'WEBSITE USAGE & ADVISORY TERMS',
                'hero_subtitle' => 'Terms governing access to RNR Infra property listings, research content, and consultation services.',
                'meta_title' => 'Terms & Conditions — RNR Infra',
                'meta_description' => 'Review the Terms & Conditions for browsing RNR Infra real estate listings, RERA project details, investment advisory services, and enquiries.',
                'is_published' => true,
                'content' => <<<'HTML'
<div class="space-y-8">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
        <h2>1. Acceptance of Terms</h2>
        <p>By accessing or using <strong>RNR Infra</strong> (<code>https://rnrinfra.in/</code>), submitting a consultation enquiry, or applying for a career role, you agree to comply with these Terms &amp; Conditions and our <a href="/privacy-policy" class="text-cyan-700 font-semibold underline">Privacy Policy</a>.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
        <h2>2. Real Estate Information &amp; Advisory Disclaimer</h2>
        <p>RNR Infra acts as a real estate investment advisory platform showcasing commercial, residential, and studio properties from RERA-registered developers. Project specifications, starting prices (<code>₹*</code>), floor plans, possession timelines, rental yield estimates, and promotional offers are indicative and subject to change by the respective developer or statutory authority without prior notice. Prospective buyers should independently verify RERA registration records, allotment agreements, and payment schedules prior to booking.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
        <h2>3. Direct Builder Allocation &amp; Brokerage Policy</h2>
        <p>Zero-brokerage terms apply strictly to eligible primary direct developer allotments facilitated through RNR Infra's authorized advisory desk and are governed by the applicable project mandate at the time of booking.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
        <h2>4. Permitted Website Use</h2>
        <p>Users may browse listings and submit genuine property or career enquiries only. Automated scraping, injecting HTML tags or promotional links into enquiry forms, impersonation, or interfering with platform security or availability is strictly prohibited.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
        <h2>5. Intellectual Property &amp; Limitation of Liability</h2>
        <p>All RNR Infra branding, research articles, due diligence guides, and curated platform layouts are proprietary to RNR Infra, while developer renders and project names remain the property of their respective owners. To the maximum extent permitted by Indian law, RNR Infra is not liable for indirect losses arising from temporary site downtime or third-party developer schedule changes.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
        <h2>6. Governing Law &amp; Contact</h2>
        <p>These terms are governed by the laws of India, with jurisdiction in Gautam Buddha Nagar (Noida), Uttar Pradesh. For questions regarding these Terms &amp; Conditions, contact <strong>RNR Infra</strong> at <a href="mailto:info@rnrinfra.in" class="text-cyan-700 font-semibold">info@rnrinfra.in</a> or <a href="tel:+917011830509" class="text-cyan-700 font-semibold">+91 7011830509</a> (C-12/6, Cotton Jersey, Sector 85, NOIDA).</p>
    </div>
</div>
HTML,
            ]
        );
    }

    public function down(): void
    {
        // Non-destructive: retain CMS pages safely.
    }
};
