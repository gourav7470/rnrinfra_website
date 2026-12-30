<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Official read-only Google APIs. Credentials never leave server-side storage. */
class GoogleAnalyticsReports
{
    protected function token(): string
    {
        $path = config('analytics.google_credentials');
        if (! $path || ! is_readable($path)) {
            throw new RuntimeException('Google service account is not configured.');
        }

        return Cache::remember('analytics-google-token:'.hash('sha256', $path), 3000, function () use ($path) {
            $credentials = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
            $encode = fn ($v) => rtrim(strtr(base64_encode(json_encode($v)), '+/', '-_'), '=');
            $claim = $encode(['alg' => 'RS256', 'typ' => 'JWT']).'.'.$encode([
                'iss' => $credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/analytics.readonly https://www.googleapis.com/auth/webmasters.readonly',
                'aud' => 'https://oauth2.googleapis.com/token', 'iat' => time(), 'exp' => time() + 3600,
            ]);
            if (! openssl_sign($claim, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('Google authentication unavailable.');
            }
            $jwt = $claim.'.'.rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
            $response = Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', ['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $jwt]);
            if (! $response->successful() || ! $response->json('access_token')) {
                throw new RuntimeException('Google authentication unavailable.');
            }

            return $response->json('access_token');
        });
    }

    public function report(string $type, string $from, string $to, string $dimension = 'date', int $offset = 0): array
    {
        $settings = Analytics::settings();
        if ($type === 'ga4') {
            if (! preg_match('/^[0-9]+$/', $settings['ga4_property_id'] ?? '')) {
                throw new RuntimeException('GA4 property ID is not configured.');
            }
            $url = 'https://analyticsdata.googleapis.com/v1beta/properties/'.$settings['ga4_property_id'].':runReport';
            $payload = ['dateRanges' => [['startDate' => $from, 'endDate' => $to]], 'dimensions' => [['name' => $dimension]], 'metrics' => array_map(fn ($v) => ['name' => $v], ['totalUsers', 'newUsers', 'activeUsers', 'sessions', 'screenPageViews', 'userEngagementDuration', 'engagementRate', 'bounceRate']), 'limit' => 100, 'offset' => $offset];
        } else {
            if (! $settings['search_console_site']) {
                throw new RuntimeException('Search Console site is not configured.');
            }
            $url = 'https://www.googleapis.com/webmasters/v3/sites/'.rawurlencode($settings['search_console_site']).'/searchAnalytics/query';
            $payload = ['startDate' => $from, 'endDate' => $to, 'dimensions' => [$dimension], 'rowLimit' => 100, 'startRow' => $offset];
        }

        return Cache::remember('google-report:'.hash('sha256', $url.json_encode($payload)), 900, function () use ($url, $payload) {
            $response = Http::withToken($this->token())->timeout(15)->post($url, $payload);
            if (! $response->successful()) {
                throw new RuntimeException('Google report unavailable; check property access, API enablement and quota.');
            }

            return $response->json();
        });
    }

    public function sitemaps(): array
    {
        $site = Analytics::settings()['search_console_site'];
        if (! $site) {
            throw new RuntimeException('Search Console site is not configured.');
        }
        $response = Http::withToken($this->token())->timeout(15)->get('https://www.googleapis.com/webmasters/v3/sites/'.rawurlencode($site).'/sitemaps');
        if (! $response->successful()) {
            throw new RuntimeException('Sitemap report unavailable.');
        }

        return $response->json();
    }

    public function inspect(string $url): array
    {
        $site = Analytics::settings()['search_console_site'];
        if (! $site) {
            throw new RuntimeException('Search Console site is not configured.');
        }
        $response = Http::withToken($this->token())->timeout(15)->post('https://searchconsole.googleapis.com/v1/urlInspection/index:inspect', ['inspectionUrl' => $url, 'siteUrl' => $site, 'languageCode' => 'en-US']);
        if (! $response->successful()) {
            throw new RuntimeException('URL inspection unavailable.');
        }

        return $response->json();
    }
}
