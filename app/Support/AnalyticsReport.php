<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsReport
{
    public static function funnel($from, $to): array
    {
        $steps = [['page_view'], ['property_search'], ['property_view', 'project_view'], ['whatsapp_click', 'call_click', 'email_click'], ['generate_lead']];
        $labels = ['Website visit', 'Property search', 'Property view', 'Contact click', 'Confirmed enquiry'];
        $result = [];
        $addPath = function ($query, array $path, int $depth = 0) use (&$addPath) {
            $query->whereExists(function ($q) use ($path, $depth, &$addPath) {
                $alias = 'journey_'.$depth;
                $q->selectRaw('1')->from('analytics_events as '.$alias)->whereColumn($alias.'.session_id', 'analytics_sessions.id')->whereIn($alias.'.name', $path[$depth]);
                if ($depth > 0) {
                    $q->whereColumn($alias.'.created_at', '>=', 'journey_'.($depth - 1).'.created_at');
                }
                if ($depth < count($path) - 1) {
                    $addPath($q, $path, $depth + 1);
                }
            });
        };
        foreach ($steps as $i => $step) {
            $query = DB::table('analytics_sessions')->whereBetween('started_at', [$from, $to]);
            $addPath($query, array_slice($steps, 0, $i + 1));
            $result[] = (object) ['label' => $labels[$i], 'value' => $query->count()];
        }
        $sales = DB::table('analytics_sessions')->whereBetween('started_at', [$from, $to]);
        $addPath($sales, $steps);
        $sales->whereExists(fn ($q) => $q->selectRaw('1')->from('analytics_lead_attribution as a')->join('inquiries as i', 'i.id', '=', 'a.inquiry_id')->whereColumn('a.session_id', 'analytics_sessions.id')->where('i.status', 'converted'));
        $result[] = (object) ['label' => 'CRM converted (among this funnel)', 'value' => $sales->count()];

        return $result;
    }

    public static function range(Request $r): array
    {
        $r->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from']);
        $today = now()->startOfDay();
        [$from, $to] = match ($r->input('period', '30')) {
            'today' => [$today->copy(), $today->copy()->endOfDay()],
            'yesterday' => [$today->copy()->subDay(), $today->copy()->subDay()->endOfDay()],
            'month' => [$today->copy()->startOfMonth(), now()],
            'last_month' => [$today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->subMonthNoOverflow()->endOfMonth()],
            'year' => [$today->copy()->startOfYear(), now()],
            default => [$today->copy()->subDays(in_array($r->input('period'), ['7', '90']) ? (int) $r->input('period') - 1 : 29), now()],
        };
        if ($r->filled('from')) {
            $from = Carbon::parse($r->input('from'))->startOfDay();
        }
        if ($r->filled('to')) {
            $to = Carbon::parse($r->input('to'))->endOfDay();
        }
        abort_if($from->gt($to) || $from->diffInDays($to) > 366, 422, 'Choose an ordered range of at most 366 days.');

        return [$from, $to];
    }

    public static function overview($from, $to): array
    {
        $s = DB::table('analytics_sessions')->whereBetween('started_at', [$from, $to]);
        $e = DB::table('analytics_events')->whereBetween('created_at', [$from, $to]);
        $sessions = (clone $s)->count();
        $counts = (clone $e)->selectRaw('name, count(*) as total')->groupBy('name')->pluck('total', 'name')->all();
        $converted = DB::table('analytics_lead_attribution')->whereBetween('created_at', [$from, $to])->whereIn('session_id', (clone $s)->select('id'))->distinct()->count('session_id');
        $engaged = (clone $s)->where('engagement_seconds', '>=', 10)->count();

        return [
            'sessions' => $sessions, 'estimated_unique_visitors' => (clone $s)->distinct()->count('visitor_id'),
            'new_sessions' => (clone $s)->where('returning', false)->count(), 'returning_sessions' => (clone $s)->where('returning', true)->count(),
            'live_visitors' => DB::table('analytics_sessions')->where('last_activity_at', '>=', now()->subMinutes(config('analytics.active_minutes')))->count(),
            'page_views' => $counts['page_view'] ?? 0, 'property_views' => $counts['property_view'] ?? 0, 'project_views' => $counts['project_view'] ?? 0,
            'whatsapp_clicks' => $counts['whatsapp_click'] ?? 0, 'call_clicks' => $counts['call_click'] ?? 0, 'brochure_downloads' => $counts['brochure_download'] ?? 0,
            'enquiries' => DB::table('analytics_lead_attribution')->whereBetween('created_at', [$from, $to])->count(),
            'site_visit_requests' => $counts['site_visit_booking'] ?? 0,
            'average_engagement_seconds' => round((clone $s)->avg('engagement_seconds') ?? 0, 1),
            'session_conversion_percent' => $sessions ? round(100 * $converted / $sessions, 2) : 0,
            'engagement_percent' => $sessions ? round(100 * $engaged / $sessions, 2) : 0,
            'bounce_percent' => $sessions ? round(100 * ($sessions - $engaged) / $sessions, 2) : 0,
        ];
    }

    public static function rows(string $section, $from, $to)
    {
        $events = DB::table('analytics_events as e')->whereBetween('e.created_at', [$from, $to]);
        $sessions = DB::table('analytics_sessions')->whereBetween('started_at', [$from, $to]);
        if ($section === 'realtime') {
            return DB::table('analytics_sessions')->where('last_activity_at', '>=', now()->subMinutes(config('analytics.active_minutes')))->select('id', 'current_page', 'property_id', 'device', 'source', 'started_at', 'last_activity_at', 'engagement_seconds')->orderByDesc('last_activity_at');
        }
        if (in_array($section, ['properties', 'projects'])) {
            $views = (clone $events)->selectRaw("property_id, sum(engagement_seconds) as engagement_seconds, sum(case when name in ('property_view','project_view') then 1 else 0 end) as views, count(distinct case when name in ('property_view','project_view') then session_id end) as viewers, sum(case when name = 'whatsapp_click' then 1 else 0 end) as whatsapp_clicks, sum(case when name = 'call_click' then 1 else 0 end) as call_clicks, sum(case when name = 'brochure_download' then 1 else 0 end) as brochure_downloads, sum(case when name = 'site_visit_booking' then 1 else 0 end) as site_visit_requests")->groupBy('property_id');
            $leads = DB::table('inquiries as i')->join('analytics_lead_attribution as a', 'a.inquiry_id', '=', 'i.id')->whereBetween('a.created_at', [$from, $to])->selectRaw('i.property_id, count(*) as enquiries')->groupBy('i.property_id');

            return DB::table('properties as p')->leftJoinSub($views, 'v', 'v.property_id', '=', 'p.id')->leftJoinSub($leads, 'l', 'l.property_id', '=', 'p.id')->leftJoin('cities as c', 'c.id', '=', 'p.city_id')
                ->selectRaw('p.id, p.featured_image, p.title, c.name as city, p.sector, p.builder_name, p.category, p.price_display, coalesce(v.views,0) as views, coalesce(v.viewers,0) as viewers, coalesce(l.enquiries,0) as enquiries, coalesce(v.whatsapp_clicks,0) as whatsapp_clicks, coalesce(v.call_clicks,0) as call_clicks, coalesce(v.brochure_downloads,0) as brochure_downloads, coalesce(v.site_visit_requests,0) as site_visit_requests, case when coalesce(v.views,0) > 0 then 1.0 * coalesce(v.engagement_seconds,0) / v.views else 0 end as average_view_engagement_seconds, coalesce(v.views,0) + 5 * coalesce(l.enquiries,0) as popularity_score')->orderByDesc('views')->orderBy('p.id');
        }
        if ($section === 'locations') {
            $searches = (clone $events)->selectRaw('selected_city_id, count(distinct session_id) as search_sessions')->groupBy('selected_city_id');
            $inventory = DB::table('properties')->where('is_active', true)->selectRaw('city_id, count(*) as active_properties')->groupBy('city_id');
            $views = (clone $events)->join('properties as p', 'p.id', '=', 'e.property_id')->whereIn('e.name', ['property_view', 'project_view'])->selectRaw('p.city_id, count(*) as property_views')->groupBy('p.city_id');
            $leads = DB::table('inquiries as i')->join('properties as p', 'p.id', '=', 'i.property_id')->whereBetween('i.created_at', [$from, $to])->selectRaw('p.city_id, count(*) as enquiries')->groupBy('p.city_id');

            return DB::table('cities as c')->leftJoinSub($searches, 's', 's.selected_city_id', '=', 'c.id')->leftJoinSub($inventory, 'p', 'p.city_id', '=', 'c.id')->leftJoinSub($views, 'v', 'v.city_id', '=', 'c.id')->leftJoinSub($leads, 'l', 'l.city_id', '=', 'c.id')->selectRaw('c.country,c.state,c.name as city, coalesce(s.search_sessions,0) as selected_search_sessions, coalesce(p.active_properties,0) as active_inventory, coalesce(v.property_views,0) as property_views, coalesce(l.enquiries,0) as crm_enquiries')->orderByDesc('selected_search_sessions');
        }
        if ($section === 'devices') {
            return $sessions->selectRaw('device, count(*) as sessions')->groupBy('device')->orderByDesc('sessions');
        }
        if ($section === 'sources') {
            return $sessions->selectRaw('source, medium, count(*) as sessions')->groupBy('source', 'medium')->orderByDesc('sessions');
        }
        if ($section === 'campaigns') {
            return DB::table('analytics_lead_attribution as a')->leftJoin('inquiries as i', 'i.id', '=', 'a.inquiry_id')->whereBetween('a.created_at', [$from, $to])->selectRaw("a.source, a.campaign, count(*) as leads, sum(case when i.status = 'converted' then 1 else 0 end) as confirmed_sales")->groupBy('a.source', 'a.campaign')->orderByDesc('leads');
        }
        if (in_array($section, ['leads', 'scores'])) {
            return DB::table('analytics_lead_attribution')->whereBetween('created_at', [$from, $to])->selectRaw("inquiry_id, source, campaign, score, case when score >= 60 then 'Hot' when score >= 25 then 'Warm' else 'Cold' end as classification, created_at")->orderByDesc('score');
        }
        if ($section === 'conversions') {
            return DB::table('inquiries')->whereBetween('created_at', [$from, $to])->selectRaw('status, count(*) as leads')->groupBy('status')->orderByDesc('leads');
        }
        if (in_array($section, ['searches', 'behaviour'])) {
            if ($section === 'searches') {
                $events->whereIn('name', ['property_search', 'budget_filter', 'property_type_filter', 'search_no_results', 'location_selected']);
            }

            return $events->selectRaw('name as event, count(*) as total, count(distinct session_id) as sessions')->groupBy('name')->orderByDesc('total');
        }

        return $sessions->selectRaw('DATE(started_at) as day, count(*) as sessions, count(distinct visitor_id) as visitors')->groupByRaw('DATE(started_at)')->orderBy('day');
    }
}
