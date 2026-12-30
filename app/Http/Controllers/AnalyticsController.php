<?php

namespace App\Http\Controllers;

use App\Support\Analytics;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AnalyticsController extends Controller
{
    public function consent(Request $r)
    {
        $data = $r->validate(['accepted' => ['required', 'boolean']]);
        $r->session()->put('analytics_consent', $data['accepted']);
        if (! $data['accepted']) {
            $r->session()->forget(['analytics_session', 'analytics_visitor']);
            Cookie::queue(Cookie::forget('rnr_visitor'));
        }

        return response()->json(['accepted' => $data['accepted']]);
    }

    public function forget(Request $r)
    {
        if ($visitor = $r->session()->get('analytics_visitor', $r->cookie('rnr_visitor'))) {
            DB::table('analytics_lead_attribution')->whereIn('session_id', DB::table('analytics_sessions')->where('visitor_id', $visitor)->select('id'))->delete();
            DB::table('analytics_sessions')->where('visitor_id', $visitor)->delete();
        }
        Cookie::queue(Cookie::forget('rnr_visitor'));
        $r->session()->forget(['analytics_session', 'analytics_visitor']);
        $r->session()->put('analytics_consent', false);

        return response()->noContent();
    }

    public function events(Request $r)
    {
        abort_unless(Analytics::allowed($r), 403);
        $data = $r->validate([
            'events' => ['required', 'array', 'min:1', 'max:20'],
            'events.*.event_id' => ['required', 'uuid'],
            'events.*.name' => ['required', Rule::in(Analytics::EVENTS)],
            'events.*.page' => ['required', 'string', 'max:255'],
            'events.*.property_id' => ['nullable', Rule::exists('properties', 'id')->where('is_active', true)],
            'events.*.selected_city_id' => ['nullable', 'exists:cities,id'],
            'source' => ['nullable', Rule::in(['direct', 'google', 'facebook', 'instagram', 'whatsapp', 'email', 'referral', 'other'])],
            'medium' => ['nullable', Rule::in(['organic', 'cpc', 'social', 'email', 'referral', 'other'])],
            'campaign' => ['nullable', Rule::in(config('analytics.campaigns'))],
        ]);
        $data['page'] = $data['events'][0]['page'];
        $id = Analytics::session($r, $data);
        foreach ($data['events'] as $event) {
            DB::table('analytics_events')->insertOrIgnore([
                'event_id' => $event['event_id'], 'session_id' => $id, 'name' => $event['name'],
                'page' => Analytics::page($event['page']), 'property_id' => $event['property_id'] ?? null,
                'selected_city_id' => $event['selected_city_id'] ?? null, 'created_at' => now(),
            ]);
        }

        return response()->noContent();
    }

    public function heartbeat(Request $r)
    {
        abort_unless(Analytics::allowed($r), 403);
        $data = $r->validate(['page' => ['required', 'string', 'max:255'], 'property_id' => ['nullable', Rule::exists('properties', 'id')->where('is_active', true)]]);
        $id = $r->session()->get('analytics_session');
        DB::transaction(function () use ($id, $data) {
            $s = $id ? DB::table('analytics_sessions')->where('id', $id)->lockForUpdate()->first() : null;
            if (! $s) {
                return;
            }
            $elapsed = min(30, (int) now()->diffInSeconds($s->last_activity_at, true));
            if ($elapsed < 10) {
                return;
            }
            DB::table('analytics_sessions')->where('id', $id)->update([
                'last_activity_at' => now(), 'current_page' => Analytics::page($data['page']),
                'property_id' => $data['property_id'] ?? null, 'engagement_seconds' => $s->engagement_seconds + $elapsed,
            ]);
            if (! empty($data['property_id'])) {
                $viewId = DB::table('analytics_events')->where('session_id', $id)->where('property_id', $data['property_id'])->where('name', 'property_view')->orderByDesc('id')->value('id');
                if ($viewId) {
                    DB::table('analytics_events')->where('id', $viewId)->increment('engagement_seconds', $elapsed);
                }
            }
        });

        return response()->noContent();
    }
}
