# Phase 4 Execution Report — SEO, Frontend Optimization & Dynamic Ad Infrastructure

> Execution date: 2026-08-24 · Executor: Reasonix · Scope: full Phase-4 implementation per `reports/audits/09_phase4_pre_refactor_audit.md`
> Report path: `./reports/audits/10_phase4_execution_report.md`
> Predecessor: `09_phase4_pre_refactor_audit.md` (baseline); prior phases: `07`/`08` (Phase 3), `05`/`06` (Phase 2), `03`/`04` (Phase 1)
> Live environment: MariaDB 12.3.2, database `db_layout`, PHP 8.3.6 CLI (pdo_mysql)

---

## 1. Executive Summary

All Phase-4 tasks were implemented and verified against the live database:

- **Dynamic Ad Infrastructure** — migration `006` created the `ads` table and seeded **19 standardized slot keys** (all inactive); `admin/manage_ads.php` (POST + CSRF, whitelist, PRG) manages ad codes/toggles; `render_ad_slot()` renders active slots with zero markup for inactive/missing ones; all **19 hardcoded `placehold.co` banners** across 7 front-end templates were replaced with dynamic slots.
- **SEO / Schema / OpenGraph** — canonical, OpenGraph and Twitter Card tags added in `header.php`; `watch.php` JSON-LD rebuilt with `json_encode()` + ISO-8601 durations (fixes invalid `PT1M25M41S` / `PT0MS`); `noindex` on 404 and zero-result search; single-pass escaping restored (double-escape bugs removed).
- **Branding & Query Dinamization** — `APP_NAME` env constant unified `BokepAja`/`KingBokep` drift; homepage now runs a global latest-published feed with no hardcoded `c.name IN (...)` filter.
- **Sitemap & Frontend** — `/gambar-bokep` + 26 published `/album/{slug}` URLs added with XML escaping; gallery/album image URLs unified via `get_thumbnail_url()`; lightbox CSS moved to the stylesheet; `loading="lazy"` completed.

**Verification:** all 16 touched PHP files pass `php -l`; 21-check SEO render test and 20-check page render test pass; 2-process ad integration test confirms active-slot rendering and inactive-slot zero output; `git diff --check` clean.

---

## 2. Database Migration `006` & Blueprint Sync

### 2.1 Migration file — `database/migrations/006_phase4_dynamic_ads.sql`

- `CREATE TABLE ads` with `id` PK AUTO_INCREMENT, `slot_key VARCHAR(64)` UNIQUE `uq_ads_slot_key`, `title VARCHAR(128)`, `ad_code TEXT` (raw HTML/JS), `is_active TINYINT(1) DEFAULT 0`, `created_at`/`updated_at` (`ON UPDATE CURRENT_TIMESTAMP`), InnoDB `utf8mb4_general_ci`.
- Single `INSERT` seeding all 19 keys with `is_active = 0`, `ad_code = NULL`:
  - Home: `home_top_leaderboard`, `home_infeed_mobile`, `home_infeed_desktop`, `home_bottom_rectangle`
  - Kategori: `category_top_leaderboard`, `category_infeed_mobile`, `category_infeed_desktop`, `category_bottom_rectangle`
  - Nonton: `watch_top_mobile_1`, `watch_top_mobile_2`, `watch_infeed_300x100`, `watch_bottom_rectangle`, `watch_sidebar`
  - Galeri: `gallery_top_leaderboard`, `gallery_infeed_mobile`, `gallery_infeed_desktop`, `gallery_bottom_rectangle`
  - Album: `album_infeed_300x100`, `album_bottom_rectangle`

### 2.2 Applied to live DB

```
$ php database/migrations/run_migration.php --dry-run --only=006
[RUN ] 006_phase4_dynamic_ads.sql — 2 statement(s)
[DRY-RUN] 1 file(s) would be executed. Nothing was changed.

$ php database/migrations/run_migration.php --only=006
[RUN ] 006_phase4_dynamic_ads.sql — 2 statement(s)
[OK  ] 006_phase4_dynamic_ads.sql
[DONE] 1 migration file(s) applied successfully.
```

