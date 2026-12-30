<?php

return [
    'enabled' => env('ANALYTICS_ENABLED', false),
    'location_enabled' => env('LOCATION_ENABLED', false),
    'recommendations_enabled' => env('RECOMMENDATIONS_ENABLED', false),
    'ga4_id' => env('GA4_MEASUREMENT_ID', ''),
    'ga4_property_id' => env('GA4_PROPERTY_ID', ''),
    'clarity_id' => env('CLARITY_PROJECT_ID', ''),
    'clarity_enabled' => env('CLARITY_ENABLED', false),
    'google_credentials' => env('GOOGLE_ANALYTICS_CREDENTIALS'),
    'search_console_site' => env('SEARCH_CONSOLE_SITE', ''),
    'search_console_verification' => env('SEARCH_CONSOLE_VERIFICATION', ''),
    'retention_days' => 90,
    'campaigns' => array_values(array_filter(explode(',', env('ANALYTICS_CAMPAIGNS', '')))),
    'active_minutes' => 5,
    'email_reports' => env('ANALYTICS_EMAIL_REPORTS', false),
    'report_recipient' => env('ANALYTICS_REPORT_RECIPIENT'),
    'internal_ips' => array_filter(explode(',', env('ANALYTICS_INTERNAL_IPS', ''))),
    'scores' => ['property_view' => 5, 'brochure_download' => 10, 'whatsapp_click' => 15, 'call_click' => 15, 'generate_lead' => 25, 'site_visit_booking' => 30],
    'weights' => ['city' => 30, 'category' => 20, 'locality' => 15, 'budget' => 15, 'featured' => 5],
];
