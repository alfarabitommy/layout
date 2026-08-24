# Phase 3 Backend Refactoring, Bug Fixes & Security Hardening — Execution Report

- **Report #:** 08 (audit trail: `reports/audits/08_phase3_execution_report.md`)
- **Status:** COMPLETED — all Phase 3 tasks implemented and lint-verified.
- **Date:** 2026-08-24
- **Basis:** `reports/audits/07_phase3_pre_refactor_audit.md` (pre-refactor baseline: findings F1–F12, decision D1, target implementations).
- **Environment:** PHP 8.3.6 (CLI lint), Apache + MariaDB `db_layout` (runtime target — no DB changes required by Phase 3).
- **Constraint compliance:** zero external dependencies (pure PHP 8 stdlib: `finfo`, `random_bytes`, `hash_equals`); public contracts `$conn`, `BASE_URL`, `get_thumbnail_url()` preserved; **no schema change** (`migration_log` untouched); `.env`/secrets untouched; `uploads/.htaccess` untouched.

---

## 1. Files Created

| File | Purpose |
|---|---|
| `includes/security.php` | `secure_session_start()` (HttpOnly, SameSite=Lax, conditional Secure cookies), `csrf_token()` (`random_bytes(32)`), `csrf_field()`, `csrf_verify()` (timing-safe `hash_equals`), `csrf_require()` (HTTP 419) |
| `admin/_bootstrap.php` | Shared admin bootstrap: requires config/db/functions/security, `secure_session_start()`, redirects to `login.php` when `!isset($_SESSION['admin_id'])` |

## 2. Files Modified

| File | Changes |
|---|---|
| `includes/functions.php` | Added `create_slug()`, `validate_and_upload_image()` (finfo MIME whitelist `image/jpeg|png|webp`, 5 MB cap, `bin2hex(random_bytes(16)).ext` filenames, `getimagesize` check), `delete_uploaded_file()` (uploads/-rooted + `realpath` containment), `is_duplicate_key_error()` (SQLSTATE 23000 / error 1062) |
| `pages/ajax_related.php` | Fixed broken `WHERE category_id` query → `JOIN video_categories vc ON v.id = vc.video_id WHERE vc.category_id = :category_id AND v.id != :video_id AND publish_at <= NOW() GROUP BY v.id`; clean JSON (`Content-Type: application/json; charset=utf-8`, `X-Content-Type-Options: nosniff`); removed double-escaping |
| `pages/404.php` | Previously **empty**; now a full responsive template: `http_response_code(404)`, SEO vars, `partials/header.php` + `partials/footer.php`, styled message + search form to `/cari` |
| `pages/partials/header.php` | Removed the redundant second category-menu query (runs once per render now) |
| `pages/search.php` | Search upgraded to FULLTEXT: `MATCH(title, meta_description) AGAINST(? IN BOOLEAN MODE)` on `ft_videos_title_meta` for queries ≥ 4 chars, with `title LIKE` fallback for shorter queries; BOOLEAN-MODE operator chars sanitized; AGAINST argument inlined via `$conn->quote()` for native-prepare compatibility (see §5) |
| `admin/login.php` | `secure_session_start()` + `csrf_field()` in the login form |
| `admin/login_process.php` | POST-only, CSRF verification, `session_regenerate_id(true)` before `$_SESSION['admin_id']`, `?? ''` input guards, `usleep(250000)` throttle on failed login |
| `admin/logout.php` | POST + CSRF only; clears `$_SESSION`, expires session cookie, `session_destroy()` |
| `admin/delete_video.php` | `_bootstrap.php`; POST + CSRF; `(int)` ID; cascade note (`fk_vc_video`/`fk_vt_video` CASCADE) |
| `admin/delete_category.php` | `_bootstrap.php`; POST + CSRF; `(int)` ID; **comment fixed** to describe `fk_vc_category` CASCADE (videos keep other categories; no NULLing) |
| `admin/delete_album.php` | `_bootstrap.php`; POST + CSRF; `(int)` ID; **DB deletes committed before physical file unlink** (`delete_uploaded_file()` after commit) |
| `admin/dashboard.php` | `_bootstrap.php`; delete link → inline POST form + `csrf_field()` + confirm; logout link → POST form; flash banner for `saved/deleted/duplicate/error` |
| `admin/manage_video.php` | `_bootstrap.php`; removed local `createSlug` → shared `create_slug()`; CSRF on form + handler; thumbnail upload via `validate_and_upload_image('uploads/videos')`; old thumbnail read from **DB** (hidden `existing_thumbnail` field removed — closes unlink path-traversal vector); `PDOException` try/catch with `is_duplicate_key_error()` (video + tags, incl. race-safe tag insert) replacing `die()` |
| `admin/manage_category.php` | `_bootstrap.php`; shared `create_slug()`; CSRF; slug-collision try/catch → `?status=duplicate|error`; delete link → POST form; flash banner |
| `admin/manage_gallery.php` | `_bootstrap.php`; **duplicate `add_album` blocks removed** → single handler preserving `meta_description`; cover upload via validator; CSRF; slug try/catch; delete link → POST form; flash banners (incl. `no-cover`) |
| `admin/edit_album.php` | `_bootstrap.php`; shared `create_slug()`; cover + multi-photo uploads via validator (transaction-wrapped); `delete_uploaded_file()` for cover/photo deletion; CSRF on all 3 forms; `PDOException` try/catch; flash banners |
| `AGENTS.md` | Architecture/Conventions synced (`includes/security.php`, `admin/_bootstrap.php`, POST+CSRF admin convention); Project State updated — Phase 3 marked COMPLETED |

