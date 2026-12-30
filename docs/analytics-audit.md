# Repository audit and implementation plan

Audit date: 2026-12-29. Baseline branch: `backup/pre-analytics-20261229`. The working tree was clean when the backup branch was created. No production deployment or production database migration was performed.

## Existing architecture

- Laravel 12 / PHP 8.2+, Eloquent, Blade, Tailwind, Vite. Existing PHP, Composer and Node dependencies were reused; no runtime dependency was added.
- The application configuration supports MySQL and SQLite. The previous PHPUnit configuration pointed at the application MySQL database. Tests now force an isolated SQLite `:memory:` database, run migrations and seed development fixtures there.
- Properties double as project records. Cities are related through `city_id`. Existing property statuses, subtypes, builder names and formatted prices are reused. Unknown coordinates and numeric floor areas are left empty.
- Public routes live in `routes/web.php`, including legacy WordPress city/category URLs. Existing dynamic filtering is implemented through `partials/auto-filter-script.blade.php`; the upgrade extends it.
- `Inquiry` is the internal CRM. Contact details remain there, separate from anonymous activity. Existing status values remain valid.
- The custom admin authenticates through sessions and `AdminMiddleware`; staff permissions are explicit. Analytics adds an `analytics` permission and retains separate `settings` and `can_export` checks.
- No existing analytics chart library or independent project model was found. Lightweight native chart elements are used; project reports explicitly identify their shared property data source.
- `.cpanel.yml` deploys through rsync into `public_html`, installs dependencies and caches configuration/views. Automatic migrations and seed-if-empty were removed from this workflow. Production migration is now an explicitly approved manual step.
- The public website was reviewed read-only. The web tool returned an older indexed representation, so it does **not** establish which commit or application is currently deployed. Hosting access and production schema parity remain deployment gates.

## Phases implemented

1. Additive schema, feature flags, city/coordinate filters, discovery APIs, consent, validated event batches, heartbeat, retention and privacy controls. Extend existing public UI without replacing its theme or routes.
2. Authorized analytics navigation, date ranges and comparisons, live sessions, property/project and location reports, native activity charts, CSV/XLSX exports and print-to-PDF.
3. Deduplicated enquiry handling, consented attribution, configured campaign identifiers, expanded CRM status lifecycle and an optional queued CRM adapter contract.
4. Configurable recommendation weights, homepage collections and similar properties, capped lead scores, read-only official Google reporting adapters, scheduled report command and operations documentation.

Tests were run at phase checkpoints and after integration. See `analytics-testing.md` for final evidence and limits. Configuration requirements and optional integrations are documented separately from verified local behavior.