Post-apply verification (script): `rows=19 active=0 null_code=19`, all 19 slot keys present; `migration_log` records `006_phase4_dynamic_ads.sql`.

### 2.3 `db_layout.sql` blueprint sync

Added, in phpMyAdmin-dump style: table structure + 19-row data dump (after `admins`, alphabetical order), Indexes entry (`PRIMARY KEY` + `UNIQUE uq_ads_slot_key`), and AUTO_INCREMENT entry (`AUTO_INCREMENT=20`). Verified all three sections present.

---

## 3. Configuration & Shared Helpers

### 3.1 `APP_NAME` branding constant

- `.env.example`: added `APP_NAME=BokepAja` (with comment).
- `includes/config.php`: `define('APP_NAME', env('APP_NAME', 'BokepAja'));`

### 3.2 `includes/functions.php` — two new helpers

**`format_iso8601_duration(string $duration): string`** — parses `M:SS` / `H:MM:SS` into strict ISO-8601:
| Input | Output |
|---|---|
| `1:25:41` | `PT1H25M41S` |
| `05:07` | `PT5M7S` |
| `40:35` | `PT40M35S` |
| `1:00:00` | `PT1H0M0S` |
| `''` / `0:00` / `abc` / `99:99` | `PT0S` |

**`render_ad_slot(string $slot_key, string $css_class = ''): void`** —
- Loads all ad rows once per request into a `static` array (single `SELECT slot_key, ad_code, is_active FROM ads`).
- Returns immediately (echoes **nothing**, not even a wrapper `<div>`) when the slot is missing, `is_active !== 1`, or `ad_code` is empty/whitespace.
- Otherwise echoes `<div class="{css_class}">{ad_code}</div>` when a class is given, or the raw `ad_code` when not.

Unit/behavior verification: 9/9 duration cases pass; wrapped/raw/zero-output render cases pass.

---

## 4. Admin Dynamic Ad Manager

### 4.1 `admin/manage_ads.php` (new)

- `require __DIR__ . '/_bootstrap.php';` (Phase-3 auth guard + session hardening).
- `$KNOWN_SLOT_KEYS` whitelist of the 19 keys (must stay in sync with migration 006).
- POST handler: `csrf_verify($_POST['csrf_token'] ?? null)`; rejects unknown `slot_key`; prepared `UPDATE ads SET title = ?, ad_code = ?, is_active = ? WHERE slot_key = ?`; PRG redirect to `manage_ads.php?status=saved|error`.
- UI: management table (slot key, editable title, raw `ad_code` textarea with network-script hint, Aktif checkbox, `updated_at`, Simpan button), flash banners, back-to-dashboard link.
- Trust model: `ad_code` is admin-only, echoed verbatim (same as `videos.embed_code`).

### 4.2 `admin/dashboard.php`

Added `Kelola Iklan` nav link → `manage_ads.php` (next to video/category/gallery links).

**Functional verification:** simulated authenticated POST (valid CSRF, `session.save_path=/tmp` in sandbox) updated `watch_sidebar` to `Test Title` / `<script>window.test=1;</script>` / `is_active=1` → `POST UPDATE OK`; row reset → `RESET OK`.

---

## 5. SEO, OpenGraph, Canonical & Schema Modernization

### 5.1 `pages/partials/header.php`

- **Canonical:** `<link rel="canonical">` defaulting to `BASE_URL . $_SERVER['REQUEST_URI']`, overridable via `$canonical_url`.
- **OpenGraph:** `og:type` (`$og_type ?? 'website'`), `og:url`, `og:title`, `og:description`, `og:image` (emitted only when `$og_image` non-empty), `og:site_name` (APP_NAME), `og:locale="id_ID"`.
- **Twitter Card:** `summary_large_image` + title/description/image.
- **Robots:** `$meta_robots` emitted only when set (used for noindex).
- **Single-pass escaping:** pages now supply **raw** `$page_title` / `$meta_description`; `header.php` escapes exactly once for HTML and for attribute contexts.
- **Branding:** logo and `$site_name` from `APP_NAME`.

### 5.2 Page title hygiene

Removed pre-`htmlspecialchars()` on `$page_title` in `pages/category.php`, `pages/tag.php`, `pages/album.php`, `pages/search.php` (were double-escaped by `header.php`).

