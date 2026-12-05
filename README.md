# Education Insight 24/7 — এডুকেশন ইনসাইট ২৪/৭

A bilingual (Bangla-first, English second) education news portal for Bangladesh. It includes a responsive public site and a Filament admin panel. Everything visible on the site is managed from the admin panel.

| | |
|---|---|
| Backend | Laravel 11, PHP 8.2+, MySQL 8 / MariaDB 10.4+ |
| Public site | Blade + Tailwind CSS 3 + Alpine.js (Vite), server-rendered |
| Admin | Filament v3 at `/{ADMIN_PATH}` (default `/ei-panel`) |
| Editor | TinyMCE 7 (self-hosted, no API key) |
| Packages | spatie/permission, medialibrary (WebP conversions), activitylog, sitemap, backup; mews/purifier; socialite; google2fa |

---

## 1. Requirements

- PHP **8.2+** with `intl`, `gd`, `zip`, `fileinfo`, `mbstring`, `pdo_mysql`, `exif`, `bcmath`
- Composer 2, Node.js 18+ and npm
- MySQL 8 or MariaDB 10.4+ (database collation `utf8mb4_unicode_ci`)
- `mysqldump` on the server, used by backups
- Optional: Redis for cache and queue

## 2. Local installation (XAMPP / any PHP)

```bash
composer install
cp .env.example .env
php artisan key:generate
# create the DB:  CREATE DATABASE education_insight CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
# set DB_* in .env
php artisan migrate --seed          # schema + demo data (100+ posts, all modules)
php artisan storage:link
npm install && npm run build
php artisan serve                   # http://localhost:8000
```

Admin panel: **http://localhost:8000/ei-panel**

### Running in a sub-folder on XAMPP (no `/public` in the URL)

The project is set up to run at **http://localhost/Client_project/Education_Insight/**:

- The root `.htaccess` forwards every request into `public/`. Source files, `.env`, `vendor` and `storage` are never served directly.
- `public/index.php` detects the real base path, so routes and links don't contain `/public`.
- `.env`: `APP_URL` and `ASSET_URL` must both be `http://localhost/Client_project/Education_Insight`. Run `npm run build` after changing `ASSET_URL`, because font URLs are compiled into the CSS.
- Livewire's script and update URLs get the sub-folder prefix automatically (`App\Http\Middleware\SubfolderLivewireFix`).
- At a domain root (production), set `APP_URL` and `ASSET_URL` to the domain and rebuild. Nothing else changes.

### Performance checklist

- **OPcache must be on.** XAMPP ships with it off: enable `zend_extension=opcache` and `opcache.enable=1` in `php.ini`, then restart Apache. This alone makes pages 3–5× faster.
- **Apache:** enable `mod_deflate`, `mod_expires` and `mod_headers`. `public/.htaccess` already holds the gzip and 1-year asset-cache rules.
- **Build caches:**
  ```bash
  php artisan config:cache && php artisan event:cache && php artisan view:cache && php artisan filament:optimize
  ```
  Re-run `php artisan config:cache` after **every** `.env` change. To clear everything, use `php artisan optimize:clear`.
- ⚠️ **Do not run `php artisan route:cache`, and don't use `php artisan optimize`, because it includes route caching.** The compiled route matcher breaks the category catch-all routes, and the homepage returns 500.
- **Full-page cache:** anonymous visitors get cached HTML for 2 minutes. The response header shows `X-Page-Cache: HIT/MISS`. Publishing or editing anything clears it immediately. Logged-in users, previews, search and pages showing flash messages are never cached.
- **Admin:** SPA navigation (no full reload between pages, except editor screens) and 10 rows per table page by default.

### Demo photos

`php artisan portal:fetch-demo-photos` downloads Creative-Commons photos from Wikimedia Commons, grouped by topic. `db:seed` runs it automatically. Each photo's author and licence are saved to `storage/app/demo-assets/photos/credits.json` and shown as the article's photo credit. If there's no internet, the seeders fall back to generated illustrations. Replace demo photos with your own before launch.

### Demo accounts (password: `password`)

| Role | Email |
|---|---|
| Super Admin | superadmin@educationinsight.test |
| Admin | admin@educationinsight.test |
| Editor | editor@educationinsight.test |
| Sub-editor | subeditor@educationinsight.test |
| Reporter | reporter@educationinsight.test |
| Contributor | contributor@educationinsight.test |
| SEO Manager | seo@educationinsight.test |
| Ad Manager | ads@educationinsight.test |
| Reader (public site) | reader@educationinsight.test |

> **Before going live:** change or delete every demo account. Start from a clean database with `php artisan migrate --force` and **without** `--seed`, then create your Super Admin. See §8.

## 3. `.env` keys

