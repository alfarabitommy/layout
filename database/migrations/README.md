# Phase 2 — Database Migrations (`database/migrations/`)

Structured, versioned SQL migrations for the Phase 2 schema-integrity work
(see `reports/audits/05_phase2_pre_migration_audit.md` for the full audit and
rationale).

## Migration order

Apply **strictly in order**. Each file is one atomic logical step:

| # | File | Purpose |
|---|---|---|
| 001 | `001_phase2_preflight.sql` | Read-only verification: orphans, duplicate slugs, baseline counts. Must pass before continuing. |
| 002 | `002_phase2_cleanup.sql` | Guardrail deletes for dangling rows; **R1 (approved)** removal of non-adult placeholder videos IDs 2–29 with their tag relationships; drops dead column `photos.caption`. |
| 003 | `003_phase2_indexes.sql` | B-tree indexes (`video_categories.category_id`, `video_tags.tag_id`, `categories.name`) + `FULLTEXT (title, meta_description)` on `videos`. |
| 004 | `004_phase2_constraints.sql` | `UNIQUE categories.slug` + 5 `FOREIGN KEY ... ON DELETE CASCADE` constraints. |
| 005 | `005_phase2_rollback.sql` | **Manual rollback only** — never auto-run. |

## CLI execution (recommended)

Requires PHP 8+ with `pdo_mysql` and a reachable DB configured in `.env`
(`includes/db.php` is reused — no credentials in this folder).

```bash
# from the project root:
php database/migrations/run_migration.php            # apply all pending (001-004)
php database/migrations/run_migration.php --status   # show applied/pending state
php database/migrations/run_migration.php --dry-run  # preview statements, change nothing
php database/migrations/run_migration.php --only=002 # apply a single migration
php database/migrations/run_migration.php --force    # re-run already-applied files
```

Notes:

- The runner records each successfully applied file in the `migration_log`
  table (created automatically on first run) and skips already-applied files —
  re-running is safe.
- **`--dry-run` and `--status` are read-only**; they never create `migration_log`.
- Output goes to stdout (`[RUN]`, `[OK]`, `[SKIP]`, `[DONE]`); errors go to
  stderr (`[ERROR]`, `[WARN]`). Exit code is `0` on success, `1` on failure or
  unknown flags.
- If a file fails mid-way it is **not** logged; the DB may be partially
  modified (DDL is auto-commit in MariaDB). Resolve the cause, then re-run with
  `--only=<NNN> --force`, or roll back first (see below).
- `005_phase2_rollback.sql` is intentionally skipped by the runner.

## phpMyAdmin manual execution

1. **Backup first**: export `db_layout` (or `mysqldump -u root -p db_layout > backup.sql`).
2. Open the SQL tab in phpMyAdmin (database `db_layout` selected).
3. Paste and run the files **one at a time, in order** (separate tabs/runs are
   recommended so each step's result is inspectable):
   `001` → `002` → `003` → `004`.
4. Check the preflight output: every `*_orphan_*`, `dup_*` and
   `photos_non_null_caption` row must be `0`, and `placeholder_videos_2_29`
   must be `28`, before proceeding.
5. After `004`, verify with the queries below.

### Post-migration verification

```sql
SELECT table_name, constraint_name, delete_rule
FROM information_schema.referential_constraints
WHERE constraint_schema = DATABASE()
  AND table_name IN ('video_categories','video_tags','photos');

SELECT table_name, index_name, index_type
FROM information_schema.statistics
WHERE table_schema = DATABASE()
  AND index_name IN ('idx_vc_category_id','idx_vt_tag_id',
                     'idx_categories_name','ft_videos_title_meta','slug');

SELECT 'videos' t, COUNT(*) FROM videos
UNION ALL SELECT 'video_categories', COUNT(*) FROM video_categories
UNION ALL SELECT 'video_tags', COUNT(*) FROM video_tags
UNION ALL SELECT 'photos', COUNT(*) FROM photos;
```

Expected post-migration state:

| Table | Rows | Notes |
|---|---|---|
| `videos` | **36** | 64 − 28 placeholders |
| `video_tags` | **227** | 339 − 112 placeholder rows |
| `video_categories` | 39 | unchanged |
| `photos` | 247 | unchanged, 3 columns (`caption` dropped) |
| `categories` / `tags` / `photo_albums` / `admins` | 4 / 62 / 26 / 1 | unchanged |

## Rollback

Rollback is a **manual, deliberate action**:

1. Run `005_phase2_rollback.sql` (phpMyAdmin SQL tab, or pipe to the DB CLI).
2. **R1 (deleted videos 2–29) is not reversible by SQL** — restore those rows
   (28 videos + 112 `video_tags` rows) from the backup taken before execution
   if full restoration is required.
3. Re-running the forward migration afterwards starts cleanly from `001`.

> The runner's `migration_log` table is metadata only; rollback does not drop
> it. Remove it with `DROP TABLE IF EXISTS migration_log;` only if you no
> longer want run history.
