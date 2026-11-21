# সাম্যবাদী (Samyabadi) — Phase 1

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
php artisan test      # 46 tests, 246 assertions
```
Covers: login, lockout, 2FA, code replay, recovery codes, trusted devices, stolen-cookie, idle logout, roles (reporter can't publish via URL), workflow (submit/return/publish/schedule), Dhaka-time scheduling, cron secret, HTML sanitising (XSS), image re-encoding, revisions, public pages, 404s, security headers, immutable security log, Bangla calendar.

## Rebuild CSS after changing Blade classes
`npx tailwindcss@3.4.17 -c tailwind.samyabadi.js -i resources/css/samyabadi.css -o public/assets/app.css --minify`

## Scheduled publishing
`php artisan schedule:work` locally. On free Render: an external cron service calls `https://<site>/cron/<CRON_TOKEN>` every 5 minutes.