| Key | Purpose |
|---|---|
| `APP_URL` | Full site URL, used in sitemaps, OG tags and canonical links |
| `APP_TIMEZONE=Asia/Dhaka`, `APP_LOCALE=bn` | Set already |
| `ADMIN_PATH` | Admin URL segment. Keep it non-obvious (default `ei-panel`) |
| `DB_*` | Database connection |
| `CACHE_STORE` | `file` (shared hosting) or `redis` (VPS) |
| `QUEUE_CONNECTION` | `database` (default) or `redis` |
| `MAIL_*` | SMTP for newsletter digests and password resets |
| `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY` | Cloudflare Turnstile captcha on comments and contact. Skipped while empty |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` | Google login for readers |
| `ONESIGNAL_APP_ID`, `ONESIGNAL_REST_API_KEY` | Web push notifications |
| `DB_DUMP_BINARY_PATH` | Folder containing `mysqldump`, if it is not on `PATH` (XAMPP: `C:/xampp/mysql/bin`) |

Everything else (logo, colours, contact info, social links, GA/GTM, AdSense ID, Facebook App ID, comments mode, pagination style, maintenance mode) is set in **Admin → System → Settings**.

## 4. Queue worker and scheduler

**Cron entry** (required on every host):

```cron
* * * * * cd /path/to/site && php artisan schedule:run >> /dev/null 2>&1
```

Scheduled jobs:

| Command | When | What |
|---|---|---|
| `portal:publish-scheduled` | every minute | publishes scheduled posts |
| `portal:flush-views` | every 5 min | writes buffered article views and ad impressions to the DB |
| `portal:close-polls` | hourly | closes expired polls |
| `backup:clean` / `backup:run` | 01:00 / 01:30 | database + media backup |
| `activitylog:clean` | weekly | prunes old audit log entries |

**Queue worker** (newsletter digests):

```bash
php artisan queue:work --tries=3 --timeout=600
```

## 5. Deployment: cPanel shared hosting

1. Upload the project **outside** `public_html` (for example `~/education-insight`).
2. Point the domain's document root to `~/education-insight/public`. If you can't change it, copy the contents of `public/` into `public_html` and edit `index.php` paths to `../education-insight/...`.
3. Select PHP 8.2+ in *MultiPHP Manager* and enable the extensions listed in §1.
4. Create a MySQL database and user (collation `utf8mb4_unicode_ci`), then fill in `.env` with `APP_ENV=production` and `APP_DEBUG=false`.
5. In *Terminal* or over SSH:
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan key:generate
   php artisan migrate --force
   php artisan storage:link
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
   Build assets locally with `npm run build` and upload `public/build`.
6. *Cron Jobs*: add the scheduler cron from §4.
7. Without a long-running worker, add a second cron: `* * * * * cd ~/education-insight && php artisan queue:work --stop-when-empty --max-time=55`.
8. Keep `CACHE_STORE=file` and `QUEUE_CONNECTION=database`.

## 6. Deployment: VPS (Ubuntu, Nginx, PHP-FPM, Supervisor)

```bash
sudo apt install nginx mysql-server redis-server supervisor php8.3-fpm php8.3-{mysql,gd,intl,zip,mbstring,xml,curl,bcmath,redis}
git clone <repo> /var/www/education-insight && cd /var/www/education-insight
composer install --no-dev --optimize-autoloader && npm ci && npm run build
cp .env.example .env && php artisan key:generate   # set APP_ENV=production, APP_DEBUG=false, CACHE_STORE=redis, QUEUE_CONNECTION=redis
php artisan migrate --force && php artisan storage:link
php artisan config:cache route:cache view:cache
sudo chown -R www-data:www-data storage bootstrap/cache
```

**Nginx** (`/etc/nginx/sites-available/education-insight`):

```nginx
server {
    listen 80;
    server_name example.com www.example.com;
    root /var/www/education-insight/public;
    index index.php;
    client_max_body_size 64M;
    charset utf-8;

    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    }
    location ~* \.(?:css|js|woff2?|webp|jpg|jpeg|png|svg|ico)$ { expires 30d; access_log off; add_header Cache-Control "public"; }
    location ~ /\.(?!well-known) { deny all; }
    gzip on; gzip_types text/css application/javascript application/json image/svg+xml application/xml;
}
```

Then enable HTTPS with `certbot --nginx`. HSTS is sent automatically over HTTPS.

**Supervisor** (`/etc/supervisor/conf.d/ei-worker.conf`):

```ini
[program:ei-worker]
command=php /var/www/education-insight/artisan queue:work redis --sleep=3 --tries=3 --timeout=600
autostart=true
autorestart=true
user=www-data
numprocs=2
process_name=%(program_name)s_%(process_num)02d
redirect_stderr=true
stdout_logfile=/var/www/education-insight/storage/logs/worker.log
stopwaitsecs=660
```

`sudo supervisorctl reread && sudo supervisorctl update`, then add the cron from §4 to the `www-data` crontab.

**Deploy updates:** `git pull && composer install --no-dev -o && npm ci && npm run build && php artisan migrate --force && php artisan optimize && php artisan queue:restart`.

**CDN:** set `ASSET_URL` to serve `/build` from a CDN. For media, point the `public` disk's `url` at the CDN host.

## 7. Architecture overview

```
app/
  Filament/            admin panel: Resources (25 modules), Pages (Settings, SEO, Reports, Backups, 2FA), Widgets (dashboard)
  Http/Controllers/    public site (Home, Category, Article, Search, Archive, Education, Media, Poll, Comment, SEO, Feed…)
  Http/Middleware/     SetLocale, SecurityHeaders (CSP/HSTS/XFO), SiteMaintenance, EnsureTwoFactorVerified
  Models/              Eloquent models (bn/en columns; Spatie media collections)
  Observers/           PostObserver: slug, HTML sanitising, reading time, 301 on slug change, cache bust
  Policies/            permission-based policies ("{action}_{resource}")
  Services/            PostService (workflow, revisions, locking), HomepageService, SearchService,
                       ViewCounter (buffered), AdService, ContentCache (versioned), ShareCardService, PushService
  Support/             Bangla (digits, dates, বঙ্গাব্দ, Hijri, relative time, transliteration), Seo, Permissions