## 3. Confirmation: CSRF & POST Deletion Refactoring

- **All state-changing admin endpoints now require POST + valid CSRF:** `delete_video.php`, `delete_category.php`, `delete_album.php`, `logout.php`, `login_process.php`, and every CRUD save handler (`manage_video`, `manage_category`, `manage_gallery`, `edit_album`). Each verifies via `csrf_verify($_POST['csrf_token'] ?? null)`; invalid/missing tokens redirect with `?status=error` (login → `login.php?error=1`).
- **Every POST form embeds `<?php echo csrf_field(); ?>`** — verified per file:
  - `login.php` (1), `dashboard.php` (2: logout + delete), `manage_video.php` (1), `manage_category.php` (2: save + delete), `manage_gallery.php` (2: add + delete), `edit_album.php` (3: info/upload/delete-photo).
- **No GET-based deletes remain:** `grep -rn "delete_.*\.php?id=" admin/` → **zero hits**.
- **Session hardening:** `session_regenerate_id(true)` after `password_verify()` in `login_process.php` (anti-fixation); cookies set with `httponly=true`, `samesite=Lax`, `secure` when HTTPS; login CSRF + 250 ms failed-attempt throttle.
- **IDs are integer-cast** (`(int)($_POST['id'] ?? 0)`, `> 0` guard) in all three delete handlers.

## 4. Verification: Endpoints, 404 & Upload Hardening

