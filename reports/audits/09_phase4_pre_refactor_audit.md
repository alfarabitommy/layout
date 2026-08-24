# Phase 4 Pre-Refactor Audit — SEO, Frontend Optimization & Dynamic Ad Infrastructure

> Audit date: 2026-08-24 · Auditor: Reasonix · Scope: **read-only** — no application files were modified or deleted during this audit
> Report path: `./reports/audits/09_phase4_pre_refactor_audit.md`
> Predecessors: `07_phase3_pre_refactor_audit.md`, `08_phase3_execution_report.md` (Phase 3 target state), `05`/`06` (Phase 2 target state), `03`/`04` (Phase 1 target state)
> Verification note: repository-wide `grep` scans were used for defect confirmation (no `php -l` run — read-only audit; syntax baseline remains "all files pass" per Phase 1–3 reports).

---

## 1. Phase 4 Scope & Executive Summary

Phase 4 covers **front-facing SEO/schema hardening, frontend optimization, and the design of a dynamic, admin-managed ad infrastructure**. It does **not** modify any application files — this document is the pre-refactor baseline: exact current code, confirmed defects, and draft target designs.

### 1.1 Files inspected

| Category | Files |
|---|---|
| Content pages | `pages/watch.php`, `pages/home.php`, `pages/category.php`, `pages/tag.php`, `pages/search.php`, `pages/gallery.php`, `pages/album.php`, `pages/404.php` |
| Layout partials | `pages/partials/header.php`, `pages/partials/footer.php` |
| SEO/endpoints | `sitemap.php`, `index.php` (routing) |
| Shared helpers | `includes/config.php`, `includes/functions.php`, `includes/pagination.php`, `includes/security.php`, `admin/_bootstrap.php` |
| Admin | `admin/dashboard.php`, `admin/manage_gallery.php` (cover-URL reference), `admin/manage_video.php` (duration input) |
| Data | `db_layout.sql` (schema/data source of truth), `.env.example` |

### 1.2 Findings summary (high level)

| # | Finding | Location | Severity |
|---|---|---|---|
| F1 | **ISO-8601 duration bug** — `str_replace(':', 'M', $duration) . 'S'` emits invalid `PT1M25M41S` for `1:25:41` and invalid `PT0MS` when duration is NULL | `pages/watch.php:34` | HIGH (invalid schema) |
| F2 | **No canonical / OpenGraph / Twitter Card tags anywhere** — no `rel="canonical"`, `og:title`, `og:image`, `og:description`, `twitter:card` in `header.php` or any page | `pages/partials/header.php` (entire `<head>`) | HIGH (SEO) |
| F3 | **Double-escaping of `$page_title`** — category/tag/album/search pre-escape with `htmlspecialchars()`, then `header.php:24` escapes again → `&amp;` renders literally in `<title>` | `category.php:16`, `tag.php:10`, `album.php:12`, `search.php:5`, `header.php:24` | MEDIUM (cosmetic/SEO) |
| F4 | **Double-escaping of `$meta_description` fallback** in watch page (escaped at build time, then again in `header.php:25` and once more inside JSON-LD) | `pages/watch.php:20,31`, `header.php:25` | MEDIUM |
| F5 | **JSON-LD built by string concatenation** with `addslashes(htmlspecialchars())` instead of `json_encode()`; `uploadDate` uses `DATE_ISO8601` (`+00:00` offset); `thumbnailUrl` falls back to a `placehold.co` placeholder when empty; `embedUrl` points at the watch page rather than the actual embed source | `pages/watch.php:25-37` | MEDIUM |
| F6 | **19 hardcoded `placehold.co` ad banners** across 7 files; no central management; no network-ad script placeholders yet (JuicyAds/ExoClick/PopAds absent); `tag.php`/`search.php` have ad logic commented out (inconsistent with category) | `home.php`, `watch.php`, `category.php`, `gallery.php`, `album.php` | HIGH (monetization) |
| F7 | **Brand inconsistency** — `BokepAja` (header logo, footer, watch fallback meta) vs `KingBokep` (home hero block); no `APP_NAME` env var / constant | `header.php:20,42`, `footer.php:5,7,20`, `watch.php:20`, `home.php:45-46` | MEDIUM |
| F8 | **Homepage hardcoded category filter** `WHERE c.name IN ('Bokep Indo','Bokep Jilbab')` — content disappears/empties if categories are renamed; also forces a 3-table JOIN + `GROUP BY` for what should be a global latest feed | `pages/home.php:11-17,22-31` | HIGH (content risk) |
| F9 | **Header nav category order hardcoded** via `CASE name WHEN 'Bokep Indo' …` — same rename fragility; no `sort_order` column exists | `pages/partials/header.php:3-14` | LOW/MEDIUM |
| F10 | **Sitemap gaps** — no `/gambar-bokep`, no `/album/{slug}`, no `/tag/{slug}`, no `<lastmod>` for categories/home, no XML escaping | `sitemap.php` | MEDIUM (SEO) |
| F11 | **Gallery/album URL assembly bypasses `get_thumbnail_url()`** — `BASE_URL . '/' . cover_image_url` breaks if a stored value is ever absolute; photos lack `alt` and lazy-loading | `gallery.php:41`, `album.php:34`, `album.php:35` | LOW/MEDIUM |
| F12 | **Inconsistent lazy-loading** — `loading="lazy"` only on home/search/gallery; missing on category, tag, watch related-grid and album photos | `category.php:71`, `tag.php:45`, `watch.php:109`, `album.php:34` | LOW (perf) |
| F13 | **Contradictory copy** — footer advertises "100% Gratis Tanpa Iklan" while 19 ad slots exist; hardcoded placeholder Telegram URL `https://t.me/nama_channel_anda` | `pages/partials/footer.php:17,26` | LOW |
| F14 | **Inline `<style>` + `<script>` in page body** (album lightbox) instead of the site stylesheet | `pages/album.php:15-21,59-69` | LOW (perf) |
| F15 | **Admin dashboard has no Ad Manager entry point** — nav is a plain inline link list; future `manage_ads.php` link must be added | `admin/dashboard.php:94-96` | LOW |

