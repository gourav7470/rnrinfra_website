# Verification report — 2026-12-29

## Completed locally

| Check | Result |
|---|---|
| `php artisan test` | **29 passed, 438 assertions** |
| New analytics feature suite | 12 tests; consent, deduplication, role/export/settings authorization, real filtering/recommendations, attribution, retention, XLSX safety, Google API request validation, bounded heartbeat, sequential journey and property engagement |
| Existing portal regression suite | Passed: existing pages/SEO routes, search/autocomplete, enquiries/subscriptions, admin/staff CRUD, careers, uploads, caching, preloader and responsive safeguards |
| Chrome browser checks | Passed at 1440×1000 and 390×844: no collection before consent, acceptance/withdrawal, manual city navigation, geolocation granted, denied fallback, AJAX empty results, no horizontal overflow and no page JavaScript errors |
| GPS minimization | Browser request payload checks contain no latitude; city detection stays client-side |
| `npm run build` | Passed; 62 modules, production CSS/JS manifest generated |
| `node --check public/js/rnr-analytics.js` | Passed |
| Laravel Pint | Applied to changed PHP files |
| `git diff --check` | Passed |
| New route registration | Confirmed public and admin endpoints, including separate Google rate limiter |

PHPUnit forces SQLite `:memory:` and loads development fixtures only there. Browser tests used separate SQLite files under ignored `storage/framework/testing/`, with `APP_ENV=testing`. The ordinary application database and production database were not migrated, reset or seeded. The local browser server was stopped after verification.

Browser tests deliberately use a normal Chrome user-agent because automated `HeadlessChrome` traffic is excluded by the application's bot filter. Bot exclusion is tested separately through PHPUnit. Geolocation grant tests verified the supported fallback for unconfigured city coordinates; distance math with configured property coordinates is covered by the backend tests.

Google responses were mocked for request-contract tests. No real Google, Clarity, CRM, email, advertising-platform or production deployment success is claimed. CSV/XLSX checks cover generation and spreadsheet-formula safety; desktop Excel compatibility still needs owner review. PDF output is through the browser print dialog rather than a server PDF engine.

## Reproduce browser checks

Install the test-only tool outside application dependencies:

```powershell
npm.cmd install --prefix storage/framework/testing/browser --no-save --package-lock=false playwright
```

In a **separate shell**, explicitly configure a disposable SQLite file. Do not copy the following environment values into production:

```powershell
$env:APP_ENV='testing'
$env:DB_CONNECTION='sqlite'
$env:DB_DATABASE='D:\rnrinfra-laravel\storage\framework\testing\analytics-browser-new.sqlite'
$env:CACHE_STORE='array'
$env:SESSION_DRIVER='file'
$env:ANALYTICS_ENABLED='true'
$env:LOCATION_ENABLED='true'
$env:RECOMMENDATIONS_ENABLED='true'
New-Item -ItemType File -Path $env:DB_DATABASE
php artisan migrate --seed --no-interaction
php -S 127.0.0.1:8765 -t public server.php
```

Then run `node tests/browser/analytics.cjs`. Chrome defaults to `C:/Program Files/Google/Chrome/Application/chrome.exe`; set `CHROME_PATH` if necessary. Results and screenshots are written under `storage/framework/testing/`. Stop the fixture server afterward. Never run this fixture setup against the normal application database.

## Remaining release gates

- Full production source/uploads/database backup and verified restoration to staging.
- MySQL migration/index-plan and representative-volume performance checks. SQLite passing does not prove MySQL execution plans, locking behavior or throughput.
- Real Safari/iOS and Android checks, GA4 DebugView/deduplication, strict Clarity masking, Search Console permissions and provider quotas.
- Confirmed cPanel release/baseline parity, scheduler/queue/mail operation, HTTPS/session configuration and reviewed privacy disclosures.
- Owner approval for production deployment and the production migration.

The new migration's rollback method intentionally refuses destructive schema rollback. The documented recovery procedure is feature disablement and code rollback retaining additive data; production restoration was not performed locally.
