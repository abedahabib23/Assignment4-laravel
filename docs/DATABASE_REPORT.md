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

What was done for PostgreSQL, by **code review, not by running it**:
- Found and fixed one real incompatibility in my own fixes (commit `9fda548`): `is_completed` is a `boolean` column, and PostgreSQL rejects `is_completed = 1` (`boolean = integer`) while SQLite accepts it. Three controllers (`Web/TaskController`, `Web/UserDashboardController`, `Web/AdminController`) now pass the value as a binding. The PHPUnit suite still passes on SQLite (75 tests).
- Reviewed the other raw SQL: `COUNT`, `SUM(CASE ...)`, `DATE(created_at)` with `GROUP BY DATE(created_at)`, and the top-tags join with `GROUP BY tags.id, tags.name` are valid PostgreSQL.
- PostgreSQL, like SQLite, does **not** create indexes for foreign keys automatically, so the F05 migration is expected to matter there too (InnoDB/MySQL does create them, so it may duplicate indexes on MySQL).

**Not done yet (status: unverified on PostgreSQL):** running the migrations, loading pages, `EXPLAIN (ANALYZE)` before and after the F05 indexes, and a benchmark. Until that is run, no PostgreSQL result is claimed in this report. To produce the evidence:
```powershell
php artisan migrate --seed
```
then open `/dashboard`, `/admin/dashboard` and `/tasks`, and in `psql` run for example `EXPLAIN (ANALYZE, BUFFERS) SELECT * FROM notes WHERE task_id = 1;` with and without the migration `2026_12_12_120000_add_foreign_key_indexes.php`.

## 7. Remaining limitations and recommendations
- No composite or `deleted_at` indexes were added (benefit not measured).
- `tasks` still has no `priority` or `due_date` columns (finding F13), so those dashboard sections stay empty.
- The seeder and RBAC tables are inconsistent with the `users.role` column (documented in `docs/FEATURES.md`).
- Recommendation: run the PostgreSQL checks in section 6, and test the migration and the new query shapes on MySQL, with realistic data volume before production.
