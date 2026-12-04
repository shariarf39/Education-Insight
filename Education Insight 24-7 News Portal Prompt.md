# Build Prompt: "Education Insight 24/7" — Professional Bangladeshi Education News Portal

## 0. Role & Goal

You are a senior full-stack engineer and UI/UX designer who has built large Bangladeshi news portals (Prothom Alo, The Daily Star, bdnews24 class). Build **Education Insight 24/7** — a fully dynamic, production-ready, bilingual (Bangla-first, English second) **education news portal** for Bangladesh, with a modern responsive public site and a complete admin panel. Everything visible on the site must be controllable from the admin panel — no hard-coded content.

Work in the phases listed in Section 12. After each phase, stop, summarise what was built, list files changed, and tell me how to run/test it before continuing.

---

## 1. Tech Stack (use exactly this unless I say otherwise)

- **Backend:** Laravel 11 (PHP 8.2+), MySQL 8, Eloquent, Laravel Queues (database driver), Laravel Scheduler
- **Frontend (public site):** Blade + Tailwind CSS + Alpine.js, built with Vite. Server-rendered for SEO and speed.
- **Admin panel:** Blade + Tailwind + Alpine.js (or Filament v3 if you judge it faster — tell me which you choose and why)
- **Rich text editor:** TinyMCE or CKEditor 5 (image upload, embeds for YouTube/Facebook/X, tables, blockquote)
- **Auth & roles:** Laravel Breeze + spatie/laravel-permission
- **Media:** spatie/laravel-medialibrary, automatic WebP conversion + responsive thumbnails (intervention/image)
- **SEO:** spatie/laravel-sitemap, artesaos/seotools (or custom meta component)
- **Search:** MySQL full-text first; structure code so Laravel Scout + Meilisearch can be plugged in later
- **Cache:** Redis if available, otherwise file cache; full-page/fragment caching for homepage and article pages
- **Activity log:** spatie/laravel-activitylog
- Follow PSR-12, use Form Requests for validation, Policies for authorisation, Service classes for business logic, and Repository-free clean Eloquent.

---

## 2. Brand & Design System

- **Name:** Education Insight 24/7 (Bangla: এডুকেশন ইনসাইট ২৪/৭)
- **Tagline (editable in admin):** "শিক্ষার সব খবর, সবার আগে"
- **Personality:** trustworthy, clean, fast, academic but not boring.
- **Colour palette (all editable from Settings):**
  - Primary: deep blue `#0B3C7D`
  - Accent: bright red `#E11D2E` (breaking news, live badges only)
  - Secondary: teal `#0F9D8A` (education/result highlights)
  - Neutrals: `#0F172A`, `#334155`, `#64748B`, `#E2E8F0`, `#F8FAFC`
- **Fonts:** Bangla — "Hind Siliguri" (UI) and "Noto Serif Bengali" (article body); English — "Inter" (UI) and "Merriweather" (article body). Self-host the fonts.
- **Dark mode:** toggle in header, remembers choice, respects system preference.
- **Layout:** 12-column grid, max width 1280px, card-based sections, generous whitespace, clear typographic hierarchy, subtle hover states, skeleton loaders, no clutter.
- **Responsive:** mobile-first. Breakpoints: 360, 640, 768, 1024, 1280. Sticky compact header on scroll, off-canvas mobile menu, bottom-safe ad slots on mobile, touch-friendly 44px tap targets.
- **Accessibility:** WCAG 2.1 AA contrast, alt text required on images, keyboard navigation, focus rings, `lang="bn"`/`lang="en"` set correctly.
- **Numbers & dates:** show Bangla digits on the Bangla site (১২৩), and show three dates in the top bar: English date, Bangla calendar date (বঙ্গাব্দ), and Hijri date.

---

## 3. Public Website — Pages & Features

### 3.1 Global header
- Top bar: today's three dates, live clock, weather for Dhaka (optional API), social icons, language switch (বাংলা / English), e-paper link, login.
- Logo + leaderboard ad slot (728×90 desktop / 320×50 mobile).
- Main mega-menu built from the admin Menu Builder (multi-level, with category thumbnails in mega-menu).
- Search icon → full-screen search overlay with live suggestions.
- **Breaking news ticker** (red, scrolling, pause on hover, controlled from admin).