- **`pages/ajax_related.php`:** rewritten against the real many-to-many schema (`JOIN video_categories`, `GROUP BY v.id`, `publish_at <= NOW()` filter, `LIMIT/OFFSET` bound as ints). Endpoint remains unreferenced by the frontend (no JS anywhere in the repo) — it was **fixed, not deleted**, per the execution task; a follow-up decision to wire or remove it can be made separately.
- **`pages/404.php`:** full template emitted with `http_response_code(404)`, SEO vars set before `partials/header.php`, defensive `require_once` of config/db/functions for direct hits, search recovery form. Consumed by `index.php:22` and `watch.php`/`category.php`/`tag.php`/`album.php` 404 paths.
- **Upload hardening:** all three upload sites (`manage_video` thumbnail, `manage_gallery` cover, `edit_album` cover + `photos[]`) now call `validate_and_upload_image()` — MIME inspected from **file content** via `finfo` against whitelist `image/jpeg|png|webp`, extension derived from detected MIME (never user filename), 5 MB cap, `bin2hex(random_bytes(16))` random ASCII names, `getimagesize` sanity check, graceful Indonesian error strings. File deletions go through `delete_uploaded_file()` — `uploads/`-rooted prefix + `realpath()` containment (blocks `uploads/../…` and out-of-uploads symlinks). The client-controlled `existing_thumbnail` hidden field was removed from `manage_video.php` (old path read from DB).
- **Slug collisions:** `is_duplicate_key_error()` maps SQLSTATE `23000` / error `1062` (UNIQUE `slug` on `categories`, `videos`, `tags`, `photo_albums`) to user-friendly `?status=duplicate` flash redirects instead of `die()`/500s; `manage_video.php` also handles the tags-INSERT race by re-selecting the existing tag.

## 5. Security Review Outcome (built-in `security_review`, 3 rounds on the evolving diff)

Final verdict (round 3, complete final diff): **PASS — no blocking security issues, safe to ship.** Three review rounds ran as fixes were folded in; each flagged item was resolved:

| Round | Finding | Resolution |
|---|---|---|
| 1 | MEDIUM: `MATCH ... AGAINST(:param IN BOOLEAN MODE)` with `EMULATE_PREPARES=false` can fail on MariaDB (error 1210) | `pages/search.php` inlines the operator-sanitized, `$conn->quote()`-escaped string; LIKE branch keeps a bound parameter |
| 1 | LOW: `delete_uploaded_file()` prefix check alone allowed `uploads/../…` | Now `realpath()`-normalized with containment under the uploads root (blocks traversal + symlink escape) |
| 1 | LOW: no brute-force throttle on login | Added `usleep(250000)` on failed attempts (token-based rate limit; a full lockout/backoff counter remains a documented future item) |
| 2 | LOW: `AGAINST('' …)` syntax risk when sanitized query empties (e.g. `(((((`) | FULLTEXT now requires a sanitized token ≥ 4 bytes; otherwise LIKE fallback |
| 2 | LOW: old media files deleted before DB commit (broken refs / orphans on failure) | `manage_video.php` defers old-thumbnail deletion until after commit and deletes the new file on rollback; `edit_album.php` wraps the whole POST in one transaction — DB changes commit first, replaced/removed files are unlinked only after commit, new uploads are cleaned up on rollback; `delete_album.php` already had commit-then-unlink ordering |
| 3 | LOW: all-short-token queries (e.g. `a b c d`) could hit FULLTEXT matches-all | FULLTEXT selected only when at least one token ≥ 4 bytes (`preg_split` gate); otherwise LIKE |

**Verified sound (final review):** CSRF on every POST handler + `csrf_field()` on every POST form; `_bootstrap.php` guard on every admin page; uploads MIME-whitelisted by content (`finfo` + `getimagesize`), random hex names, extension from detected MIME; `delete_uploaded_file()` traversal/symlink-proof; old paths read from DB (hidden `existing_thumbnail` vector removed); no committed row points to a deleted file and no orphaned new files; search SQL injection not possible (quote-inlined AGAINST + bound LIKE, columns match `ft_videos_title_meta`); templates escape output; session cookies hardened + `session_regenerate_id(true)` on login.

