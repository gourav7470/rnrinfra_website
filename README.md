# RNR Infra — Real Estate Investment Advisory & Property Portal

> **Analytics upgrade:** Setup, API, privacy, testing and explicit-approval deployment instructions are in [docs/analytics.md](docs/analytics.md), [docs/analytics-api.md](docs/analytics-api.md), and [docs/analytics-deployment.md](docs/analytics-deployment.md). Production must never be seeded. New modules default off.

A full-stack **Laravel 12** real estate portal and custom admin CRM built for **RNR Infra**, featuring property search across Commercial, Residential, and Studio Apartments, multi-city listings, photo & video walkthrough galleries, WhatsApp-integrated lead capture, research/blog CMS, and role-based Admin & Staff management.

---

## Tech Stack

- **Backend:** PHP `^8.2`, Laravel `^12.0`
- **Database:** MySQL (configured in `phpunit.xml` as `rnrinfra_db`; supports any Laravel-supported driver via `.env`)
- **Frontend:** Blade templates, Tailwind CSS (`public/css/rnr-tailwind.css` via `tailwind.rnr.config.js`), Vite (`^7.0.7`)
- **Testing:** PHPUnit `^11.5.50` (`tests/Feature/RnrPortalTest.php`, `tests/Feature/PreloaderAndPerformanceTest.php`)

---

## Key Features

### Public Website
- **Homepage & Portfolio Showcase (`/`):** City selector, category counters (Commercial, Residential, Studio), featured projects carousel/grid, top builders breakdown, and latest market insights.
- **Property Search & Live Autocomplete (`/properties`, `/api/search-suggestions`):** Filter by city, category (`commercial`, `residential`, `studio`), builder, listing status (`for_sale`, `for_lease`, `new_launch`, `ready_to_move`), budget range (`min_price` / `max_price`), multi-token keyword search, and sorting, with fallback alternative recommendations.
- **Property Detail Pages (`/property/{slug}`):** Photo gallery, uploaded HTML5 walkthrough videos & YouTube/external video embeds (`property_videos`), highlights, amenities, location distances, RERA number, view tracking, and saved-properties support.
- **Legacy WordPress SEO URL Compatibility:** Clean support and redirects for legacy city/category URLs (`/commercial-property-for-sale-{city}`, `/residential-property-for-sale-{city}`, `/studio-apartments-for-sale-{city}`, and project slug redirects).
- **Lead & VIP Subscription Capture (`POST /inquiries`, `POST /subscribe`):** Saves inquiries and newsletter subscribers to the database and returns pre-filled WhatsApp consultation URLs.
- **CMS Pages & Market Blog:** Editable research/company pages (`/our-story`, `/due-diligence-process`, `/why-commercial-real-estate`, `/knowledge-centre`, `/careers`), blog (`/blog`, `/blog/{slug}`), and contact page (`/contact-us`).
- **Performance & Caching:** Branded preloader (`#rnrPageLoader`), lazy-loaded images, `PortalCache` / `SiteSetting` response caching with automatic invalidation, and `server.php` static serving with `ETag`, `Cache-Control`, and HTTP `206` byte-range streaming for videos.

### Custom Admin & Staff Portal (`/admin`)
- **Dual-Mode Authentication (`/admin/login`):** Supports `Admin` and `Staff` sign-in modes with active/inactive account checks.
- **Role-Based Access Control (RBAC):** Granular module and action permissions (`properties`, `cities`, `inquiries`, `subscribers`, `posts`, `pages`, `settings`, `staff`, `can_delete`, `can_export`) enforced via `AdminMiddleware`.
- **Dashboard (`/admin`):** Live counts for properties, active listings, new inquiries, subscribers, posts, cities, recent leads, top-viewed properties, and city breakdown.
- **Properties Manager (`/admin/properties`):** Full CRUD, featured/active toggles, multi-image gallery uploads with automatic JPEG optimization (`App\Support\ImageOptimizer`), and multi-video uploads or YouTube/external URLs.
- **Leads CRM & Subscribers (`/admin/inquiries`, `/admin/subscribers`):** Status tracking (`new`, `contacted`, `site_visit`, `closed`), admin notes, and CSV exports.
- **Content & Global Settings (`/admin/posts`, `/admin/pages`, `/admin/cities`, `/admin/settings`):** Manage blog articles, company pages, cities, branding logos, hero banner, WhatsApp/phone numbers, office addresses, and social links.
- **Team & Permissions (`/admin/staff`):** Create/edit staff users, assign per-module permissions, and toggle account status.

---

## Project Structure

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/          # Auth, Dashboard, Properties, Cities, Inquiries, Subscribers, Posts, Pages, Settings, Staff
│   │   ├── ContentController.php
│   │   ├── HomeController.php
│   │   ├── LeadController.php
│   │   └── PropertyController.php
│   └── Middleware/AdminMiddleware.php
├── Models/                 # City, Inquiry, Page, Post, Property, PropertyImage, PropertyVideo, SiteSetting, Subscriber, User
└── Support/                # ImageOptimizer.php, PortalCache.php
database/
├── migrations/             # Core Laravel tables + RNR tables, user role/permissions, property_videos
└── seeders/
    ├── DatabaseSeeder.php
    ├── RnrDataSeeder.php
    └── data/seed_bundle.json
