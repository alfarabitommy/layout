# Phase 2 Database Migration & Schema Integrity Execution Report — `db_layout`

- **Report #:** 06 (audit trail: `reports/audits/06_phase2_execution_report.md`)
- **Status:** COMPLETED — migration executed and verified against the live database.
- **Date:** 2026-08-24 (server times below)
- **Basis:** `reports/audits/05_phase2_pre_migration_audit.md` (Phase 2 blueprint), `02_database_audit_and_sync.md` (groundwork).
- **Environment:** PHP 8.3.6 (CLI, `pdo_mysql`), live **MariaDB 12.3.2** at `127.0.0.1:3306`, database `db_layout` (8 tables), `.env` `APP_ENV=development`.

---

## 1. Scope & Summary

Executed the full Phase 2 database integrity program:

1. Created structured migration directory `database/migrations/` with 5 numbered SQL scripts, a CLI runner, and documentation.
2. Applied **R1 (approved)**: removed 28 non-adult placeholder videos (IDs 2–29) and their tag relationships.
3. Dropped the dead `photos.caption` column.
4. Added 4 performance/search indexes (3 B-tree + 1 FULLTEXT) and `UNIQUE categories.slug`.
5. Added 5 `FOREIGN KEY ... ON DELETE CASCADE` constraints.
6. Synchronized the root `db_layout.sql` blueprint to the post-migration target state.
7. Verified everything end-to-end against the live DB (preflight → apply → post-checks → cascade functional tests → app-query smoke tests).

**Result:** all migrations applied, 20/20 structural post-checks pass, 11/11 functional tests pass, runner is idempotent, and the regenerated `db_layout.sql` passes 20/20 parse validations.

---

## 2. Generated Assets

| Path | Description |
|---|---|
| `database/migrations/001_phase2_preflight.sql` | Read-only verification: orphan checks, duplicate-slug checks (4 tables), dead-column/R1 scope, baseline entity counts, pre-existing index/FK state. |
| `database/migrations/002_phase2_cleanup.sql` | Guardrail deletes (orphan join/child rows), **R1 active** (delete videos 2–29 + `video_tags`/`video_categories` for those ids), `ALTER TABLE photos DROP COLUMN caption, ALGORITHM=INPLACE, LOCK=NONE`. |
| `database/migrations/003_phase2_indexes.sql` | `idx_vc_category_id` (B-tree), `idx_vt_tag_id` (B-tree), `idx_categories_name` (B-tree), `ft_videos_title_meta` (FULLTEXT) — all `ALGORITHM=INPLACE` (`LOCK=NONE` / `LOCK=SHARED` for FULLTEXT). |
| `database/migrations/004_phase2_constraints.sql` | `UNIQUE categories.slug` + 5 FKs: `fk_vc_video`, `fk_vc_category`, `fk_vt_video`, `fk_vt_tag`, `fk_photos_album` (all `ON DELETE CASCADE`). |
| `database/migrations/005_phase2_rollback.sql` | Manual-only reversal: drop FKs → drop indexes → restore `photos.caption`; documents R1 backup-restore requirement. |
| `database/migrations/run_migration.php` | CLI runner (reuses `includes/db.php`; `--only=00X`, `--dry-run`, `--status`, `--force`; `migration_log` tracking; `php -l` clean). |
| `database/migrations/README.md` | Migration order, CLI + phpMyAdmin instructions, verification queries, rollback steps. |
| `db_layout.sql` (root) | Regenerated blueprint: post-migration schema + data (36 videos, 227 `video_tags` rows, `photos` w/o `caption`, all indexes/FKs). |

---

## 3. Execution Log (live database)

Runner output (`DB_HOST=127.0.0.1 php database/migrations/run_migration.php`):

```
[RUN ] 001_phase2_preflight.sql — 5 statement(s)     -> [OK  ]
[RUN ] 002_phase2_cleanup.sql  — 9 statement(s)      -> [OK  ]
[RUN ] 003_phase2_indexes.sql  — 4 statement(s)      -> [OK  ]
[RUN ] 004_phase2_constraints.sql — 4 statement(s)   -> [OK  ]
[DONE] 3 migration file(s) applied successfully.     (001 was applied on first pass)
```

`--status` (applied timestamps from `migration_log`):

| File | State | Applied |
|---|---|---|
| 001_phase2_preflight.sql | APPLIED | 2026-08-24 23:45:09 |
| 002_phase2_cleanup.sql | APPLIED | 2026-08-24 23:45:54 |
| 003_phase2_indexes.sql | APPLIED | 2026-08-24 23:45:55 |
| 004_phase2_constraints.sql | APPLIED | 2026-08-24 23:45:55 |
| 005_phase2_rollback.sql | MANUAL | never auto-run |