resources/views/
  layouts/public.blade.php   header, mega-menu, ticker, search overlay, footer, SEO/OG/JSON-LD
  public/sections/*          one partial per Homepage Section Builder type
```

**URLs:** article `/{category}/{id}/{slug}`, English `/en/...`, category `/{category}` and `/{category}/{sub}`, `/tag/{slug}`, `/reporter/{slug}`, `/archive/{yyyy-mm-dd}`, `/search?q=`, `/notices`, `/results`, `/jobs`, `/routines`, `/education-calendar`, `/videos`, `/photos`, `/epaper`, `/polls`, `/p/{page}`. SEO: `/sitemap.xml`, `/sitemap-news.xml`, `/feed`, `/feed/{category}`, `/robots.txt`.

**Caching:** homepage sections, menus, settings, most-read lists, related posts and sitemaps are cached. `ContentCache` uses a version number, so one bump on publish or update invalidates everything on any cache driver. Article views are buffered in the cache and flushed every 5 minutes.

**Search:** MySQL full-text for Latin queries, with a LIKE fallback for Bangla (InnoDB tokenises Bangla poorly). `SearchService::query()` is the single place to swap in Laravel Scout + Meilisearch later.

## 8. Going live checklist

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, correct `APP_URL`
- [ ] Fresh DB without demo seed; create a Super Admin (`php artisan tinker` → `User::create([...])->assignRole('Super Admin')` with `type=staff`)
- [ ] Seed roles only: `php artisan db:seed --class=RolesAndUsersSeeder`, then delete the demo accounts
- [ ] Change `ADMIN_PATH`, and enable 2FA for every admin (Admin → Users → My 2FA security)
- [ ] Upload logos and set contact info in Settings; edit robots.txt in SEO tools
- [ ] Configure SMTP, Turnstile, OneSignal and Google login as needed
- [ ] Cron + queue worker running; trigger a test backup in Admin → System → Backups
- [ ] Submit `/sitemap.xml` and `/sitemap-news.xml` in Google Search Console and apply to Google News Publisher Center

## 9. Tests

```bash
CREATE DATABASE education_insight_test ...;   # tests use MySQL (see phpunit.xml)
php artisan test
```

Coverage: publishing workflow (draft → review → approve → schedule/publish, reject, revisions, duplicate, locking, slug-change redirect, HTML sanitising, admin form), permissions per role, public article rendering (JSON-LD, OG, canonical, hreflang, preview, Bangla dates), an admin smoke test across every resource and page, and Bangla helper unit tests.

## 10. Known limitations / next steps

- **Laravel 11** was used as the spec requires. Its security-fix window has ended, and `composer audit` reports framework advisories. Plan an upgrade to Laravel 12 (Filament v3 supports it) before launch.
- Share-card images are drawn with GD, which has no complex-script shaping. Pre-base vowel signs are reordered so text reads correctly, but conjuncts appear in their hasanta form (প্‌র). For typographically perfect cards, render with Imagick + Pango or a headless-browser service.
- The admin panel UI is in English. The public site is fully bilingual. A Bangla admin translation can be added through Filament's language files.
- The service worker (`public/sw.js`) skips `/ei-panel`. Update that path if you change `ADMIN_PATH`.
- Demo videos all use a placeholder YouTube ID, and demo images are generated illustrations. Replace them with real content.

See **ADMIN_GUIDE.md** for the editorial user guide.