### 1.3 Key conclusions

- **The duration defect (F1) is real and reachable:** admin input is free text (`manage_video.php:166` — "Contoh: 02:00") and the shipped dataset already contains `1:25:41`. The current emitter produces `PT1M25M41S`, which is **not valid ISO-8601** and is rejected/ignored by Google's VideoObject validator. `NULL` durations produce `PT0MS` (invalid). Both must be fixed by a single helper `format_iso8601_duration()`.
- **The head is bare:** zero canonical, OG, or Twitter tags (F2) means every share/crawl loses title, image and description hints, and duplicate-content signals are never sent.
- **Ads are 100% hardcoded.** All 19 slots render `placehold.co` images with inline styles. There is no toggle, no network-script support, and — critically — the current markup would still emit an empty styled container if a slot were disabled. A single `render_ad_slot(string $slot_key): void` helper + an `ads` table + `admin/manage_ads.php` (POST + CSRF) replaces all of it with zero layout residue when a slot is inactive.
- **The homepage content filter is a business risk:** renaming "Bokep Indo" or "Bokep Jilbab" in the admin silently empties the homepage. The clean fix is a global latest-published query with no category dependency; category-specific landing remains available via `/kategori/{slug}`.
- **All proposed targets preserve public contracts** (`$conn`, `BASE_URL`, `get_thumbnail_url()`) and introduce **one new schema change** (`ads` table, plus optional `categories.sort_order` and a `settings` table) — all via the Phase-2 migration runner.

---

## 2. SEO, Schema & OpenGraph Defect Matrix

### 2.1 Current `<head>` output (defect baseline)

`pages/partials/header.php` (lines 19-38) emits only:

```html
<title>{$page_title} - BokepAja</title>
<meta name="description" content="{$meta_description}">
<meta name="keywords" content="{$meta_keywords}">
<link rel="stylesheet" href="{BASE_URL}/assets/css/style.css">
<!-- {schema_markup if set — only watch.php sets it} -->
```

**Missing entirely:** `<link rel="canonical">`, `og:type`, `og:url`, `og:title`, `og:image`, `og:description`, `og:site_name`, `og:locale`, `twitter:card`, `twitter:title`, `twitter:description`, `twitter:image`, `robots` meta. No page sets `$og_image` / `$canonical_url`; `header.php` never computes them.

### 2.2 Defect matrix

