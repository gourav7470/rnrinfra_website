<?php

namespace App\Support;

use App\Models\Inquiry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Analytics
{
    public const EVENTS = ['page_view', 'property_view', 'project_view', 'property_search', 'location_selected', 'location_permission_granted', 'location_permission_denied', 'budget_filter', 'property_type_filter', 'search_no_results', 'whatsapp_click', 'call_click', 'email_click', 'brochure_download', 'enquiry_start', 'site_visit_booking', 'property_saved', 'property_shared', 'map_view'];

    public static function settings(): array
    {
        return once(function () {
            $settings = config('analytics');
            if (Schema::hasTable('analytics_settings')) {
                foreach (DB::table('analytics_settings')->get() as $row) {
                    $settings[$row->key] = json_decode($row->value, true);
                }
            }

            return $settings;
        });
    }

    public static function allowed(Request $r): bool
    {
        return self::settings()['enabled'] && $r->session()->get('analytics_consent') === true
            && ! $r->user()?->canAccessAdminPanel()
            && ! in_array($r->ip(), config('analytics.internal_ips'), true)
            && ! preg_match('/bot|crawler|spider|headless|slurp/i', $r->userAgent() ?? '');
    }

    public static function page(string $path): string
    {
        $path = parse_url($path, PHP_URL_PATH) ?: '/';
        // Only public route shapes; never persist arbitrary query strings or personal URL segments.
        if (preg_match('~^/(?:|properties|property/[a-z0-9-]+|city/[a-z0-9-]+|commercial|residential|studio-apartments|contact-us|blog(?:/[a-z0-9-]+)?|our-story|careers|knowledge-centre|due-diligence-process|why-commercial-real-estate|privacy-policy|terms-and-conditions|analytics-privacy)$~', $path)) {
            return substr($path, 0, 255);
        }

        return '/other';
    }

    public static function session(Request $r, array $data): string
    {
        $id = $r->session()->get('analytics_session');
        $existing = $id ? DB::table('analytics_sessions')->find($id) : null;
        if ($existing && now()->diffInMinutes($existing->last_activity_at, true) < 30) {
            return $id;
        }
        $cookieVisitor = $r->cookie('rnr_visitor');
        $visitor = $r->session()->get('analytics_visitor', Str::isUuid($cookieVisitor ?? '') ? $cookieVisitor : (string) Str::uuid());
        Cookie::queue(cookie('rnr_visitor', $visitor, self::settings()['retention_days'] * 1440, '/', null, config('session.secure'), true, false, 'lax'));
        $id = (string) Str::uuid();
        DB::table('analytics_sessions')->insert([
            'id' => $id, 'visitor_id' => $visitor,
            'entry_page' => self::page($data['page'] ?? '/'), 'current_page' => self::page($data['page'] ?? '/'),
            'device' => preg_match('/mobile|android|iphone/i', $r->userAgent() ?? '') ? 'mobile' : 'desktop',
            'source' => $data['source'] ?? 'direct', 'medium' => $data['medium'] ?? null, 'campaign' => $data['campaign'] ?? null,
            'returning' => DB::table('analytics_sessions')->where('visitor_id', $visitor)->exists(),
            'started_at' => now(), 'last_activity_at' => now(),
        ]);
        $r->session()->put(['analytics_session' => $id, 'analytics_visitor' => $visitor]);

        return $id;
    }

    public static function lead(Request $r, int $inquiryId): void
    {
        if (! self::allowed($r)) {
            return;
        }
        $id = $r->session()->get('analytics_session');
        $session = $id ? DB::table('analytics_sessions')->find($id) : null;
        if (! $session) {
            return;
        }
        $score = 0;
        $events = DB::table('analytics_events')->where('session_id', $id)->select('name', 'property_id')->distinct()->get();
        foreach ($events as $event) {
            $score += self::settings()['scores'][$event->name] ?? 0;
        }
        $created = DB::table('analytics_lead_attribution')->insertOrIgnore([
            'inquiry_id' => $inquiryId, 'session_id' => $id, 'source' => $session->source,
            'medium' => $session->medium, 'campaign' => $session->campaign, 'landing_page' => $session->entry_page,
            'score' => min(100, $score + (self::settings()['scores']['generate_lead'] ?? 25)), 'created_at' => now(),
        ]);
        if ($created) {
            $propertyId = Inquiry::find($inquiryId)?->property_id;
            foreach (['generate_lead', 'contact_form_submit'] as $name) {
                DB::table('analytics_events')->insert(['event_id' => (string) Str::uuid(), 'session_id' => $id, 'name' => $name, 'page' => $session->current_page, 'property_id' => $propertyId, 'created_at' => now()]);
            }
        }
    }
}