**Documented minor notes (accepted, non-blocking, pre-existing / cosmetic):**
- `admin/login_process.php` — 250 ms `usleep` throttles but does not lock out; a real backoff/lockout counter is a future hardening item.
- `pages/search.php:5` — `$page_title` is escaped at assignment and again by `partials/header.php` (double-escape, cosmetic for `&`/quotes); pre-existing pattern.
- `pages/search.php:12` (+ `dashboard.php`, `manage_gallery.php`) — negative `?page=` yields a negative OFFSET → PDOException → 500; pre-existing, unchanged by Phase 3, worth a `max(1, …)` clamp in a future cleanup.
- `pages/watch.php:65` — raw `echo $video['embed_code']` is an admin-only stored-XSS sink; pre-existing, untouched; whitelist iframe attributes for defense-in-depth later.
- `admin/delete_video.php` — the video's thumbnail file is not unlinked on delete (orphan file, no dangling DB ref); pre-existing, optional cleanup later.
- `pages/ajax_related.php` remains unreferenced dead code (fixed but unwired); consumers must use `textContent` if revived.

## 6. Linter Results

`php -l` run on every created/modified PHP file — **all pass**:

```
No syntax errors detected in includes/security.php
No syntax errors detected in admin/_bootstrap.php
No syntax errors detected in includes/functions.php
No syntax errors detected in pages/ajax_related.php
No syntax errors detected in pages/404.php
No syntax errors detected in pages/partials/header.php
No syntax errors detected in pages/search.php
No syntax errors detected in admin/login.php
No syntax errors detected in admin/login_process.php
No syntax errors detected in admin/logout.php
No syntax errors detected in admin/delete_video.php
No syntax errors detected in admin/delete_category.php
No syntax errors detected in admin/delete_album.php
No syntax errors detected in admin/dashboard.php
No syntax errors detected in admin/manage_video.php
No syntax errors detected in admin/manage_category.php
No syntax errors detected in admin/manage_gallery.php
No syntax errors detected in admin/edit_album.php
```

Repo-wide sweep: **`ALL PHP FILES OK (32 files)`** — zero lint failures across the whole project.

Post-refactor grep checks (all clean):

| Check | Result |
|---|---|
| `grep -rn "delete_.*\.php?id=" admin/` | no hits (no GET deletes) |
| raw `session_start();` in admin/ | none (only `secure_session_start()`) |
| local `function createSlug` in admin/ pages/ | no hits (shared `create_slug()` only) |
| `die(` in admin/ | no hits |
| CSRF field/verify coverage | every POST form has `csrf_field()`, every POST handler has `csrf_verify()` |

## 7. Regression Checklist (manual, for deployment)

1. **Login:** wrong password → `login.php?error=1` (with ~250 ms delay); correct → `dashboard.php` with a **new session cookie ID**.
2. **GET deletes blocked:** direct `GET /admin/delete_video.php?id=1` (and category/album/logout) → redirect, row/session **not** deleted.
3. **POST deletes with valid CSRF:** video/category/album delete works; cascade rows removed; album media files removed only after commit; `?status=deleted` banner shown.
4. **Duplicate slug:** creating/renaming a category (or video/album/tag) to an existing slug → friendly `duplicate` banner, no 500.
5. **Uploads:** valid JPG/PNG/WEBP ≤ 5 MB stored under `uploads/videos|gallery/` with random names; renamed-PHP, oversized, or non-image files rejected with Indonesian error; crafted `existing_thumbnail=../../.env` no longer possible (field removed / DB-sourced + realpath guard).
6. **Album add:** `meta_description` persisted (duplicate-handler regression).
7. **404s:** `/nonexistent`, `/nonton/unknown`, `/kategori/unknown`, `/album/unknown`, `/tag/unknown` → styled 404 page with nav/footer and search box.
8. **Search:** queries ≥ 4 chars use FULLTEXT (verify against live MariaDB — the `quote()` inline avoids error 1210), short queries fall back to LIKE; pagination intact.
9. **Front-end regressions:** watch page related videos, category/tag/album pages, home, sitemap unchanged; header runs the category query once per page.
10. **Logout:** POST form destroys session; stale GET does not.

## 8. Rollback

Phase 3 touched only PHP files + `AGENTS.md`; rollback = `git checkout` of the modified paths (18 PHP files + `AGENTS.md`). `uploads/` media contents are gitignored (no VCS recovery for files); `db_layout.sql` and the migration log were not modified.