| ID | Defect | Exact code | Impact | Target fix |
|---|---|---|---|---|
| D1 | Invalid ISO-8601 duration for `H:MM:SS` | `"duration": "PT' . str_replace(':', 'M', $video['duration'] ?? '0M') . 'S"` (watch.php:34) → `1:25:41` ⇒ `PT1M25M41S` | VideoObject duration rejected by Google; rich result invalid | `format_iso8601_duration()` (§2.3) |
| D2 | Invalid `PT0MS` on NULL duration | same line, `?? '0M'` ⇒ `PT0MS` | Invalid schema when duration empty | helper returns `PT0S` for empty |
| D3 | No canonical URL | header.php `<head>` | Duplicate-content signals never sent; pagination pages (`?page=2`) uncanonicalized | `$canonical_url` computed per page; `self` default in header |
| D4 | No OG / Twitter tags | header.php `<head>` | Share previews have no title/image/description | OG + Twitter block driven by `$og_title`/`$og_description`/`$og_image`/`$canonical_url`; `og:image` default = site logo or first video thumbnail |
| D5 | Double-escaped page titles | `category.php:16`/`tag.php:10`/`album.php:12`/`search.php:5` escape `$page_title`, then `header.php:24` escapes again | `&amp;` shows literally in `<title>`/OG for any title containing `&`, `<`, `>` | Pages set raw strings; `header.php` is the single escape point |
| D6 | Double/triple-escaped meta description | watch.php:20 escapes fallback, header.php:25 escapes again, watch.php:31 escapes a third time into JSON-LD | Garbled descriptions in `<meta>` and schema | `header.php` single-escapes; schema built from the **raw** value via `json_encode` |
| D7 | JSON-LD string concatenation | `addslashes(htmlspecialchars($title))` etc. (watch.php:25-37) | Fragile quoting; `htmlspecialchars` is wrong for JSON context | `json_encode([...], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)` |
| D8 | `uploadDate` offset format | `date(DATE_ISO8601, …)` ⇒ `2025-01-01T12:00:00+00:00` | Valid but suboptimal; Google prefers plain `YYYY-MM-DD` or full ISO-8601 | `date('Y-m-d', strtotime($video['publish_at']))` |
| D9 | Placeholder thumbnail in schema | `get_thumbnail_url('')` ⇒ `https://placehold.co/600x400.png?text=No+Image` (functions.php:15) | Schema advertises a placeholder URL as the video thumbnail | Omit `thumbnailUrl` when DB value is empty |
| D10 | `embedUrl` mispoints | `embedUrl = BASE_URL . '/nonton/' . slug` (watch.php:35) | Points at the watch page, not the iframe/embed source | Use the actual embed iframe `src` (parsed from `embed_code`) when available; else keep watch URL |
| D11 | No `<meta name="robots">` / noindex for 404 & empty search | — | `cari?q=` with no results and 404 pages stay indexable | `noindex` on 404 and zero-result search |
| D12 | Inconsistent title casing/format | home.php:2 `"Home - Video Terbaru"` vs category `"Kategori: X"` | Minor; format drift | Unify via `header.php` suffixing only the site name (already done) — standardize page-side prefixes |

### 2.3 Draft helper: `format_iso8601_duration(string $duration): string`

Handles `M:SS`, `MM:SS`, `H:MM:SS`, empty and NULL; normalizes and always returns a valid ISO-8601 duration.

```php
/**
 * Konversi durasi video (format bebas "M:SS" atau "H:MM:SS") menjadi
 * durasi ISO-8601 yang valid untuk JSON-LD (mis. "PT1H25M41S").
 * @param string $duration Nilai kolom videos.duration (bisa kosong/NULL).
 * @return string Selalu durasi ISO-8601 yang valid ("PT0S" jika kosong/tidak valid).
 */
function format_iso8601_duration(string $duration): string {
    $duration = trim($duration);
    if ($duration === '') {
        return 'PT0S';
    }
    $parts = explode(':', $duration);
    $total_seconds = 0;
    $weight = 1;
    foreach (array_reverse($parts) as $part) {
        $n = (int)$part;
        if ($n < 0 || $n > 59 && $weight > 1) {
            return 'PT0S'; // segmen tidak valid
        }
        $total_seconds += $n * $weight;
        $weight *= 60;
    }
    if ($total_seconds <= 0) {
        return 'PT0S';
    }
    $h = intdiv($total_seconds, 3600);
    $m = intdiv($total_seconds % 3600, 60);
    $s = $total_seconds % 60;
    $out = 'PT';
    if ($h > 0) { $out .= $h . 'H'; }
    if ($m > 0 || $h > 0) { $out .= $m . 'M'; }
    $out .= $s . 'S';
    return $out;
}
```

**Expected outputs:** `05:07` ⇒ `PT5M7S` · `40:35` ⇒ `PT40M35S` · `1:25:41` ⇒ `PT1H25M41S` · `''`/`NULL` ⇒ `PT0S`.

### 2.4 Draft JSON-LD replacement (watch.php)