### 5.3 `pages/watch.php`

- JSON-LD built as an array + `json_encode(JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)` (no more `addslashes(htmlspecialchars())` string concatenation).
- `duration` via `format_iso8601_duration()`; `uploadDate` as `Y-m-d`; `thumbnailUrl` omitted when the DB value is empty (no placeholder in schema); `embedUrl` extracted from the embed iframe `src` when present, else the watch URL.
- `$og_type = 'video.other'`; `$og_image` from thumbnail when present; fallback meta uses `APP_NAME`.

### 5.4 `noindex`

- `pages/404.php`: `$meta_robots = 'noindex, nofollow';`
- `pages/search.php`: header require moved after the query; `$meta_robots = 'noindex, nofollow'` when `$total_videos === 0`.

**Render verification (21 checks, ALL PASS):** canonical/OG/Twitter on home; `"duration":"PT1H25M41S"` on the `1:25:41` video; no `PT1M25M41S`/`PT0MS` anywhere; VideoObject schema; noindex on 404 + zero-result search; single-escaped category title (`Kategori: Bokep Indo - BokepAja`); no `KingBokep`, no placeholder ads, no "100% Gratis Tanpa Iklan" copy.

---

## 6. Brand Unification & Homepage Dinamization

### 6.1 `pages/home.php`

- **Query dinamization:** removed the hardcoded `WHERE c.name IN ('Bokep Indo','Bokep Jilbab')` JOIN filter; now:
  - count: `SELECT COUNT(id) FROM videos WHERE publish_at <= NOW()`
  - page: `SELECT v.slug, v.title, v.thumbnail_url, v.duration FROM videos v WHERE v.publish_at <= NOW() ORDER BY v.publish_at DESC LIMIT :limit OFFSET :offset`
- **Branding:** hero block (`KingBokep` → `APP_NAME`).
- **Ads:** slots 1–4 via `render_ad_slot()` with the original in-feed positioning (`% 8 == 0 && != 24`, `== 12`).

### 6.2 `pages/partials/footer.php`

- Copyright, heading and description now use `htmlspecialchars(APP_NAME)`.
- Removed the contradictory "100% Gratis Tanpa Iklan" bullet (site now serves dynamic ads).

---

## 7. Frontend Polish, Sitemap Expansion & Ad Slot Replacement

### 7.1 `sitemap.php`

- Added `/gambar-bokep` (daily, 0.8) and every published `/album/{slug}` (weekly, 0.7, `<lastmod>` from `publish_at`).
- All URL/lastmod values escaped via `sitemap_escape()` (`htmlspecialchars(..., ENT_XML1 | ENT_QUOTES, 'UTF-8')`).
- Verified output: home + 36 videos + 4 categories + 1 gallery + 26 albums.

### 7.2 `pages/gallery.php`

- Cover URLs via `get_thumbnail_url()` (was `BASE_URL . '/' . path`).
- Ad slots 14–17 replaced (top leaderboard, in-feed mobile/desktop, bottom rectangle); `loading="lazy"` kept.

### 7.3 `pages/album.php`

- Photo URLs via `get_thumbnail_url()`; added `alt="Album - Foto N"` and `loading="lazy"` to photos.
- Ad slots 18–19 replaced (in-feed after 5th photo, bottom rectangle).
- Inline `<style>` lightbox CSS moved to `assets/css/style.css` (appended at end); lightbox HTML + JS untouched.
- `$og_image` set from cover (audit recommendation).

### 7.4 `pages/category.php` & `pages/watch.php`

- Category: slots 5–8 replaced; `loading="lazy"` on thumbnails.
- Watch: slots 9–13 replaced; related-video thumbnails `loading="lazy"`; the desktop sidebar renders **only** when the slot is active (`ob_start()` guard around `render_ad_slot('watch_sidebar', ...)` so an inactive slot leaves no empty `<aside>`).
- `pages/tag.php`: added `loading="lazy"` (audit manifest item).

### 7.5 Remaining `placehold.co` occurrences

Only the legitimate **No-Image thumbnail fallback** in `includes/functions.php:15` (`get_thumbnail_url('')`). All 19 ad placeholders are gone (verified by grep).

