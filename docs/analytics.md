# Analytics and location setup

Read `analytics-deployment.md` before using these changes on production. New public modules default **off**. Existing public routes, property records, forms and branding are retained.

## Enable on development or staging

1. Install existing Composer dependencies. Run the new migration on an approved, backed-up database. Never seed production.
2. Set `ANALYTICS_ENABLED`, `LOCATION_ENABLED`, and `RECOMMENDATIONS_ENABLED` as appropriate. Database values saved in **Website Analytics → Settings** override their environment defaults. Turning a module off in the environment alone will not override a saved enabled setting.
3. Grant staff the `analytics` permission. Export additionally requires `can_export`; settings additionally require `settings`. Super administrators retain their existing access.
4. Enter verified city/property coordinates through the existing editors. Enter `area_sqft` and sector where known. Empty values are excluded from distance searches rather than guessed. City geolocation runs entirely in the browser, with explicit permission; coordinates are neither stored nor sent to tracking.
5. Add cPanel cron `* * * * * cd /absolute/application/path && php artisan schedule:run >> /dev/null 2>&1`. Inspect `analytics:prune --dry-run` before enabling retention on an existing dataset.
6. Run `npm run build` for production assets. The new browser script is served directly as `public/js/rnr-analytics.js`; it needs no runtime build service.

## Google and Clarity credentials

| Setting | Purpose |
|---|---|
| `GA4_MEASUREMENT_ID` / admin GA4 ID | Direct GA4 collection after consent |
| `GA4_PROPERTY_ID` / admin property ID | Official Data API reports |
| `GOOGLE_ANALYTICS_CREDENTIALS` | Absolute server-only service-account JSON path outside the web root |
| `SEARCH_CONSOLE_SITE` | Verified URL-prefix or `sc-domain:` property |
| `SEARCH_CONSOLE_VERIFICATION` | Optional escaped verification meta token |
| `CLARITY_PROJECT_ID`, `CLARITY_ENABLED` | Optional consent-gated recordings |
| `ANALYTICS_CAMPAIGNS` | Comma-separated approved, non-personal campaign identifiers |
| `ANALYTICS_INTERNAL_IPS` | Comma-separated exact IP exclusions, evaluated without storing them |

Enable Google Analytics Data API and Search Console API in the associated Google Cloud project. Grant the service account read access to the GA4 property and the verified Search Console property. Upload credentials through the hosting secret/file mechanism with restrictive permissions; never through public assets or source control. Actual account authorization has not been performed in this workspace.

Direct GA4 is used instead of introducing GTM. Before enabling, remove duplicate tags from any externally managed theme/container and disable enhanced-measurement automatic page views, form interactions and other automatic events that might include personal URLs. The application sends one controlled page-view event, strips query strings, overrides page title/referrer, disables advertising signals, and forwards only event names and numeric property IDs. Create the event-scoped `property_id` custom dimension in GA4 Admin; mark `generate_lead` as a key event. These remote changes require account access and were not executed.

Configure Clarity **strict masking** and require consent in the project dashboard before enabling it. The application masks the body, sends ConsentV2 analytics-only consent, and does not start recordings on query-bearing pages. Browser automation tested local tracking with these third-party IDs unset; live collection/recording validation remains required.