### 3.2 Homepage (fully dynamic via a Homepage Section Builder)
Admin can add, remove, reorder, and configure each section (choose category, number of posts, layout style). Default sections:
1. Lead/featured story block (1 big + 4 small)
2. Latest news (live-updating list) + Most read (tabs: today / week)
3. **Exam & Result Corner** — SSC, HSC, JSC/JDC, Dakhil, Alim, university results, with quick links to official result sites
4. **Admission** — university, medical, engineering, GST, college admission news and deadlines
5. **Scholarship & Abroad Study**
6. **Job Circular** — government, bank, NGO, BCS, teacher recruitment (NTRCA), with deadline badges
7. **Campus News** — public & private universities
8. **Notice Board** — official notices from Education Ministry, boards, UGC, DSHE (with PDF download)
9. **Class Routine / Exam Routine** downloads
10. Video news (YouTube embeds) carousel
11. Photo gallery
12. Opinion / Column / Interview
13. Online poll (vote + results bar)
14. Education calendar widget (upcoming exam/admission/result dates)
15. Newsletter subscribe band
16. Ad slots between sections (controlled from Ad Manager)

### 3.3 Category & sub-category pages
- Hero with category name + description, sub-category chips, lead story, then paginated grid/list (toggle), sidebar with most-read and ads. Infinite scroll OR numbered pagination (admin setting).

### 3.4 Article (single news) page
- Breadcrumb, category label, headline, sub-headline (shoulder), reporter name + photo + designation, location dateline, published & updated time (Bangla digits on Bangla site), reading time.
- Featured image/video with caption & photo credit.
- Font-size increase/decrease, print, copy link, listen-to-article (browser TTS), share (Facebook, WhatsApp, Messenger, X, LinkedIn, Telegram, copy link), bookmark.
- In-article ad slots (after paragraph N — configurable), related attachments (PDF download for notices/circulars/results).
- Tags, "Read more" related news (same category/tags), "Next/previous" navigation.
- Facebook comments OR native comments with moderation (admin setting).
- Live blog mode for live events (result publication day, exam day) — auto-refreshing timeline entries.
- Structured data: `NewsArticle` JSON-LD, Open Graph, Twitter cards, canonical URL.
- Auto-generated **social share card image** (headline + logo over featured image) for Facebook.

### 3.5 Other public pages
- Search results (filters: category, date range, reporter)
- Archive by date (calendar picker — "আর্কাইভ")
- Tag page, Reporter/author profile page
- Video gallery & Photo gallery pages
- E-paper page (daily PDF/image pages uploaded by admin, with page viewer)
- Polls archive
- Static pages from CMS: About Us, Editorial Policy, Privacy Policy, Terms, Contact (form with captcha), Advertise With Us (rate card), Corrections policy, Team/Editorial board
- Custom 404 and 500 pages in brand style

### 3.6 Footer
- Logo, short about, editor & publisher info, office address, phone, email (all from Settings), footer menu columns, social links, app download buttons (optional), copyright with current year.

### 3.7 Reader features
- Optional reader accounts (email + Google login): bookmarks, followed categories, comment history.
- Web push notifications (OneSignal or Firebase) for breaking news & results.
- PWA: installable, offline page, fast repeat loads.

---

## 4. Admin Panel — Modules

Clean dashboard UI with sidebar, Bangla/English admin language toggle, dark mode.

1. **Dashboard:** today's posts, pending approvals, top articles (views), traffic chart (last 7/30 days), reporter-wise output, quick "write news" button.
2. **News/Post Management:**
   - Fields: Bangla title, English title (optional), shoulder/sub-headline, slug (auto from title, editable, supports English transliteration for Bangla titles), body, excerpt, category (multiple, one primary), tags, featured image/video, image caption & credit, reporter (multiple), location, attachments (PDF), SEO title/description/keywords, OG image override.
   - Flags: Breaking, Featured, Lead, Trending, Live blog, Hide from homepage, Allow comments, Sponsored.
   - Status workflow: **Draft → Pending Review → Approved → Scheduled/Published → Archived**, with editor notes.
   - Scheduled publishing, revision history with compare & restore, autosave every 30s, preview before publish, duplicate post, bulk actions, soft-delete + trash.
   - Post locking (show "X is editing" to avoid two editors overwriting).