```php
$schema_data = [
    '@context'    => 'https://schema.org',
    '@type'       => 'VideoObject',
    'name'        => $video['title'],
    'description' => $meta_description,              // nilai mentah — di-encode di sini
    'uploadDate'  => date('Y-m-d', strtotime($video['publish_at'])),
    'duration'    => format_iso8601_duration((string)($video['duration'] ?? '')),
];
if (!empty($video['thumbnail_url'])) {
    $schema_data['thumbnailUrl'] = get_thumbnail_url($video['thumbnail_url']);
}
// embedUrl: parse iframe src dari embed_code bila ada
if (preg_match('#src=["\']([^"\']+)["\']#i', $video['embed_code'], $m)) {
    $schema_data['embedUrl'] = $m[1];
}
$schema_markup = '<script type="application/ld+json">'
    . json_encode($schema_data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
    . '</script>';
```

### 2.5 Draft header meta block (target)

```php
// canonical — default ke URL saat ini; halaman boleh mengeset $canonical_url
$canonical_url = $canonical_url ?? (BASE_URL . ($_SERVER['REQUEST_URI'] ?? '/'));
// og — default dari SEO vars, gambar dari $og_image ?? BASE_URL . '/assets/img/logo.png'
?>
<link rel="canonical" href="<?php echo htmlspecialchars($canonical_url); ?>">
<meta property="og:type" content="<?php echo $og_type ?? 'website'; ?>">
<meta property="og:url" content="<?php echo htmlspecialchars($canonical_url); ?>">
<meta property="og:title" content="<?php echo $page_title_raw; ?>">
<meta property="og:description" content="<?php echo $meta_description_raw; ?>">
<meta property="og:image" content="<?php echo htmlspecialchars($og_image ?? ''); ?>">
<meta property="og:site_name" content="<?php echo APP_NAME; ?>">
<meta property="og:locale" content="id_ID">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?php echo $page_title_raw; ?>">
<meta name="twitter:description" content="<?php echo $meta_description_raw; ?>">
<meta name="twitter:image" content="<?php echo htmlspecialchars($og_image ?? ''); ?>">
```

Notes: pages must set **raw** (unescaped) `$page_title` / `$meta_description`; header escapes exactly once for HTML and once via the OG attributes (which must also be `htmlspecialchars`-escaped — do **not** reuse the already-escaped `$page_title`). `watch.php` additionally sets `$og_image = get_thumbnail_url($video['thumbnail_url'])` and `$og_type = 'video.other'`; album sets `$og_image` to the cover.

---

## 3. Ad Placement Inventory & Dynamic Ad Manager Design

### 3.1 Current inventory — 19 hardcoded slots across 7 files

All are `<img src="https://placehold.co/…">` banners with inline `style=` attributes. **No ad-network script (JuicyAds/ExoClick/PopAds/custom HTML+JS) placeholder exists anywhere** (verified by repo-wide grep). `pages/tag.php:54` and `pages/search.php:80` carry only the comment `// ... (logika iklan tetap sama) ...` — ads were commented out there, so tag/search pages render **no** in-feed ads today (inconsistent with category).

| # | Slot (proposed key) | Size | Page / position | Current code |
|---|---|---|---|---|
| 1 | `home_top_leaderboard` | 320×100 | home.php:39-41 (top, outside `.content-box`) | `<div class="ad-slot-top-leaderboard">` |
| 2 | `home_infeed_mobile` | 300×100 | home.php:67-71 — after every 8th card except 24th (`% 8 == 0 && != 24`) | `.ad-slot-in-feed.ad-mobile-only` |
| 3 | `home_infeed_desktop` | 300×100 | home.php:72-76 — after 12th card | `.ad-slot-in-feed.ad-desktop-only` |
| 4 | `home_bottom_rectangle` | 300×250 | home.php:83-85 (bottom of grid) | `.ad-slot-bottom-rectangle` |
| 5 | `category_top_leaderboard` | 320×100 | category.php:53-55 | `.ad-slot-top-leaderboard` |
| 6 | `category_infeed_mobile` | 300×100 | category.php:81-82 (`% 8 == 0 && != 24`) | `.ad-slot-in-feed.ad-mobile-only` |
| 7 | `category_infeed_desktop` | 300×100 | category.php:84-85 (12th) | `.ad-slot-in-feed.ad-desktop-only` |
| 8 | `category_bottom_rectangle` | 300×250 | category.php:93-95 | `.ad-slot-bottom-rectangle` |
| 9 | `watch_top_mobile_1` | 300×100 | watch.php:70-72 (under player, mobile only) | `.ad-slot-watch-top.ad-mobile-only` |
| 10 | `watch_top_mobile_2` | 300×100 | watch.php:94-96 | `.ad-slot-watch-top.ad-mobile-only` |
| 11 | `watch_infeed_300x100` | 300×100 | watch.php:120-122 — after 4th related card | `.ad-slot-in-feed` |
| 12 | `watch_bottom_rectangle` | 300×250 | watch.php:128-130 (below related grid) | `.ad-slot-bottom-rectangle` |
| 13 | `watch_sidebar` | 300×100 | watch.php:137-139 (desktop only) | `.ad-slot-sidebar` (inside `.ad-desktop-only` aside) |
| 14 | `gallery_top_leaderboard` | 320×100 | gallery.php:25-27 | `.ad-slot-top-leaderboard` |
| 15 | `gallery_infeed_mobile` | 300×100 | gallery.php:47-50 (`% 8 == 0 && != 24`) | `.ad-slot-in-feed.ad-mobile-only` |
| 16 | `gallery_infeed_desktop` | 300×100 | gallery.php:53-56 (12th) | `.ad-slot-in-feed.ad-desktop-only` |
| 17 | `gallery_bottom_rectangle` | 300×250 | gallery.php:64-66 | `.ad-slot-bottom-rectangle` |
| 18 | `album_infeed_300x100` | 300×100 | album.php:38-41 — after 5th photo | `.ad-slot-in-feed` |
| 19 | `album_bottom_rectangle` | 300×250 | album.php:47-49 | `.ad-slot-bottom-rectangle` |

