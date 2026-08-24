# Phase 1 Execution Report — Sanitization, Environment & Security Setup

> Execution date: 2026-08-24 · Executor: Reasonix · Plan: `./reports/audits/03_phase1_pre_refactor_audit.md`
> Report path: `./reports/audits/04_phase1_execution_report.md`
> Status: **COMPLETE** — all 8 steps executed; no application behavior changes beyond the intended refactor (public contracts `$conn` / `BASE_URL` preserved).

---

## 1. Summary

Phase 1 is fully executed: a dependency-free PHP 8 environment loader (`includes/env.php`) and local `.env`/`.env.example` were added; `includes/config.php` and `includes/db.php` were refactored to be environment-driven with production-safe error handling; `uploads/` was hardened against script execution and directory listing; Git was initialized with a `.gitignore` that keeps credentials and junk out of the repo; and all stale debug/sensitive files were deleted.

---

## 2. Files Created (8)

| # | Path | Purpose |
|---|---|---|
| C1 | `includes/env.php` | Pure-PHP-8 `.env` loader (`env_load(string $dir): void`) + `env(string $key, string $default = ''): string` helper. Real `getenv()` values are never overridden; `#` comments, blank lines, and quoted values handled. |
| C2 | `.env.example` | Tracked template: `APP_ENV=production`, `BASE_URL=http://layout.test`, `DB_HOST=localhost`, `DB_NAME=db_layout`, `DB_USER=root`, `DB_PASS=root`, `DB_CHARSET=utf8mb4`. |
| C3 | `.env` | Local development settings (`APP_ENV=development`, dev DB credentials). **Ignored by git — never committed.** |
| C4 | `uploads/.htaccess` | `Options -Indexes` + `IndexIgnore *`; dotfile deny (`<FilesMatch "^\.">`); script-execution deny incl. multi-suffix bypass (`\.(php\|php3\|php4\|php5\|php7\|phtml\|phar\|pl\|py\|cgi\|asp\|aspx\|jsp\|sh\|exe\|bat\|cmd)(\..*)?$`); `RemoveHandler`/`RemoveType` + `php_flag engine off` inside `<IfModule mod_php.c>`. |
| C5 | `uploads/gallery/.gitkeep` | Empty placeholder so the media dir stays tracked while its contents are ignored. |
| C6 | `uploads/videos/.gitkeep` | Empty placeholder (same purpose). |
| C7 | `.gitignore` | Root ignore rules (see §5). Created **before** staging so credentials/junk never enter the index. |
| C8 | `reports/audits/04_phase1_execution_report.md` | This report. |

## 3. Files Modified (2)

| # | Path | Change |
|---|---|---|
| M1 | `includes/config.php` | Now bootstraps `includes/env.php`; error display gated on `env('APP_ENV', 'production') === 'development'`; `log_errors=1` in production; `define('BASE_URL', rtrim(env('BASE_URL', 'http://layout.test'), '/'))` — constant name and all 12 consumers unchanged. |
| M2 | `includes/db.php` | Credentials from `env()` (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_CHARSET`); `charset=utf8mb4` moved into the DSN; `$conn` created with `ERRMODE_EXCEPTION`, `EMULATE_PREPARES => false`, `DEFAULT_FETCH_MODE => FETCH_ASSOC`; on failure: detailed `error_log()` + generic 500 message in production, detailed message only in development. `$conn` naming and all 14 consumers unchanged. |

## 4. Files Deleted (5)

| # | Path | Reason |
|---|---|---|
| D1 | `cek_login.php` | Exposed plaintext `password123`, admin bcrypt hash + full row dump (`print_r($admin)`); no auth guard; stale (hash `$2y$10$…` ≠ live `$2a$12$…`); zero code references. |
| D2 | `cek_final.php` | Exposed live DB admin hash + plaintext `password123` + `password_verify` oracle; no auth guard; stale; zero code references. |
| D3 | `allcode.html` | 86,941-byte static dump of ~215 PHP sources (full admin logic + credential material); served directly to any visitor. |
| D4 | `.DS_Store` (root) | macOS junk. |
| D5 | `uploads/.DS_Store` | macOS junk inside media dir. |

Deletion safety verified: `grep -rn "cek_login\|cek_final\|allcode"` finds matches **only** in documentation/reports (historical references) — zero matches in PHP source or `.htaccess`.

## 5. Git Initialization & Ignore Verification

- `git init` executed — empty repo initialized (branch `master`, default).
- `.gitignore` rules: `.env`, `.env.*`, `!.env.example`; `.DS_Store`, `Thumbs.db`, `Desktop.ini`; `*.log`, `backups/`, `*.sql.gz`, `db_layout.sql.local`; `.idea/`, `.vscode/`, `*.swp`, `*.swo`; `/uploads/gallery/*`, `/uploads/videos/*` with `!/uploads/gallery/.gitkeep`, `!/uploads/videos/.gitkeep`, `!/uploads/.htaccess`; `.reasonix/`.
- **Confirmation: `git status` does NOT track `.env` or `.DS_Store`.** Verified two ways:
  - `git status --short` → `.env` and `.DS_Store` are absent (they never appear).
  - `git status --short --ignored` → shows `!! .env`, and `git check-ignore -v .env .DS_Store uploads/.DS_Store` resolves both to `.gitignore` rules (lines 2 and 7).
  - `.env.example` remains **trackable** (`?? .env.example` in `git status`), as intended.
- Uploads media contents are ignored (`!! uploads/gallery/…`), while `.gitkeep` placeholders and `uploads/.htaccess` remain trackable.
- Initial commit not created — not part of the task scope; ready for a follow-up `git add`/commit once reviewed.

## 6. Linter Results (all pass)

| File | `php -l` result |
|---|---|
| `includes/env.php` | `No syntax errors detected` |
| `includes/config.php` | `No syntax errors detected` |
| `includes/db.php` | `No syntax errors detected` |
| Full sweep (all `includes/*.php`, root `*.php`, `pages/*.php`, `admin/*.php`) | No failures |

## 7. Functional Verification

- Loader: `env_load()` reads `.env` (APP_ENV=development, BASE_URL, DB_NAME, DB_PASS); `env('UNSET_VAR', 'fallback-default')` → `fallback-default`.
- Dev mode (`APP_ENV=development` in `.env`): `display_errors=1`, `log_errors=1`, `BASE_URL=http://layout.test` — confirmed at runtime.
- Prod mode (real env `APP_ENV=production` wins over `.env`): `display_errors=0`, `display_startup_errors=0`, `log_errors=1` — confirmed at runtime; proves the "real environment never overridden" design.
- DB connection itself not exercised here (no MySQL server guaranteed in this environment); code path is `php -l`-clean and contract-compatible with all 14 existing `$conn` consumers.

## 8. Residual Items / Follow-ups (out of scope for this execution)

1. **D1 from audit 03** — `db_layout.sql` still contains the live admin hash (`$2a$12$…`). The admin password should be rotated post-deploy; optionally sanitize the dump in a later phase.
2. **Initial git commit** — create it in a follow-up step (nothing staged yet).
3. **`AGENTS.md`** — lines describing the now-deleted debug files (`cek_login.php`, `cek_final.php`, `allcode.html`) are historical; optional doc refresh later.
4. `reports/` is currently untracked; decide whether to commit audit/execution reports (recommended: yes, they contain no secrets).

---

*End of report. All changes limited to Phase 1 scope; public contracts (`$conn`, `BASE_URL`) preserved; `.env` never committed.*