3. **Categories & Sub-categories:** unlimited nesting, Bangla + English name, slug, icon/colour, description, SEO fields, order, show in menu/homepage toggles.
4. **Tags** management with merge.
5. **Media Library:** upload, folders, search, alt text, crop, auto WebP + sizes, usage tracking.
6. **Homepage Section Builder:** drag-and-drop order, per-section settings.
7. **Menu Builder:** drag-and-drop, multi-level, header/footer/mobile menus.
8. **Breaking News Ticker** manager (text + optional link + expiry time).
9. **Ad Manager:** ad positions (header, sidebar, in-article, between sections, popup, sticky mobile), image ads or Google AdSense code, start/end dates, device targeting (desktop/mobile), click & impression counts.
10. **Polls:** create, schedule, close, view results.
11. **Video & Photo Galleries.**
12. **E-paper:** upload pages per date.
13. **Notices / Results / Job Circulars:** dedicated structured types with fields like deadline, organisation, official link, PDF — shown with countdown/deadline badges on the site.
14. **Education Calendar:** events with dates.
15. **Comments moderation:** approve, spam, delete, block IP/word filter.
16. **Users & Roles:** Super Admin, Admin, Editor, Sub-editor, Reporter, Contributor, SEO Manager, Ad Manager — permission matrix editable. Reporter profiles with photo, designation, bio, social links.
17. **Pages (CMS)** for static pages.
18. **Newsletter:** subscribers list, export CSV, send digest (queued).
19. **Push notification** composer.
20. **Settings:** site name, logo (light/dark), favicon, colours, fonts, contact info, editor/publisher names, social links, default SEO, Google Analytics/GTM ID, AdSense publisher ID, Facebook App ID, comments mode, pagination style, timezone (Asia/Dhaka), maintenance mode.
21. **SEO tools:** XML sitemap (auto-updating, separate news sitemap for Google News), robots.txt editor, redirects (301) manager, schema settings.
22. **Reports & Analytics:** views per post/category/reporter, date filters, export.
23. **Activity Log & Login History.**
24. **Backup:** database + media backup (spatie/laravel-backup), download from admin.
25. **Cache control:** "clear cache" button and auto cache-busting on publish.

---

## 5. Database (design the full schema with migrations)

At minimum: `users`, `roles/permissions` (spatie), `reporters` (or profile fields on users), `categories` (self-referencing `parent_id`), `posts`, `post_translations` (or bn/en columns), `category_post`, `tags`, `post_tag`, `post_reporter`, `post_revisions`, `media`, `attachments`, `breaking_news`, `menus`, `menu_items`, `homepage_sections`, `ads`, `ad_positions`, `ad_stats`, `polls`, `poll_options`, `poll_votes`, `galleries`, `gallery_items`, `videos`, `epapers`, `epaper_pages`, `notices`, `job_circulars`, `results`, `calendar_events`, `comments`, `pages`, `subscribers`, `settings` (key-value, cached), `redirects`, `post_views` (daily aggregated), `bookmarks`, `activity_log`.

Add proper indexes (slug, status + published_at, category_id, full-text on title/body), foreign keys, and soft deletes where needed. Give me an ER summary before writing migrations.

---

## 6. URL Structure

- Article: `/{category-slug}/{post-id}/{slug}` (ID ensures uniqueness and fast lookup; Bangla slugs allowed)
- English version: `/en/{category-slug}/{post-id}/{slug}`
- Category: `/{category-slug}`, sub-category: `/{category}/{sub-category}`
- Tag: `/tag/{slug}`, Reporter: `/reporter/{slug}`, Archive: `/archive/{yyyy-mm-dd}`
- Search: `/search?q=`
- Old slug changes auto-create 301 redirects.

---

## 7. Performance Targets