Design decision: **page-scoped slot keys** (e.g. `home_top_leaderboard` vs. a shared `global_top_leaderboard`) so each placement is independently sellable/toggleable; the CSS classes (`.ad-slot-*`, `.ad-mobile-only`, `.ad-desktop-only`) are kept as the wrapper's styling contract. Optional future global slots (`global_footer`, `global_popunder`) can be added as rows without code changes.

### 3.2 Storage design — `ads` table (blueprint, via migration `006`)

```sql
CREATE TABLE `ads` (
  `id`         int(11)      NOT NULL AUTO_INCREMENT,
  `slot_key`   varchar(64)  NOT NULL COMMENT 'Identitas slot, mis. home_top_leaderboard',
  `title`      varchar(128) NOT NULL COMMENT 'Nama slot untuk admin',
  `ad_code`    text         DEFAULT NULL COMMENT 'HTML/JS dari jaringan iklan (JuicyAds, ExoClick, PopAds, dll.) atau iklan kustom',
  `is_active`  tinyint(1)   NOT NULL DEFAULT 0 COMMENT '0 = nonaktif (helper tidak mengeluarkan apa pun)',
  `created_at` timestamp    NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp    NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ads_slot_key` (`slot_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
```

Seed rows (19 slots from §3.1) with `is_active = 0` and `ad_code = NULL` so the admin UI starts fully populated and the frontend emits nothing until a slot is activated. Rationale: a dedicated `ads` table (vs. a generic `settings` key/value bag) gives typed per-slot records, a per-slot `updated_at`, unique key enforcement, and trivially simple admin CRUD. A **`settings` table is still recommended as a complement** for global toggles (e.g. `ads_enabled` master switch, `telegram_url`) if a later phase wants them:

```sql
CREATE TABLE `settings` (
  `setting_key` varchar(64) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at`  timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
```

**Trust boundary:** `ad_code` is raw, unescaped HTML/JS — it is written **only by authenticated admins** and echoed as-is by `render_ad_slot()` (escaping would break script tags). This is identical to how `videos.embed_code` is already handled (`watch.php:65` echoes it raw). Never allow non-admin input to reach `ad_code`.

### 3.3 Frontend helper: `render_ad_slot(string $slot_key): void`

Design goals: **zero overhead** (one query per request, cached in a static), **graceful collapse** (echoes *nothing* — not even a wrapper div — when the slot is missing/inactive/empty, so no empty layout containers), and **CSS-class passthrough** so existing `.ad-slot-*` styling keeps working.

```php
/**
 * Render slot iklan dinamis. Tidak mengeluarkan APA PUN (bahkan tanpa
 * <div> pembungkus) bila slot tidak ada, nonaktif, atau ad_code kosong —
 * sehingga tidak meninggalkan container kosong di layout.
 *
 * @param string $slot_key Kunci slot (mis. 'home_top_leaderboard').
 * @param string $css_class Kelas CSS pembungkus opsional (default kosong = raw output).
 */
function render_ad_slot(string $slot_key, string $css_class = ''): void {
    static $ads = null;
    if ($ads === null) {
        global $conn;
        $ads = [];
        $rows = $conn->query("SELECT slot_key, ad_code, is_active FROM ads")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $ads[$row['slot_key']] = $row;
        }
    }
    $ad = $ads[$slot_key] ?? null;
    if (!$ad || (int)$ad['is_active'] !== 1 || trim((string)$ad['ad_code']) === '') {
        return; // collapse total — tidak ada output sama sekali
    }
    if ($css_class !== '') {
        echo '<div class="' . htmlspecialchars($css_class) . '">' . $ad['ad_code'] . '</div>';
    } else {
        echo $ad['ad_code'];
    }
}
```

Usage examples (replacing current hardcoded blocks):

```php
<!-- home.php:39-41 → -->
<?php render_ad_slot('home_top_leaderboard', 'ad-slot-top-leaderboard'); ?>

