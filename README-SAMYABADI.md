# সাম্যবাদী (Samyabadi) — Phases 1–2

Laravel 12 · PHP 8.2+ (works with XAMPP 8.2.12) · MySQL (SQLite for tests) · Blade + Tailwind (no build step needed: CSS is prebuilt in `public/assets/app.css`).

## Run locally
```bash
composer install
cp .env.example .env && php artisan key:generate
# set DB_* for MySQL (or keep sqlite), ADMIN_EMAIL, ADMIN_PASSWORD
php artisan migrate --seed            # sections, subsections, 8 divisions, 64 districts, Noakhali upazilas, first admin
php artisan db:seed --class=DemoSeeder   # optional sample stories (refuses to run in production)
php artisan storage:link
php artisan serve
```
Admin: `/admin/login` → password → set up 2FA on first login (scan QR, save recovery codes).

## Tests
```bash
php artisan test      # 60 tests, 326 assertions
```
Covers: login, lockout, 2FA, code replay, recovery codes, trusted devices, stolen-cookie, idle logout, roles (reporter can't publish via URL), workflow (submit/return/publish/schedule), Dhaka-time scheduling, cron secret, HTML sanitising (XSS), image re-encoding, revisions, public pages, 404s, security headers, immutable security log, Bangla calendar.

## Rebuild CSS after changing Blade classes
`npx tailwindcss@3.4.17 -c tailwind.samyabadi.js -i resources/css/samyabadi.css -o public/assets/app.css --minify`

## Scheduled publishing
`php artisan schedule:work` locally. On free Render: an external cron service calls `https://<site>/cron/<CRON_TOKEN>` every 5 minutes.

## Phase 2
- **E-paper**: Admin › ই-পেপার (editors). PDF checked by content (`%PDF-`), max 40 MB. Public: `/epaper`, `/epaper/YYYY-MM-DD`.
- **Ads**: Admin › বিজ্ঞাপন. Image+link or AdSense (client/slot validated). Google hosts are added to the CSP only while an AdSense slot is on, and never on admin pages.
- **Settings**: imprint (shown in footer), Facebook page ID + token (encrypted at rest, never shown again).
- **Photocards**: drawn by the editor's browser (correct Bangla shaping), uploaded as 1080×1350 PNG, re-encoded to JPG. Made automatically on Publish; "Create photocard" regenerates.
- **Facebook auto-post**: after publish (deferred, never slows the editor). Failures go to the security log.
- **API** (`/api/v1`, Sanctum): tokens are scoped, expiring, hashed, shown once. `POST /posts` creates drafts only.
- **Webhooks**: `post.published`, `breaking.created`, `epaper.uploaded`; HMAC-SHA256 signed; https + public IPs only (SSRF guard).
- **SEO**: `/robots.txt`, `/sitemap.xml`, `/news-sitemap.xml` (48 h), NewsArticle JSON-LD on articles.
- Local tip: set `APP_URL` to the exact address you open (e.g. http://127.0.0.1:8000), or images are blocked by the CSP.