**Page render verification (20 checks, ALL PASS):** gallery/album/tag/category/watch/home — no placeholder ads, no empty `ad-slot-*` containers, `uploads/gallery/` URLs via helper, lazy loading, alt text, lightbox intact, no inline `<style>` on album.

**Ad lifecycle integration (2 processes):** with `home_top_leaderboard` active → `<div class="ad-slot-top-leaderboard"><ins class="adsbygoogle" data-ad-slot="x"></ins></div>` rendered on `/`; after deactivation (fresh request) → zero ad markup; `ads` table back to 19 rows, all inactive.

---

## 8. Lint & Diff Verification

- `php -l` clean on all 16 touched PHP files: `includes/config.php`, `includes/functions.php`, `admin/manage_ads.php`, `admin/dashboard.php`, `pages/partials/header.php`, `pages/partials/footer.php`, `pages/watch.php`, `pages/home.php`, `pages/category.php`, `pages/tag.php`, `pages/search.php`, `pages/gallery.php`, `pages/album.php`, `pages/404.php`, `sitemap.php`, `index.php`.
- `git diff --check` clean (one trailing-whitespace on the dashboard nav link fixed during work).
- No application files deleted; no debug/scratch files left in the web root (all test scripts ran from `/tmp` and were removed).

---

## 9. Files Changed

| File | Change |
|---|---|
| `database/migrations/006_phase4_dynamic_ads.sql` | **new** — ads table + 19 slot seeds |
| `db_layout.sql` | ads structure, seed data, indexes, AUTO_INCREMENT |
| `.env.example` | `APP_NAME=BokepAja` |
| `includes/config.php` | `APP_NAME` constant |
| `includes/functions.php` | `format_iso8601_duration()`, `render_ad_slot()` |
| `admin/manage_ads.php` | **new** — Dynamic Ad Manager |
| `admin/dashboard.php` | `Kelola Iklan` nav link |
| `pages/partials/header.php` | canonical + OG + Twitter + APP_NAME + single-pass escaping |
| `pages/partials/footer.php` | APP_NAME + copy fix |
| `pages/watch.php` | JSON-LD, OG, ad slots 9–13, lazy |
| `pages/home.php` | global query, APP_NAME hero, ad slots 1–4 |
| `pages/category.php` | title hygiene, ad slots 5–8, lazy |
| `pages/tag.php` | title hygiene, lazy |
| `pages/search.php` | title hygiene, noindex, header-after-query |
| `pages/gallery.php` | get_thumbnail_url, ad slots 14–17 |
| `pages/album.php` | get_thumbnail_url, alt/lazy, ad slots 18–19, CSS relocation |
| `pages/404.php` | `noindex, nofollow` |
| `sitemap.php` | gallery + albums + XML escaping |
| `assets/css/style.css` | lightbox CSS |
| `AGENTS.md` | Phase 4 milestone + conventions |
| `reports/audits/09_phase4_pre_refactor_audit.md` | Phase 4 baseline (previous task) |

---

## 10. Residual Notes / Deferred

- **Header nav ordering** still uses the pre-existing `CASE name` sort (F9 in the audit). Not part of the execution steps; a future `categories.sort_order` column (migration) would replace it if desired.
- **`settings` table** (global toggles like a master `ads_enabled` switch or `telegram_url`) was designed in the audit but **not** implemented — the `ads` table alone satisfies the execution scope. The footer Telegram placeholder URL (`https://t.me/nama_channel_anda`) was left unchanged (not in the execution steps).
- **`embedUrl`** falls back to the watch-page URL when `embed_code` has no `src` attribute; acceptable per audit.
- **`og:image` defaults** (logo / first thumbnail) for non-watch/album pages were not implemented; `header.php` omits `og:image` when unset (per design).
- Tag/search pages intentionally carry no ad slots (as before); new slots would require migration rows + `$KNOWN_SLOT_KEYS` entries.
- Verification was CLI-based (no browser); visual regression at 375px/1280px per the audit checklist remains for a browser-based pass.

---

*End of Phase 4 execution report. Next artifact: none defined — Phase 4 is the current milestone.*