<!-- watch.php:70-72 → -->
<?php render_ad_slot('watch_top_mobile_1', 'ad-slot-watch-top ad-mobile-only'); ?>

<!-- watch.php:128-130 → -->
<?php render_ad_slot('watch_bottom_rectangle', 'ad-slot-bottom-rectangle'); ?>
```

Caveat for **in-feed** slots: the current `% 8 == 0` / `== 12` / `== 5` insertion points stay in the page loops (PHP-side position logic is preserved); only the banner markup inside the loop is replaced by `render_ad_slot('home_infeed_mobile', 'ad-slot-in-feed ad-mobile-only')`. If an in-feed slot is inactive, the loop position is simply skipped with zero output — grid cards reflow naturally. Optionally wrap the call in the existing `if` so the whole iteration is skipped.

### 3.4 Admin interface — `admin/manage_ads.php` (design)

- **Bootstrap:** `require __DIR__ . '/_bootstrap.php';` (auth guard + `secure_session_start()` + shared includes, per Phase-3 convention).
- **Layout:** a table of all 19 slots: `slot_key` (monospace), `title` (editable), status badge (Aktif/Nonaktif), `updated_at`, and a per-row **"Edit"** action opening an inline form (or single-page edit below the table).
- **Form fields per slot:** `slot_key` (read-only), `title` (text), `is_active` (checkbox), `ad_code` (textarea, ~10 rows, with a hint "Tempel script JuicyAds / ExoClick / PopAds / HTML kustom di sini — dikeluarkan mentah, tanpa escaping"), and a live "simulate render" note.
- **State changes:** every save is `POST` to the same file with `<?php echo csrf_field(); ?>` and verified via `csrf_verify()`; on success redirect with `header('Location: manage_ads.php?status=saved')` (PRG pattern); flash banners for `saved` / `error` / `invalid_token` matching the `?status=` convention used by `dashboard.php`.
- **Update query (prepared):**
  ```php
  $stmt = $conn->prepare("UPDATE ads SET title = ?, ad_code = ?, is_active = ? WHERE slot_key = ?");
  $stmt->execute([$title, $ad_code, $is_active ? 1 : 0, $slot_key]);
  ```
- **Safety:** whitelist `$slot_key` against the 19 known keys (reject unknown keys — prevents arbitrary row updates); `is_active` cast to `int`; `ad_code` stored as-is (trusted admin content) — optionally log `updated_at` automatically via `ON UPDATE`.
- **Dashboard integration (F15):** add a nav link `Kelola Iklan | <a href="manage_ads.php">` alongside `manage_video.php` / `manage_category.php` / `manage_gallery.php` at `dashboard.php:94-96`.

### 3.5 Migration & rollback

- `006_phase4_dynamic_ads.sql` — `CREATE TABLE ads` (+ optional `settings`); `007` rollback = `DROP TABLE` if a rollback file is desired (or extend `005`-style manual reversal). Follow the Phase-2 runner: `php database/migrations/run_migration.php` (flags `--status`, `--dry-run`, `--only=006`), then update `db_layout.sql` blueprint to include `ads`.

---

## 4. Brand Unification & Query Dinamization Plan

### 4.1 Branding audit

| Location | Current string | Action |
|---|---|---|
| `.env.example` | — (no `APP_NAME`) | Add `APP_NAME=BokepAja` (template) |
| `includes/config.php` | — | `define('APP_NAME', env('APP_NAME', 'BokepAja'));` |
| `header.php:20` | `$site_name = "BokepAja";` | `$site_name = APP_NAME;` |
| `header.php:42` | `<a class="logo">BokepAja</a>` | `<?php echo htmlspecialchars(APP_NAME); ?>` |
| `footer.php:5,7,20` | `BokepAja …` (×3, incl. copyright) | `APP_NAME` |
| `watch.php:20` | fallback meta "hanya di BokepAja." | `APP_NAME` |
| `home.php:45-46` | **`KingBokep - Nonton Bokep Terbaru 2025`** + "KingBokep adalah situs …" | Replace with `APP_NAME` (this is the only `KingBokep` occurrence — an inconsistent legacy brand) |
| `footer.php:17` | "100% Gratis Tanpa Iklan" | **Remove/reword** — directly contradicts the new ad infrastructure (F13) |
| `footer.php:26` | `https://t.me/nama_channel_anda` | Move to `settings.telegram_url` (or `env()` `TELEGRAM_URL`) — never commit a placeholder |