References: [GA4 manual page views](https://developers.google.com/analytics/devguides/collection/ga4/views), [GA4 reporting](https://developers.google.com/analytics/devguides/reporting/data/v1/rest/v1beta/properties/runReport), [Search Console query](https://developers.google.com/webmaster-tools/v1/searchanalytics/query), [Google service-account authorization](https://developers.google.com/identity/protocols/oauth2/service-account), [Clarity consent](https://learn.microsoft.com/en-us/clarity/clarity-consent-api-v2).

## Data definitions and privacy

- First-party records cover **consented traffic only** and exclude signed-in admins/staff, configured internal IPs and recognized bot user agents. They are estimates, not independently verified human counts.
- Server-generated session IDs expire after 30 minutes of inactivity. Live activity uses a five-minute timeout. A consented encrypted, HTTP-only visitor cookie supports returning-visitor estimation within retention. Consent itself is kept in the application session; expired sessions ask again.
- A visible, recently interacted-with page sends a heartbeat every 30 seconds. Engagement accrues at most 30 seconds per heartbeat, with a minimum ten-second server interval. An engaged session means at least ten measured seconds. These definitions intentionally differ from GA4.
- Selected search location, actual property location and Google's approximate physical visitor location are different concepts. First-party reports never invent a physical location from a search selection. Google location reports are available in the SEO/Google API panel once authorized.
- Campaign source/medium use fixed lists. Campaign names are stored only when present in `ANALYTICS_CAMPAIGNS`. Raw query strings, search text, referrer URLs, advertising click IDs, phone numbers, email addresses and GPS coordinates are not copied into analytics.
- Client event UUIDs deduplicate retries. Browser-supplied `generate_lead` and `contact_form_submit` events are rejected: CRM attribution is created only after a valid saved enquiry. Successful AJAX callback enquiries can forward one GA4 lead event; ordinary HTML form enquiries are counted in internal CRM reports.
- Repeated matching phone/property/email/message submissions within ten minutes reuse the existing enquiry. Existing users and leads are never reset. A separate database unique submission key backs concurrent creation.
- Lead score is a snapshot at enquiry time, capped at 100. Each event/property pair contributes once per session. Default thresholds: Cold below 25, Warm 25–59, Hot 60+. A repeat click cannot repeatedly increase the score. Scores are not a guarantee of intent.
- Retention defaults to 90 days and is configurable from 7–365 days. `analytics:prune` deletes expired activity and attribution, never CRM enquiries. Deleting browser analytics removes associated session/event/attribution records. Aggregate chart caches expire within 60 seconds. Google caches last 15 minutes; third-party retention/deletion is managed separately in provider accounts.
- Consent withdrawal stops local collection, clears recommendation history, revokes loaded provider consent and reloads without provider scripts. Existing explicit saved-property functionality is preserved as a user-requested preference.

## Reporting and recommendations

Date filters support today, yesterday, 7/30/90 days, this/last month, this year and a custom range up to 366 days. Previous comparison uses the equal-length preceding period. Live counts are current, independent of the date filter. Property and project reports share the existing catalogue; first-party enquiry performance uses attributed enquiries, while conversion-status reports use internal CRM records.

Charts summarize observed daily/monthly/weekly/hourly activity, sources, devices, selected cities, properties and campaign sessions. Independent engagement-stage counts are labeled separately from the sequential session-start cohort (visit → search → property → contact click → confirmed enquiry → current CRM converted status). Visitors who enquire without that sequence remain in aggregate lead totals but not the strict funnel. Property engagement uses bounded heartbeat time allocated to the latest property view. Popularity score is views plus five times attributed enquiries for the chosen period. CSV is streamed and formula-prefixed strings are escaped. XLSX uses literal string cells. Print/Save PDF prints the current report page; CSV/XLSX export all rows in the chosen report range.

Recommendations rank actual active records by selected city, category, locality, budget and featured status, with existing view counts as a tie-breaker. Similar properties exclude the current property. Homepage collections include recommendations, selected-city listings, popular city properties, featured projects, recent views and seven-day trending records. Empty collections are omitted. No paid AI service is required.

## Optional integrations and deliberate limits

- External CRM: bind `App\Contracts\LeadCrmIntegration` in a service provider and run a queue worker. `SyncInquiryToCrm` supplies a stable `inquiry-{id}` idempotency key and retries three times. No vendor endpoint or credential has been invented. The existing internal CRM remains the default.
- Scheduled email: configure a real mail transport, `ANALYTICS_REPORT_RECIPIENT`, and `ANALYTICS_EMAIL_REPORTS=true`. The daily 08:00 task contains aggregate KPIs only. No email was sent during implementation.
- IP geolocation, interactive maps, AI recommendations, GTM, Meta Pixel/CAPI and Google Ads conversion upload remain optional, unconfigured integrations. Core location selection and recommendation functions work without them. Ad-platform cost/ROI and revenue reports are not fabricated when spend/revenue records are absent.
- No separate project entity, verified sales revenue, advertised spend, or definitive cross-device user identity exists in the current schema. A CRM lead with status `converted` is counted as a confirmed sale; legacy `closed` is not silently reclassified.
- Raw keyword/search history, a dedicated AI recommender and a preaggregated warehouse are not included. Large installations should benchmark indexed live queries and add scheduled rollups before enabling high-volume tracking.
- Browser recordings, Google account permissions, MySQL execution plans, production backup restoration and real-device Safari testing need staging/production-owner verification. Local tests do not certify those integrations or production readiness.
