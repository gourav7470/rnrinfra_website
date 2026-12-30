<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AnalyticsCharts
{
    public static function build($from, $to): array
    {
        return Cache::remember('analytics-charts:'.$from->format('YmdHi').$to->format('YmdHi'), 60, function () use ($from, $to) {
            $charts = [];
            $charts['Sequential journey (session-start cohort)'] = collect(AnalyticsReport::funnel($from, $to));
            $sqlite = DB::connection()->getDriverName() === 'sqlite';
            foreach (['Daily visitors' => '%Y-%m-%d', 'Monthly visitors' => '%Y-%m', 'Hourly traffic' => '%H', 'Weekly traffic' => '%Y-%W'] as $title => $format) {
                $sql = $sqlite ? "strftime('$format', started_at)" : "DATE_FORMAT(started_at, '".str_replace('%W', '%u', $format)."')";
                $charts[$title] = DB::table('analytics_sessions')->whereBetween('started_at', [$from, $to])->selectRaw("$sql as label, count(distinct visitor_id) as value")->groupByRaw($sql)->orderBy('label')->get();
            }
            foreach (['Traffic sources' => 'source', 'Device distribution' => 'device', 'Campaign sessions' => 'campaign'] as $title => $field) {
                $charts[$title] = DB::table('analytics_sessions')->whereBetween('started_at', [$from, $to])->selectRaw("coalesce($field, 'Unknown') as label, count(*) as value")->groupBy($field)->orderByDesc('value')->limit(12)->get();
            }
            $charts['Selected city demand'] = DB::table('analytics_events as e')->join('cities as c', 'c.id', '=', 'e.selected_city_id')->whereBetween('e.created_at', [$from, $to])->selectRaw('c.name as label, count(distinct session_id) as value')->groupBy('c.name')->orderByDesc('value')->limit(12)->get();
            $charts['Property popularity'] = DB::table('analytics_events as e')->join('properties as p', 'p.id', '=', 'e.property_id')->whereBetween('e.created_at', [$from, $to])->where('e.name', 'property_view')->selectRaw('p.title as label, count(*) as value')->groupBy('p.id', 'p.title')->orderByDesc('value')->limit(10)->get();
            $charts['Engagement stages (independent session counts)'] = DB::table('analytics_events')->whereBetween('created_at', [$from, $to])->whereIn('name', ['page_view', 'property_search', 'property_view', 'whatsapp_click', 'call_click', 'enquiry_start', 'site_visit_booking'])->selectRaw('name as label, count(distinct session_id) as value')->groupBy('name')->orderByDesc('value')->get();

            return $charts;
        });
    }
}