`APP_NAME` must be **HTML-escaped at every output point** (it originates from `.env` but remains site-configurable data). `.env.example` must stay in sync per project convention.

### 4.2 Homepage query dinamization (F8)

**Current (hardcoded):**

```sql
-- count
SELECT COUNT(DISTINCT v.id) FROM videos v
  JOIN video_categories vc ON v.id = vc.video_id
  JOIN categories c ON vc.category_id = c.id
  WHERE c.name IN ('Bokep Indo','Bokep Jilbab') AND v.publish_at <= NOW();
-- page
SELECT v.slug, v.title, v.thumbnail_url, v.duration FROM videos v
  JOIN video_categories vc ON v.id = vc.video_id
  JOIN categories c ON vc.category_id = c.id
  WHERE c.name IN ('Bokep Indo','Bokep Jilbab') AND v.publish_at <= NOW()
  GROUP BY v.id ORDER BY v.publish_at DESC LIMIT :limit OFFSET :offset;
```

**Proposed (global latest feed — no category dependency, no JOIN, no GROUP BY):**

```sql
-- count
SELECT COUNT(id) FROM videos WHERE publish_at <= NOW();
-- page
SELECT slug, title, thumbnail_url, duration FROM videos
  WHERE publish_at <= NOW() ORDER BY publish_at DESC LIMIT :limit OFFSET :offset;
```

This serves the latest published videos regardless of category names; if a curated "Indo/Jilbab-only" home feed is ever desired again, it should be driven by a config (e.g. `HOME_CATEGORY_SLUGS` in `.env`/`settings`) resolved to IDs via prepared statements — **never hardcoded names** in SQL.

**Header nav ordering (F9)** — replace the `CASE name WHEN 'Bokep Indo' THEN 1 …` block with either:
- **No-schema-change:** `SELECT slug, name FROM categories ORDER BY name ASC` (alphabetical), or
- **Preferred (migration 006):** add `categories.sort_order INT NOT NULL DEFAULT 0`, `ORDER BY sort_order ASC, name ASC`, and surface a "Urutan" field in `manage_category.php`.

---

## 5. Sitemap & Frontend Refactoring Manifest

### 5.1 Sitemap expansion (F10)

`index.php` routing supports `/gambar-bokep` and `/album/{slug}` (`index.php:16-17`) but `sitemap.php` emits only: home, `/nonton/{slug}`, `/kategori/{slug}`. **Add:**

- `/gambar-bokep` (changefreq `daily`, priority `0.8`)
- `/album/{slug}` for each published album — `<lastmod>` from `publish_at`, priority `0.7`
- `/tag/{slug}` (optional, priority `0.5`) — tags are thin pages; include only if desired
- `<lastmod>` for categories (from the newest video in the category, or omit)
- XML escaping: wrap every `slug`/`loc` in `htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8')` (slugs are URL-safe today, but the sitemap must be robust to any future value)
- Optional `<image:image>` extension with `<image:loc>` = `get_thumbnail_url()` for `/nonton/` entries (image sitemaps boost thumbnail indexing)

### 5.2 Gallery/album URL standardization (F11)

- `pages/gallery.php:41` builds `BASE_URL . '/' . htmlspecialchars($album['cover_image_url'])` — replace with `get_thumbnail_url($album['cover_image_url'])` (handles empty values and future absolute URLs consistently with every other thumbnail consumer).
- `pages/album.php:34` photo `<img>`: use `get_thumbnail_url($photo['image_url'])`; add `alt="<?php echo htmlspecialchars($album['title'] . ' - Foto ' . $photo_count); ?>"` and `loading="lazy"`.
- `gallery.php` card `<a>` currently wraps the image without the `.thumbnail-container` / `.label-*` pattern; optional: align markup with video cards for visual consistency.

### 5.3 Frontend optimization manifest

