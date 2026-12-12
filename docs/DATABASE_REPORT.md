# Database Report

## 1. Environment
SQLite 3.53.4 (default in `.env.example`), 18 migrations after this work (17 original + 1 new). The Dockerfile uses MySQL 8 and a local PostgreSQL 18 is available; neither was used for measurements (see section 6). Skill used: `laravel-database-optimization` (invoked with the Skill tool).

Main tables: `users` (`role` enum column), `tasks` (soft deletes), `notes`, `tags`, `tag_task`, `task_user` (pivot `status`), `roles`, `permissions`, `role_user`, `permission_role`, `notifications`.

## 2. Relationships
`Task` belongs to `User` (owner, `user_id`); `Task` ↔ `User` assignees through `task_user`; `Task` ↔ `Tag` through `tag_task`; `Task` has many `Note`; `User` ↔ `Role` through `role_user`; `Role` ↔ `Permission` through `permission_role` (the RBAC tables are not used by any access check; the `users.role` column is).

## 3. Original findings and fixes

| ID | Finding | Evidence before | Fix | Evidence after | Commit |
|---|---|---|---|---|---|
| F03 (P01, D08) | Global scope loaded `tags` and `notes` on every `Task` query | `Task::query()->get()` ran **3** statements | Scope removed, explicit `with()` | **1** statement; customer dashboard 11 → 8, tasks page 10 → 7 queries | `4c14c27` |
| F01 (B04, P04) | Query Builder condition accumulation: one builder reused for 3 counts, third query had `is_completed = 1 AND is_completed = 0` | Pending always 0 (DB: 610) | One aggregate query with `SUM(CASE ...)`; pending = total − completed | Pending 610 in all 35 benchmark requests | `e02c28f` |
| F05 (D01, D04) | No indexes on foreign key columns (SQLite does not create them) | 9 of 9 lookups were `SCAN` | Migration `2026_12_12_120000_add_foreign_key_indexes.php` | 9 of 9 are `SEARCH ... USING INDEX` | `5f5443e` |
| F06 (P03, D09) | Statistics computed in PHP | 125 tasks hydrated, 0 aggregate statements | SQL aggregation, grouped timeline and top tags | 0 models hydrated, at most 6 statements for any row count | `4c0e4c3` |

## 4. EXPLAIN QUERY PLAN (SQLite 3.53.4)
Captured with a script on a disposable SQLite file (engine file verified with `PRAGMA database_list`): 18 migrations applied, last one rolled back (17), plans recorded, re-applied (18), plans recorded again.

| Lookup | Before | After |
|---|---|---|
| `tasks.user_id` | `SCAN tasks` | `SEARCH tasks USING INDEX tasks_user_id_index (user_id=?)` |
| `notes.task_id` | `SCAN notes` | `SEARCH notes USING INDEX notes_task_id_index (task_id=?)` |
| `task_user.task_id` / `user_id` | `SCAN task_user` | `SEARCH ... task_user_task_id_index` / `task_user_user_id_index` |
| `role_user.user_id` / `role_id` | `SCAN role_user` | `SEARCH ... role_user_user_id_index` / `role_user_role_id_index` |
| `permission_role.role_id` / `permission_id` | `SCAN permission_role` | `SEARCH ... permission_role_role_id_index` / `permission_role_permission_id_index` |
| `tag_task.tag_id` | `SCAN tag_task` | `SEARCH tag_task USING INDEX tag_task_tag_id_index (tag_id=?)` |

`tag_task.task_id` was not indexed on purpose: it already leads the composite primary key. The same checks run as PHPUnit tests (`ForeignKeyIndexesTest`, `ForeignKeyIndexesMigrationTest`, including rollback and re-apply). The migration was **never** applied to the development database; run `php artisan migrate` to use it.

## 5. Before and after query counts (benchmark, per request)

| Endpoint | Before | After |
|---|---|---|
| `GET /dashboard` (customer) | 11 | 8 |
| `GET /admin/dashboard` | 5 | 5 (same count, but now aggregate queries instead of loading all rows) |
| `GET /tasks` | 10 | 7 |

Source: [comparison.md](../benchmarks/comparison.md).

## 6. SQLite, MySQL and PostgreSQL
Everything measured in this project (tests, benchmark, `EXPLAIN QUERY PLAN`) ran on **SQLite only**.

**PostgreSQL (local, version 18, PHP `pdo_pgsql` enabled).** The project is prepared for it: `config/database.php` already has the `pgsql` connection and the settings are in [`.env.pgsql.example`](../.env.pgsql.example) (copy the `DB_*` lines into your own `.env`, create the database, run `php artisan migrate --seed`).

**Verified on PostgreSQL 18.4** (local server, database created by the student, checks run by Claude Code with [`docs/assets/pg-check.php`](assets/pg-check.php)). The script inserts synthetic rows (3960 tasks, 5776 notes, 6016 tag_task) in **one transaction that is rolled back**; row counts were 0 before and 0 after.

| Check | Result on PostgreSQL |
|---|---|
| Migrations (17 original + F05) | 18 applied |
| F05 indexes | 9 of 9 present |
| `GET /dashboard` (customer) | HTTP 200, total 1000 / completed 413 / pending 587, equal to SQL truth |
| `GET /admin/dashboard` | HTTP 200, 800 / 315 / 485, equal to SQL truth |
| `GET /tasks` (teacher) | HTTP 200, 1000 / 393 / **607 pending** (F01 correct) |

`EXPLAIN (ANALYZE)` with and without each index (index dropped inside the transaction, then restored):

| Lookup | With index | Without index |
|---|---|---|
| `notes WHERE task_id = ?` (1 row) | Index Scan, 0.116 ms | Seq Scan, 2.131 ms |
| `tasks WHERE user_id = ?` (40 rows) | Index Scan, 0.290 ms | Seq Scan, 1.820 ms |
| `tag_task WHERE tag_id = ?` (529 rows) | Bitmap Heap Scan, 1.419 ms | Seq Scan, 2.136 ms |

Single runs on a small dataset (timings are indicative only). Query counts from this script are **not** compared with the SQLite benchmark (different harness, session driver and instrumentation), and no PostgreSQL benchmark was run. A fix found by code review is also part of this: `is_completed = 1` in raw SQL was rejected by PostgreSQL's `boolean` type, so it is now a binding (commit `9fda548`).

Not covered on PostgreSQL: the API endpoints (F02, F07, F08), the PHPUnit suite (it always runs on in-memory SQLite by design) and a full 5+30 benchmark.

## 7. Remaining limitations and recommendations
- No composite or `deleted_at` indexes were added (benefit not measured).
- `tasks` still has no `priority` or `due_date` columns (finding F13), so those dashboard sections stay empty.
- The seeder and RBAC tables are inconsistent with the `users.role` column (documented in `docs/FEATURES.md`).
- Recommendation: run the PostgreSQL checks in section 6, and test the migration and the new query shapes on MySQL, with realistic data volume before production.
