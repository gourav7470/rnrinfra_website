<?php

use App\Models\City;
use App\Models\SiteSetting;
use App\Support\PortalCache;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('rnr:seed-if-empty', function () {
    if (!Schema::hasTable('site_settings') || !Schema::hasTable('cities')) {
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
