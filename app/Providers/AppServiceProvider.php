<?php

namespace App\Providers;

use App\Support\PortalCache;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useTailwind();

        View::composer('*', function ($view) {
            if (!isset($view->getData()['siteSettings'])) {
                $view->with('siteSettings', PortalCache::siteSettings());
            }
            if (!isset($view->getData()['navCities'])) {
                $view->with('navCities', PortalCache::navCities());
            }
        });

        View::composer('admin.layouts.nav-items', function ($view) {
            if (!isset($view->getData()['newLeadsCount'])) {
                $view->with('newLeadsCount', PortalCache::newLeadsCount());
            }
            if (!isset($view->getData()['newJobAppsCount'])) {
                $view->with('newJobAppsCount', PortalCache::newJobApplicationsCount());
            }
        });
    }
}
