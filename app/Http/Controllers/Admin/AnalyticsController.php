<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Analytics;
use App\Support\AnalyticsCharts;
use App\Support\AnalyticsReport;
use App\Support\GoogleAnalyticsReports;
use App\Support\SpreadsheetExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AnalyticsController extends Controller
{
    public const SECTIONS = ['overview', 'realtime', 'locations', 'properties', 'projects', 'searches', 'behaviour', 'sources', 'devices', 'leads', 'campaigns', 'conversions', 'seo', 'export', 'scores', 'settings'];

    public function index(Request $r, string $section = 'overview')
    {
        abort_unless(in_array($section, self::SECTIONS), 404);
        if ($section === 'settings') {
            abort_unless($r->user()->hasPermission('settings'), 403);
        }
        [$from,$to] = AnalyticsReport::range($r);
        $duration = $from->diffInSeconds($to) + 1;
        $kpis = AnalyticsReport::overview($from, $to);
        $previous = AnalyticsReport::overview($from->copy()->subSeconds($duration), $from->copy()->subSecond());
        $query = AnalyticsReport::rows($section, $from, $to);
        $r->validate(['q' => 'nullable|string|max:120', 'sort' => 'nullable|in:views,enquiries,title']);
        if (in_array($section, ['properties', 'projects'])) {
            if ($r->filled('q')) {
                $query->where('p.title', 'like', '%'.$r->input('q').'%');
            }
            if ($r->filled('sort')) {
                $query->reorder($r->input('sort'), $r->input('sort') === 'title' ? 'asc' : 'desc');
            }
        }
        $rows = $query->paginate(30)->withQueryString();
        $settings = Analytics::settings();
        $charts = $section === 'overview' ? AnalyticsCharts::build($from, $to) : [];
        if ($r->expectsJson()) {
            return response()->json(compact('kpis', 'previous', 'rows', 'from', 'to'));
        }

        return view('admin.analytics.index', compact('section', 'kpis', 'previous', 'rows', 'from', 'to', 'settings', 'charts'));
    }

    public function settings(Request $r)
    {
        $data = $r->validate([
            'enabled' => 'required|boolean', 'location_enabled' => 'required|boolean', 'recommendations_enabled' => 'required|boolean', 'clarity_enabled' => 'required|boolean',
            'ga4_id' => ['nullable', 'regex:/^G-[A-Z0-9]{4,20}$/'], 'ga4_property_id' => ['nullable', 'regex:/^[0-9]{1,20}$/'],
            'clarity_id' => ['nullable', 'regex:/^[a-zA-Z0-9]{3,30}$/'], 'retention_days' => 'required|integer|between:7,365',
            'search_console_site' => ['nullable', 'string', 'max:255', 'regex:~^(sc-domain:[a-zA-Z0-9.-]+|https://[a-zA-Z0-9./_-]+)$~'],
            'scores' => 'sometimes|array:property_view,brochure_download,whatsapp_click,call_click,generate_lead,site_visit_booking', 'scores.*' => 'required|integer|between:0,100',
            'weights' => 'sometimes|array:city,category,locality,budget,featured', 'weights.*' => 'required|integer|between:0,100',
        ]);
        foreach (['scores', 'weights'] as $key) {
            if (isset($data[$key])) {
                $data[$key] = array_replace(Analytics::settings()[$key], $data[$key]);
            }
        }
        DB::transaction(function () use ($data) {
            foreach ($data as $key => $value) {
                DB::table('analytics_settings')->updateOrInsert(['key' => $key], ['value' => json_encode($value)]);
            }
        });

        return back()->with('success', 'Analytics settings saved.');
    }

    public function google(Request $r, string $type)
    {
        abort_unless(in_array($type, ['ga4', 'search-console', 'sitemaps', 'inspection']), 404);
        [$from,$to] = AnalyticsReport::range($r);
        $dimensions = $type === 'ga4' ? ['date', 'country', 'region', 'city', 'deviceCategory', 'browser', 'operatingSystem', 'sessionSourceMedium', 'landingPage', 'pagePath', 'sessionCampaignName'] : ['date', 'query', 'page', 'country', 'device'];
        $d = $r->validate(['dimension' => ['nullable', Rule::in($dimensions)], 'offset' => 'nullable|integer|min:0|max:100000', 'url' => 'nullable|url|max:2048']);
        if ($type === 'inspection') {
            abort_unless(isset($d['url']) && parse_url($d['url'], PHP_URL_HOST) === parse_url(config('app.url'), PHP_URL_HOST), 422, 'Choose a URL on this website.');
        }
        try {
            $client = app(GoogleAnalyticsReports::class);
            if ($type === 'sitemaps') {
                return response()->json($client->sitemaps());
            }
            if ($type === 'inspection') {
                return response()->json($client->inspect($d['url']));
            }

            return response()->json($client->report($type, $from->toDateString(), $to->toDateString(), $d['dimension'] ?? 'date', $d['offset'] ?? 0));
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Google reports are unavailable. Configure server credentials and authorized property access.'], 503);
        }
    }

    public function export(Request $r)
    {
        $r->validate(['format' => 'nullable|in:csv,xlsx']);
        $r->validate(['report' => 'required|in:overview,properties,projects,locations,sources,devices,campaigns,leads,searches,conversions,behaviour']);
        [$from,$to] = AnalyticsReport::range($r);
        if ($r->input('format') === 'xlsx') {
            $path = SpreadsheetExport::create(AnalyticsReport::rows($r->input('report'), $from, $to)->cursor());

            return response()->download($path, 'analytics-'.$r->input('report').'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Cache-Control' => 'no-store'])->deleteFileAfterSend(true);
        }

        return response()->streamDownload(function () use ($r, $from, $to) {
            $out = fopen('php://output', 'w');
            $header = false;
            foreach (AnalyticsReport::rows($r->input('report'), $from, $to)->cursor() as $row) {
                $row = (array) $row;
                if (! $header) {
                    fputcsv($out, array_keys($row));
                    $header = true;
                }
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[\s]*[=+@-]/', $v) ? "'".$v : $v, $row));
            }
            fclose($out);
        }, 'analytics-'.$r->input('report').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }
}
