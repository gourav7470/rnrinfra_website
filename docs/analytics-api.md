# Analytics API

All endpoints use Laravel's existing `web` session/CSRF middleware. Send `Accept: application/json`, same-origin cookies and `X-CSRF-TOKEN` on mutations. Public endpoints are limited to 60 requests/minute; event batches contain 1–20 events. Google reporting additionally has its own 10/minute limiter. Standard failures: 401 unauthenticated admin API; 403 consent/role exclusion; 404 disabled discovery feature or unknown report; 422 invalid input; 429 rate limit; 503 unavailable Google configuration/service.

## Discovery

| Method and path | Parameters / result |
|---|---|
| GET `/api/locations/search` | `q`, up to 100 supported city records with active inventory counts |
| GET `/api/search-suggestions` | Existing autocomplete: `q`, city, category, budget |
| GET `/api/properties/filter` | Existing city/category/type/status/builder/keyword/min_price/max_price/sort/page, plus country/state/locality/sector/sub_type/possession_status/min_area/max_area/latitude/longitude/distance |
| GET `/api/properties/nearby` | Required latitude/longitude; radius 1–500 km, default 50; `sort=distance` |
| GET `/api/properties/recommended` | city/category/locality/max_price/property_id; up to 8 real records |
| GET `/api/properties/collections` | city, recent[] (up to 12 IDs; recently viewed output requires consent) |

Coordinate API calls are supported for authorized callers, but the built-in browser city picker calculates distance locally and does not transmit GPS coordinates. Query strings may be recorded by hosting access logs; do not integrate precise-location clients without reviewing hosting logging. Sorts: newest, price_asc, price_desc, featured, popularity, distance (with coordinates). Listings paginate 12 records and retain shareable query URLs. Existing SEO city/category routes continue to render server-side HTML.

## Consent and tracking

`POST /api/analytics/consent`: `{"accepted": true}` or false. `DELETE /api/analytics/data` deletes analytics tied to the current consented browser identity and revokes consent.

`POST /api/analytics/events` example:

```json
{
  "source": "google",
  "medium": "organic",
  "events": [{
    "event_id": "200f1b92-7df2-487c-8da1-e669fef4f8ea",
    "name": "property_view",
    "page": "/property/example-existing-slug",
    "property_id": 123,
    "selected_city_id": 1
  }]
}
```

Example IDs are illustrative; referenced records must exist and properties must be active. A successful batch returns 204. No contact details or coordinates are accepted as tracked fields. Recognized names are listed in `Analytics::EVENTS`: page/property/project view, search, location selection and permission outcomes, budget/type filters, no results, WhatsApp/call/email/brochure clicks, enquiry start, site visit booking, saved/shared property and map view. Only events with real UI actions are emitted automatically; other consumers can use the allowlisted API. Browser conversion events are rejected.

`POST /api/analytics/heartbeat`: `{"page":"/properties","property_id":null}`. Returns 204 and updates the caller's existing server session only. Clients cannot choose another visitor/session ID.

## Admin

`GET /api/admin/analytics/{section}` accepts `period`, `from`, `to`, `page`; property/project reports also accept `q` and `sort=views|enquiries|title`. Sections: overview, realtime, locations, properties, projects, searches, behaviour, sources, devices, leads, campaigns, conversions, scores. Responses contain current `kpis`, `previous`, `rows` paginator, `from`, `to`.

`GET /api/admin/analytics/export?report=properties&format=xlsx` requires `analytics` + `can_export`. Formats: csv (default), xlsx. The matching admin report provides print-to-PDF.

`PUT /admin/analytics/settings` requires `analytics` + `settings`. Boolean enabled/location_enabled/recommendations_enabled/clarity_enabled and retention_days are required. Optional fields: ga4_id, ga4_property_id, clarity_id, search_console_site, bounded `scores` and `weights` dictionaries. Secrets never enter this endpoint.

`GET /api/admin/analytics/google/{type}`: types ga4, search-console, sitemaps, inspection. Date range parameters as above; `dimension` and `offset` for paginated Google reports; `url` for inspection on the configured application host. Provider responses are returned without inventing unavailable metrics. GA dimensions include date, country, region, city, deviceCategory, browser, operatingSystem, sessionSourceMedium, landingPage, pagePath and sessionCampaignName. Search Console dimensions: date, query, page, country, device.