public/
├── css/rnr-tailwind.css    # Precompiled Tailwind stylesheet
└── uploads/                # Brand logos, hero banners, city, blog & property media
resources/views/            # Public & admin Blade templates
routes/web.php              # Public, legacy SEO & /admin routes
server.php                  # Custom PHP built-in server router with MIME, ETag & byte-range video support
tests/Feature/              # RnrPortalTest.php, PreloaderAndPerformanceTest.php
```

---

## Local Setup

### 1. Prerequisites
- PHP `>= 8.2` (with `pdo_mysql`, `gd`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `xml`)
- Composer
- MySQL (or another database configured in `.env`)
- Node.js & npm *(optional — precompiled `public/css/rnr-tailwind.css` is already included)*

### 2. Installation

```bash
git clone https://github.com/gourav7470/rnrinfra_website.git
cd rnrinfra_website

composer install
cp .env.example .env
php artisan key:generate
```

Update `.env` with your database connection details (for example MySQL):

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=rnrinfra_db
DB_USERNAME=root
DB_PASSWORD=your_password
```

### 3. Migrate & Seed Database

```bash
php artisan migrate --seed
```

`RnrDataSeeder` populates:
- **5 Cities:** Noida, Gurugram, Mumbai, Pune, Goa
- **28 Properties** with photo galleries
- **12 Blog Posts**
- **5 Company/Research Pages** (`our-story`, `due-diligence-process`, `why-commercial-real-estate`, `knowledge-centre`, `careers`)
- **Default Site Settings** & sample CRM inquiries/subscribers
- **Default Super Admin Account**

### 4. Run the Application

Using Laravel's built-in server:

```bash
php artisan serve
```

Or using the included `server.php` (recommended locally for video byte-range streaming and static asset caching):

```bash
php -S 127.0.0.1:8000 -t public server.php
```

> **Windows (AMPPS):** If your project is located at `D:\rnrinfra-laravel` with AMPPS installed, you can also launch MySQL and the local PHP server using `START_RNR_WEBSITE.bat`.

If you modify Blade templates or Tailwind classes and want to rebuild frontend assets:

```bash
npm install
npm run build
```

> Compiled Vite assets in `public/build/` (alongside `public/css/rnr-tailwind.css`) are committed so shared/cPanel servers do not require Node.js.

---

## cPanel Deployment (`public_html`)

This repository includes [`.cpanel.yml`](.cpanel.yml) and a root [`.htaccess`](.htaccess) configured for single-folder cPanel deployment into `$HOME/public_html`:

- **Root `.htaccess`:** Forwards incoming web requests to `public/` while blocking direct HTTP access to dotfiles (`.env`, `.git`, `.cpanel.yml`) and internal Laravel directories (`app/`, `bootstrap/`, `config/`, `database/`, `resources/`, `routes/`, `storage/`, `tests/`, `vendor/`), while allowing `.well-known/` for cPanel AutoSSL.
- **`.cpanel.yml`:** Syncs the repository into `$HOME/public_html` (preserving `.env`, `storage/` runtime files, `vendor/`, and existing uploaded media), ensures writable `storage/` and `bootstrap/cache/` permissions, runs `composer install --no-dev --optimize-autoloader --no-interaction` if Composer is installed on cPanel, and runs `php artisan config:cache` and `view:cache` once `.env` and `vendor/` exist. Migrations require separate explicit approval; automatic migration and seeding are disabled.

### First-Time cPanel Setup Steps
1. In **cPanel » Git™ Version Control**, create/clone `https://github.com/gourav7470/rnrinfra_website.git` (for example in `/home/<user>/repositories/rnrinfra_website`) and click **Update from Remote** -> **Deploy HEAD Commit**.
2. In `$HOME/public_html`, create `.env` (copied from `.env.example`), set `APP_NAME="RNR Infra"`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `APP_KEY` (`php artisan key:generate` or `php artisan key:generate --show`), and your cPanel MySQL database credentials.
3. If your cPanel server does not provide Composer CLI, upload `vendor/` (generated via `composer install --no-dev --optimize-autoloader`) into `$HOME/public_html/vendor/`.
4. Follow the backup, staging and approval checklist in `docs/analytics-deployment.md` before running reviewed production migrations manually. Never run demo seeders on production:
   ```bash
   php artisan migrate --force
   ```

---

## Default Admin Credentials

- **Admin Login URL:** `http://127.0.0.1:8000/admin/login`
- **Email:** `admin@rnrinfra.in`
- **Password:** Development fixtures only; provision production admin credentials securely and do not publish them.

> Change the default password immediately before deploying to a live/production environment.

---

## Running Tests

`phpunit.xml` forces feature tests to isolated SQLite `:memory:` with `RefreshDatabase`; development fixtures are seeded only in that isolated database. The application database is not used. Run:

```bash
php artisan test
```

or:

```bash
composer test
```
