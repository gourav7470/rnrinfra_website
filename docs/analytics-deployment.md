# Deployment and rollback

**No production deployment is authorized by this change. Obtain explicit owner approval after reviewing the release, backups, staging evidence and migration plan.** `.cpanel.yml` no longer automatically migrates or seeds.

## Before approval

1. Confirm this repository matches the currently deployed Laravel application and identify its PHP/MySQL versions, database, document root and deployment commit. The public indexed website alone cannot establish this.
2. Preserve a release branch/tag and run `git status --short`. The local pre-change branch is `backup/pre-analytics-20261229`. Do not include credentials, browser fixtures, logs or node_modules in the release.
3. Use cPanel Backup or an approved operator to create a **complete production source/upload/config backup and database dump** outside `public_html`. Restrict access and encrypt transferred backups. A Git branch is not a database/upload backup. No production backup was taken in this workspace because production hosting/database access has not been established.
4. For MySQL, use a protected option file rather than putting passwords on the command line: `mysqldump --defaults-extra-file=/private/mysql-backup.cnf --single-transaction --routines --triggers DATABASE > /private/release-database.sql`. Verify storage engines support the chosen consistency mechanism and capture concurrent schema changes during a maintenance window. Record file checksums and test restoration to a separate staging database.
5. Stage the exact release against a sanitized production schema copy. Review `php artisan migrate:status`; the only newly introduced migration should be `2026_12_29_000001_add_location_and_analytics`. Older repository migrations include content changes and must not be run blindly against an unknown production baseline.
6. Run `php artisan test`, the documented browser checks, `npm run build`, and inspect `php artisan migrate --pretend` on staging. Test MySQL distance functions/index plans and migration duration. The new migration adds columns/tables/indexes without deleting business records, but MySQL DDL may lock tables and is not universally transactional.
7. Configure flags off, correct HTTPS `APP_URL`, `APP_DEBUG=false`, secure session cookies, private service-account path if needed, internal exclusions, queue/cron/mail and backup retention. Validate provider masking and GA4 enhanced measurement settings before activation.
8. Review outstanding limits in `analytics.md`. Obtain explicit approval for both deployment and the production migration. Do not deploy incomplete optional integrations as enabled features.

## After approval only

1. Use the existing cPanel Git workflow to deploy the reviewed release with public flags off. No production commands were executed during local implementation.
2. In the maintenance window, run the reviewed additive migration explicitly. Prefer the exact reviewed migration path when the baseline is already current: `php artisan migrate --path=database/migrations/2026_12_29_000001_add_location_and_analytics.php --force`. If the migration fails partway on MySQL, inspect actual schema and repair deliberately; do not rerun blindly, roll back tables, or seed.
3. Run only necessary cache refreshes: `php artisan config:cache` and `php artisan view:cache`. Preserve sessions/uploads. Start the cron task and any configured CRM queue worker.
4. Verify existing homepage, property/legacy city URLs, enquiry form, admin login/permissions and SEO metadata. Enable location first; populate verified coordinates. Enable recommendations, then consented analytics. Saved DB settings override environment flags.
5. Verify no analytics requests before acceptance, rejection/withdrawal behavior, masked recordings, a single page-view event, confirmed enquiry attribution and rate limits. Test GA4 DebugView and real Search Console access using authorized accounts. Confirm no contact data or GPS appears in event payloads.
6. Monitor HTTP failures, application logs, database write rate, query latency, queue failures, scheduler and provider quotas. Record live verification results separately from local tests.

## Rollback

1. Turn off `enabled`, `location_enabled`, `recommendations_enabled` and `clarity_enabled` in Analytics Settings. If the admin is unavailable, use an authorized server console to set those stored keys to JSON `false`; environment changes alone do not override DB settings. Rebuild config cache as needed.
2. Redeploy the verified pre-change application commit using the existing workflow, preserving `.env`, uploads, storage and database. Additive schema and collected data may remain for investigation. Restore the previous compiled assets with the old release.
3. **Do not use `migrate:rollback`, `migrate:fresh`, truncate, or seed in production.** The new migration explicitly refuses `down()` so Laravel cannot mark a data-retaining rollback as successful and subsequently try to recreate existing tables.
4. Test existing routes, lead capture and admin again. A database restore should be a separately approved recovery action, accounting for leads and content created since the backup; never blindly overwrite newer business data.
5. Retain incident evidence and backups securely. Remove retained analytics later only under the approved retention/deletion process.