A second runner invocation confirmed idempotency: all files `[SKIP]` (already applied), 0 re-applied.

---

## 4. DDL / DML Modifications Applied

### 4.1 Data changes (002)

| Operation | Rows affected |
|---|---|
| Guardrail `DELETE` orphans in `video_categories` / `video_tags` / `photos` | 0 (preflight confirmed clean) |
| **R1:** `DELETE FROM video_tags WHERE video_id BETWEEN 2 AND 29` | **112** |
| **R1:** `DELETE FROM video_categories WHERE video_id BETWEEN 2 AND 29` | 0 |
| **R1:** `DELETE FROM videos WHERE id BETWEEN 2 AND 29` | **28** |
| `ALTER TABLE photos DROP COLUMN caption, ALGORITHM=INPLACE, LOCK=NONE` | 1 column dropped (was 247/247 NULL) |

### 4.2 Schema changes (003 + 004)

| Object | Type |
|---|---|
| `video_categories.idx_vc_category_id(category_id)` | B-tree index |
| `video_tags.idx_vt_tag_id(tag_id)` | B-tree index |
| `categories.idx_categories_name(name)` | B-tree index |
| `videos.ft_videos_title_meta(title, meta_description)` | FULLTEXT index |
| `categories.slug` | UNIQUE index |
| `fk_vc_video` / `fk_vc_category` | FK `ON DELETE CASCADE` on `video_categories` |
| `fk_vt_video` / `fk_vt_tag` | FK `ON DELETE CASCADE` on `video_tags` |
| `fk_photos_album` | FK `ON DELETE CASCADE` on `photos` |

---

## 5. Post-Migration State (verified live)

### 5.1 Entity & row counts

| Table | Expected | Actual | Status |
|---|---|---|---|
| `videos` | 36 | **36** | ✅ |
| `video_tags` | 227 | **227** | ✅ |
| `video_categories` | 39 | **39** | ✅ |
| `photos` (3 cols, no `caption`) | 247 | **247** | ✅ |
| `categories` / `tags` / `photo_albums` / `admins` | 4 / 62 / 26 / 1 | **4 / 62 / 26 / 1** | ✅ |

### 5.2 Structural checks (information_schema)

- 5 FKs present, all `delete_rule = CASCADE` — **PASS**.
- 4 new indexes + `slug` UNIQUE present; `ft_videos_title_meta` reported as type **FULLTEXT** — **PASS**.
- `photos.caption` no longer exists — **PASS**.
- `categories.slug` UNIQUE enforced (duplicate insert rejected with `PDOException`) — **PASS**.
- No videos with id 2–29 remain — **PASS**.

### 5.3 Functional cascade tests (transactional, rolled back)

| Scenario | Result |
|---|---|
| `DELETE FROM videos` → `video_categories` + `video_tags` rows removed | ✅ cascade works |
| `DELETE FROM tags` → `video_tags` rows removed, video row preserved | ✅ |
| `DELETE FROM categories` → `video_categories` rows removed, video row preserved (matches admin UI promise "kategorinya akan dikosongkan") | ✅ |
| `DELETE FROM photo_albums` → `photos` rows removed | ✅ |

### 5.4 Application-query smoke tests (unchanged PHP queries)

- Category listing (join `video_categories`), tag listing (join `video_tags`), watch page (`slug`), search (`title LIKE`), sitemap — all execute and return rows — **PASS**.
- `EXPLAIN` of the category join reports `key = idx_vc_category_id` — index actually used — **PASS**.
- `SELECT ... MATCH(title, meta_description) AGAINST('bokep' IN NATURAL LANGUAGE MODE)` returns rows — FULLTEXT functional (app switch deferred, see §8).

### 5.5 Linter verification

```
$ php -l database/migrations/run_migration.php
No syntax errors detected in database/migrations/run_migration.php
```

### 5.6 Regenerated blueprint validation

`db_layout.sql` re-parsed and validated (20/20): 36 videos / 227 `video_tags` / 39 `video_categories` / 247 `photos`(3 cols) / 4+62+26+1 unchanged; no ids 2–29 anywhere; all 4 indexes + UNIQUE slug + 5 CASCADE FKs present; `AUTO_INCREMENT` preserved (`videos=67`, `photos=253`).

---

## 6. Issues Found & Resolved During Execution