| Item | Location | Action |
|---|---|---|
| `loading="lazy"` on all below-the-fold images | `category.php:71`, `tag.php:45`, `watch.php:109`, `album.php:34` | Add (already present on home/search/gallery) |
| Inline `<style>` + `<script>` in page body | `album.php:15-21,59-69` | Move lightbox CSS to `assets/css/style.css`; keep the small script inline or move to a shared footer script block |
| Header duplicated category query | `header.php:2-17` (already single query post-Phase-3) | No further action; keep as-is |
| Footer contradiction | `footer.php:17` | Remove "100% Gratis Tanpa Iklan" (see §4.1) |
| Inline `style=` on ad wrappers | all ad slots (§3.1) | Drop inline styles; keep `text-align/margin` in CSS classes so inactive slots leave no inline cruft |
| `<h1>`-only-per-page rule | `home.php:45` `<h2>` hero vs `watch.php:75` `<h1>` | Confirm exactly one `<h1>` per page (watch has one; home uses `<h2>` hero — acceptable) |
| Search zero-result indexing | `search.php` | Add `noindex` when `$total_videos === 0` (D11) |

### 5.4 Admin dashboard touchpoint (F15)

`admin/dashboard.php:94-96` — add `Kelola Iklan` link to `manage_ads.php` next to the existing management links (design in §3.4). No other admin changes required for Phase 4.

---

## 6. Verification & Visual Regression Checklist

To be executed during Phase 4 execution (not in this read-only audit). Items marked ✔ were already confirmed during this audit.

### 6.1 Data / schema verification
- [ ] Migration `006` applies cleanly: `php database/migrations/run_migration.php --dry-run` then `--only=006`; `ads` table has 19 seeded rows, all `is_active = 0`
- [ ] `db_layout.sql` blueprint updated to include `ads` (+ `settings` + `categories.sort_order` if adopted); `migration_log` records `006`
- [ ] `php -l` passes on every touched file (baseline ✔ for current tree)

### 6.2 SEO/schema verification
- [ ] `pages/watch.php` for the `1:25:41` video emits `"duration": "PT1H25M41S"`; a `MM:SS` video emits `PT40M35S`-style; a NULL-duration video emits `PT0S` (unit-test the helper with the 3 cases ✔ output expectations in §2.3)
- [ ] `json_encode` output validated at `https://validator.schema.org/` for `VideoObject` (name/description/uploadDate/duration/thumbnailUrl/embedUrl)
- [ ] Every public page renders exactly one `rel="canonical"`; `/` → `BASE_URL/`; `/nonton/{slug}` → itself; `?page=2` keeps its own URL (or is canonicalized to page 1 if configured so)
- [ ] OG/Twitter tags present on home, watch, category, tag, search, gallery, album; `og:image` non-empty on watch (video thumbnail) and album (cover); `og:type="video.other"` on watch
- [ ] No literal `&amp;`/`&lt;` in `<title>` for titles containing `&` or `<` (F3/F5 regression)
- [ ] `noindex` present on 404 page and zero-result search

### 6.3 Ads verification
- [ ] With all slots inactive, **zero** ad-related output in any page HTML (no empty `<div class="ad-slot-*">` containers, no `placehold.co` in ad slots — grep `placehold.co` returns only `functions.php:15` No-Image fallback)
- [ ] Activate `home_top_leaderboard` with a custom `<script>` → script appears once on `/`; toggle off → disappears
- [ ] Paste a JuicyAds/ExoClick iframe snippet into a slot via admin → renders unescaped and functional; `manage_ads.php` rejects non-POST, rejects invalid CSRF, rejects unknown `slot_key`
- [ ] In-feed position logic preserved: home/category/gallery insert at 8th/12th (except 24th), watch at 4th related, album after 5th photo

### 6.4 Brand & query verification
- [ ] `APP_NAME=KingBokep` in `.env` flips logo, footer, watch fallback, and home hero to "KingBokep"; `KingBokep` no longer hardcoded anywhere (grep)
- [ ] Rename/delete category "Bokep Indo" in admin → homepage still lists latest videos (F8 fixed)
- [ ] Homepage count == page-1 count + offset math correct (COUNT without DISTINCT/JOIN); pagination intact

### 6.5 Sitemap & frontend verification
- [ ] `sitemap.php` includes `/gambar-bokep` + all `/album/{slug}`; XML well-formed (validate via `xmllint` or browser); entries escaped
- [ ] Gallery/album images load when `cover_image_url` is absolute (`http…`) and when empty
- [ ] `loading="lazy"` present on category/tag/watch-related/album images
- [ ] Album page still opens/closes lightbox after CSS/JS relocation; no console errors
- [ ] Visual regression: home, watch, category, gallery, album screenshots at 375px (mobile) and 1280px (desktop) — grids reflow cleanly with 0 and 1 active in-feed slots; sidebar ad column collapses correctly on desktop when inactive

---

*End of Phase 4 pre-refactor audit. Next artifact after implementation: `10_phase4_execution_report.md`.*
