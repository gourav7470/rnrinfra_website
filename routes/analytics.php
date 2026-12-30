<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\DiscoveryController;
use App\Http\Controllers\PropertyController;
use Illuminate\Support\Facades\Route;

Route::view('/analytics-privacy', 'pages.analytics-privacy');

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/api/properties/filter', [PropertyController::class, 'index']);
    Route::get('/api/properties/nearby', [DiscoveryController::class, 'nearby']);
    Route::get('/api/properties/recommended', [DiscoveryController::class, 'recommended']);
    Route::get('/api/properties/collections', [DiscoveryController::class, 'collections']);
    Route::get('/api/locations/search', [DiscoveryController::class, 'locations']);
    Route::get('/api/locations/detect-ip', [DiscoveryController::class, 'detectIp']);
    Route::post('/api/analytics/consent', [AnalyticsController::class, 'consent']);
    Route::delete('/api/analytics/data', [AnalyticsController::class, 'forget']);
    Route::post('/api/analytics/events', [AnalyticsController::class, 'events']);
    Route::post('/api/analytics/heartbeat', [AnalyticsController::class, 'heartbeat']);
});

Route::middleware(['admin:analytics', 'throttle:60,1'])->group(function () {
    Route::get('/api/admin/analytics/google/{type}', [App\Http\Controllers\Admin\AnalyticsController::class, 'google'])->middleware('throttle:10,1,google-reports')->name('admin.analytics.google');
    Route::get('/api/admin/analytics/export', [App\Http\Controllers\Admin\AnalyticsController::class, 'export'])->middleware('admin:can_export')->name('admin.analytics.export');
    Route::get('/api/admin/analytics/{section}', [App\Http\Controllers\Admin\AnalyticsController::class, 'index']);
    Route::put('/admin/analytics/settings', [App\Http\Controllers\Admin\AnalyticsController::class, 'settings'])->middleware('admin:settings')->name('admin.analytics.settings');
    Route::get('/admin/analytics/{section?}', [App\Http\Controllers\Admin\AnalyticsController::class, 'index'])->name('admin.analytics.index');
});