| # | Issue | Root cause | Resolution |
|---|---|---|---|
| 1 | Runner failed on 001 with `SQLSTATE[HY000] 2014 Cannot execute queries while other unbuffered queries are active` | `PDO::exec()` cannot run `SELECT` statements under `EMULATE_PREPARES=false` (result set stays active) | Runner now drains `SELECT` statements via `$conn->query(...)->fetchAll()`; non-SELECT uses `$conn->exec()` |
| 2 | 002 failed with `1064 syntax error near 'ALGORITHM=INPLACE, LOCK=NONE'` | On this MariaDB build the `ALGORITHM`/`LOCK` clauses must be **comma-separated** from the ALTER action (`DROP COLUMN c, ALGORITHM=...`), not newline-separated | Fixed 002/003/004 to the comma form; validated all statement forms against a throwaway `phase2_syntax_test` database before re-applying |
| 3 | Statement splitter broke on `;` inside `--` comments (e.g. "record these; after 002 …") | Splitter was quote-aware for strings but not comment-aware | `split_sql()` now skips `--` line comments outside strings; unit-tested (comments with `;`, strings with `;`/`,`, backslash escapes) |
| 4 | `includes/db.php` failed to connect | `.env` `DB_HOST=localhost` resolves to the unix socket, which is unavailable in this sandbox | No file changed: ran with `DB_HOST=127.0.0.1` env override (the `env()` loader never overrides system env vars). `.env` untouched |
| 5 | Partial application after 002's DDL failure | DDL is auto-commit in MariaDB; the DML half of 002 had already run | Per README recovery path: restored `photos.caption` to the pre-002 state, then re-ran the runner so 002 executed end-to-end and was logged cleanly |

> Note: the earlier audit report `05` documented the `ALGORITHM=..., LOCK=...` clauses in newline form; that report is kept as a historical record. The executable scripts in `database/migrations/` are the corrected source of truth.

---

## 7. Rollback Path

Documented in `database/migrations/README.md` and `005_phase2_rollback.sql`:

1. Run `005_phase2_rollback.sql` (manual) — drops the 5 FKs, the 4 new indexes, the `categories.slug` UNIQUE, and restores `photos.caption`.
2. **R1 is not SQL-reversible**: restore the 28 placeholder videos (+112 `video_tags` rows) from the pre-migration backup taken before execution.
3. Runner metadata table `migration_log` is optional cleanup (`DROP TABLE IF EXISTS migration_log;`).

---

## 8. Follow-ups (deferred, non-blocking)

1. **Search FULLTEXT adoption (app change):** `pages/search.php` still uses `title LIKE`; the index exists and is verified functional — switch to `MATCH(title, meta_description) AGAINST(...)` in a later phase.
2. **Stale comment:** `admin/delete_category.php` still claims "ON DELETE SET NULL di database kita" — update to reflect `ON DELETE CASCADE` on the join table.
3. **Dead endpoint:** `pages/ajax_related.php` queries non-existent `videos.category_id` — repair or remove.
4. **Blueprint freshness:** `db_layout.sql` was regenerated to the target state; keep it in sync with future schema changes.

---

## Appendix — Verification evidence (commands actually run)

| Command | Result |
|---|---|
| `php -l database/migrations/run_migration.php` | No syntax errors detected |
| `DB_HOST=127.0.0.1 php /tmp/phase2_exec/run_preflight.php` | 0 orphans, 0 dup slugs, 0 non-null captions, 28 placeholders, baseline 64/39/339/247 |
| `DB_HOST=127.0.0.1 php database/migrations/run_migration.php --dry-run` | 22 statements across 4 files, nothing changed |
| `DB_HOST=127.0.0.1 php database/migrations/run_migration.php` | 001→004 `[OK]`; re-run → all `[SKIP]` (idempotent) |
| `DB_HOST=127.0.0.1 php database/migrations/run_migration.php --status` | 4 applied, 0 pending; 005 marked MANUAL |
| `DB_HOST=127.0.0.1 php /tmp/phase2_exec/post_verify.php` | 20/20 PASS |
| `DB_HOST=127.0.0.1 php /tmp/phase2_exec/cascade_test.php` | 11/11 PASS (4 cascades + 5 app queries + EXPLAIN) |
| `DB_HOST=127.0.0.1 php /tmp/phase2_exec/fulltext_test.php` | FULLTEXT `MATCH('bokep')` → 2 rows |
| `python3 /tmp/phase2_exec/validate_dump2.py` | 20/20 PASS on regenerated `db_layout.sql` |