- Lighthouse ≥ 90 on mobile for Performance, SEO, Accessibility, Best Practices.
- Lazy-load images and embeds, responsive `srcset`, WebP, preload fonts, critical CSS, defer non-critical JS.
- Eager-load relationships (no N+1 queries) — check with Laravel Debugbar in dev.
- Cache homepage sections, menus, settings, and most-read lists; invalidate on publish/update.
- View counter must not hit the DB on every request — buffer in cache and flush via a scheduled job.
- CDN-ready asset URLs.

---

## 8. Security

- CSRF, XSS sanitisation of editor HTML (HTMLPurifier), validated uploads (type + size + re-encode images), rate-limiting on login/comments/contact/poll votes, reCAPTCHA or Cloudflare Turnstile on public forms, 2FA for admin users, strong password policy, secure headers (CSP, HSTS, X-Frame-Options), admin URL configurable (not `/admin` by default), `.env` never exposed, audit log of all admin actions.

---

## 9. SEO & Google News Readiness

- Server-side rendered HTML, semantic tags (`<article>`, `<time>`, `<nav>`), one `<h1>` per page.
- `NewsArticle`, `BreadcrumbList`, `Organization`, `WebSite` (with SearchAction) JSON-LD.
- News sitemap (last 48 hours), general sitemap index, RSS feeds per category.
- `hreflang` between Bangla and English versions.
- Meta and OG tags for every page, auto-generated if editor leaves blank.

---

## 10. Bangla-Specific Requirements

- Full Unicode Bangla support everywhere (DB `utf8mb4_unicode_ci`).
- Helper to convert English digits ↔ Bangla digits, and to format dates like "শুক্রবার, ৪ ডিসেম্বর ২০২৬".
- Bangla calendar (বঙ্গাব্দ) and Hijri date helpers.
- Bangla-aware search (search works for Bangla words), and Bangla relative time ("৫ মিনিট আগে").
- Bangla → English transliterated slug option.

---

## 11. Deliverables

1. Complete Laravel project, clean folder structure, all migrations, seeders, and factories.
2. Seeders with realistic demo data: 15+ categories (জাতীয় শিক্ষা, পরীক্ষা ও ফলাফল, ভর্তি, বৃত্তি, চাকরির খবর, ক্যাম্পাস, বিদেশে পড়াশোনা, মতামত, সাক্ষাৎকার, প্রযুক্তি শিক্ষা, মাদ্রাসা শিক্ষা, কারিগরি শিক্ষা, নোটিশ, ভিডিও, ফটো), 100 demo posts, demo users for each role.
3. `README.md`: requirements, install steps, `.env` keys, queue/scheduler setup, cron entry, deployment guide for cPanel shared hosting AND a VPS (Nginx + PHP-FPM + Supervisor).
4. Feature tests for publishing workflow, permissions, and public article rendering.
5. A short admin user guide (how to publish news, manage ads, edit homepage).

---

## 12. Build Phases (do them in this order, stop after each)

1. **Phase 1 — Foundation:** project setup, Tailwind/Vite, auth, roles & permissions, settings module, base admin layout, base public layout (header/footer/dark mode/language switch), Bangla helpers.
2. **Phase 2 — Content core:** categories, tags, media library, posts with full workflow, revisions, scheduling, reporters.
3. **Phase 3 — Public site:** homepage section builder + homepage, category page, article page, search, archive, tag & reporter pages, breaking ticker, menu builder.
4. **Phase 4 — Education modules:** notices, results, job circulars, education calendar, routine downloads.
5. **Phase 5 — Engagement:** comments, polls, galleries, videos, e-paper, newsletter, push notifications, bookmarks, live blog.
6. **Phase 6 — Monetisation & SEO:** ad manager, SEO tools, sitemaps, RSS, redirects, structured data, share cards.
7. **Phase 7 — Analytics, performance, security hardening:** view tracking, reports, caching, backups, activity log, PWA, Lighthouse fixes.
8. **Phase 8 — Testing, seed data, documentation, deployment guide.**

Before starting Phase 1, ask me any questions you have about missing details (e.g., hosting type, whether English version is needed at launch, AdSense or direct ads, comment system choice). If I don't answer, choose the sensible default and state it clearly.
