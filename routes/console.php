<?php

use App\Models\City;
use App\Models\SiteSetting;
use App\Support\Analytics;
use App\Support\AnalyticsReport;
use App\Support\PortalCache;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

Artisan::command('analytics:prune {--dry-run}', function () {
    $cutoff = now()->subDays(Analytics::settings()['retention_days']);
    $count = DB::table('analytics_sessions')->where('last_activity_at', '<', $cutoff)->count();
    if (! $this->option('dry-run')) {
        DB::table('analytics_lead_attribution')->where('created_at', '<', $cutoff)->delete();
        DB::table('analytics_events')->where('created_at', '<', $cutoff)->delete();
        DB::table('analytics_sessions')->where('last_activity_at', '<', $cutoff)->delete();
    }
    $this->info("Expired sessions: {$count}");
})->purpose('Apply configured analytics retention without deleting CRM enquiries');

Schedule::command('analytics:prune')->daily()->withoutOverlapping();

Artisan::command('analytics:email-report', function () {
    $recipient = config('analytics.report_recipient');
    if (! config('analytics.email_reports') || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        $this->warn('Scheduled email reporting is not configured.');

        return 0;
    }
    $report = AnalyticsReport::overview(now()->subDay()->startOfDay(), now()->subDay()->endOfDay());
    $body = "RNR Infra daily consented traffic report\n\n".collect($report)->map(fn ($v, $k) => str_replace('_', ' ', $k).': '.$v)->implode("\n");
    Mail::raw($body, fn ($message) => $message->to($recipient)->subject('RNR Infra daily analytics'));
    $this->info('Report submitted to configured mail transport.');
});
Schedule::command('analytics:email-report')->dailyAt('08:00')->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('rnr:seed-if-empty', function () {
    if (! Schema::hasTable('site_settings') || ! Schema::hasTable('cities')) {
        $this->warn('Required tables do not exist yet.');

        return 0;
    }

    if (SiteSetting::count() === 0 && City::count() === 0) {
        $this->info('Database is empty; running RnrDataSeeder...');
        $this->call('db:seed', ['--force' => true]);
        PortalCache::flushPublic();
    } else {
        $this->info('Database already seeded; skipping.');
    }

    return 0;
})->purpose('Seed initial RNR Infra data only when site_settings and cities are both empty');
