# Validated fixes (F01-F08)

Branch `assignment/optimization`, baseline commit `0e37b5d` (original application commit `19e773a`).
Every fix has its own commit, written test-first: the regression test was run on the original code
(recording the failure), then the smallest correction was applied and the test was run again.

All verification ran on disposable in-memory SQLite (PHPUnit 11, `Tests\TestCase` asserts this before
every test and forces the `null` broadcaster and the `array` mailer). The development database was
never opened or migrated. No timing benchmark was executed: the official AFTER benchmark is a later
phase, so this document makes no response-time or memory-in-MB claims. Evidence below is behavioural
(counts of queries / hydrated models, query plans, HTTP status).

## Summary table

| Issue ID | Original Finding | Root Cause | Files Changed | Solution | Before Evidence | After Evidence | Tests | Git Commit SHA | Status |
|---|---|---|---|---|---|---|---|---|---|
| F01 | B04, P04 | One Query Builder reused for total, completed and pending, so `where` clauses accumulated (`is_completed = 1 and is_completed = 0`) | `app/Http/Controllers/Web/TaskController.php` | One aggregate query (`COUNT(*)`, `SUM(CASE ...)`) over the same role scope; pending = total - completed | Pending shown 0 for mixed data (6 of 8 tests failed); 4 `count(*)` statements on `tasks` | Total/completed/pending/rate correct for mixed, all-completed, all-pending, empty, teacher scope, admin scope; 2 aggregate statements (pagination + statistics) | `TaskStatisticsTest` (8) | `e02c28f` | Fixed |
| F02 | B01 | `DB::transaction()` result was not returned from `store()` | `app/Http/Controllers/API/TaskController.php` | `return DB::transaction(...)`; transaction, event and JSON body unchanged | HTTP 200, empty body, task persisted (3 of 3 tests failed) | HTTP 201 with `{id, title, tags}`, task stored exactly once, `TaskCreated` dispatched once | `TaskCreateResponseTest` (3) | `b22daf7` | Fixed |
| F03 | P01, D08 | Global scope `withRelations` eager-loaded `tags` and `notes` on every `Task` query | `app/Models/Task.php`, `Web/TaskController.php`, `API/TaskController.php`, `API/NoteController.php`, `Web/AdminController.php` | Scope removed; relations requested explicitly where rendered: web index `with('tags')`, API list `with(['tags','notes'])`, notes API `with(['task.tags','task.notes'])`, admin dashboard `with('tags')` (later removed by F06), edit page `loadMissing('tags')` | `Task::query()->get()` ran 3 statements (tasks, tags, notes) | 1 statement; JSON contracts of task list/show/update/restore and notes list unchanged; query counts do not grow with row count (no N+1) on web index, API list, admin dashboard | `TaskEagerLoadingTest` (10) | `4c14c27` | Fixed |
| F04 | P02 | Dashboard hydrated every task of the user and filtered in PHP | `app/Http/Controllers/Web/UserDashboardController.php` | One aggregate query for statistics; recent activity via `ORDER BY updated_at DESC, id LIMIT 5` with only needed columns; no queries on missing `due_date`/`priority` | 150 `Task` models hydrated for a 150-task user, only 5 shown | At most 5 `Task` models, 0 notes, 0 tags; statistics, recent activity, assigned tasks unchanged; query count independent of row count | `CustomerDashboardTest` (6) | `fe3ad63` | Fixed |
| F05 | D01, D04 | SQLite does not index FOREIGN KEY columns | new `database/migrations/2026_12_12_120000_add_foreign_key_indexes.php` | Nine single-column indexes (see below), reversible `down()`, no existing migration touched | `EXPLAIN QUERY PLAN` = `SCAN` for all 9 lookups (10 of 11 tests failed) | `SEARCH ... USING INDEX` for all 9; rollback removes, re-apply restores | `ForeignKeyIndexesTest` (10), `ForeignKeyIndexesMigrationTest` (1) | `5f5443e` | Fixed (migration not applied to the development database) |
| F06 | P03, D09 | Admin dashboard loaded the admin's tasks and re-filtered the collection for every statistic and each of 30 timeline days | `app/Http/Controllers/Web/AdminController.php` | One aggregate query (totals + completed-today), one grouped query for the 30-day timeline, one grouped join for top tags, a two-column projection for the average; unused `customers` query and priority helper removed | 125 `Task` models hydrated for 125 tasks; no SQL aggregation | 0 `Task`/`Tag` models hydrated; at most 6 statements regardless of rows; hand-derived reference dataset gives identical output (7 characterization tests passed on both versions) | `AdminDashboardTest` (8) | `4c0e4c3` | Fixed |
| F07 | B05 | `scopeWithTags(?array)` received the documented comma-separated string | `app/Http/Controllers/API/TaskController.php`, new `app/Http/Requests/TaskFilterRequest.php` | Request normalizes `tags` (CSV, spaces, array form, empty items) and validates `tags.*` as integer >= 1; controller passes validated IDs | HTTP 500 `TypeError` for every string form (13 of 14 tests failed; only the array form worked) | CSV and array forms filter identically (any-of semantics), empty filter = no filter, invalid input = HTTP 422 | `TaskTagFilterTest` (14) | `3a89204` | Fixed |
| F08 | B07 | `title` was `sometimes` for both create and update | `app/Http/Requests/TaskRequest.php` | POST: `required\|string\|max:255`; PUT/PATCH: `sometimes\|required\|string\|max:255` | Missing title on create: HTTP 500 NOT NULL violation (1 of 13 tests failed; `''`, null, array, int, 256 chars were already 422) | Missing/blank/invalid title: 422 and no row; 255 chars accepted; partial updates without title keep the title | `TaskTitleValidationTest` (13) | `30c4f9b` | Fixed |

Preparation commit: `b1a173d` adds the test isolation guard (`tests/TestCase.php`).

## F05 index details

| Table.column | Lookup that needs it | EXPLAIN before | EXPLAIN after |
|---|---|---|---|
| `tasks.user_id` | dashboards, task lists, ownership scope | `SCAN tasks` | `SEARCH tasks USING INDEX tasks_user_id_index (user_id=?)` |
| `notes.task_id` | eager load, cascade | `SCAN notes` | `SEARCH notes USING INDEX notes_task_id_index (task_id=?)` |
| `task_user.task_id` | `assignees()` | `SCAN task_user` | `SEARCH task_user USING INDEX task_user_task_id_index (task_id=?)` |
| `task_user.user_id` | `assignedTasks()` | `SCAN task_user` | `SEARCH task_user USING INDEX task_user_user_id_index (user_id=?)` |
| `role_user.user_id` | `User::roles()` | `SCAN role_user` | `SEARCH role_user USING INDEX role_user_user_id_index (user_id=?)` |
| `role_user.role_id` | `Role::users()`, cascade | `SCAN role_user` | `SEARCH role_user USING INDEX role_user_role_id_index (role_id=?)` |
| `permission_role.role_id` | `Role::permissions()` | `SCAN permission_role` | `SEARCH permission_role USING INDEX permission_role_role_id_index (role_id=?)` |
| `permission_role.permission_id` | `Permission::roles()`, cascade | `SCAN permission_role` | `SEARCH permission_role USING INDEX permission_role_permission_id_index (permission_id=?)` |
| `tag_task.tag_id` | `Tag::tasks()`, tag filter, cascade | `SCAN tag_task` | `SEARCH tag_task USING INDEX tag_task_tag_id_index (tag_id=?)` |

Not added: `tag_task.task_id` (already the leading column of the composite primary key). No composite or
`deleted_at` indexes (a different finding, out of scope). Plans were captured with a script on a
disposable SQLite file after verifying through `PRAGMA database_list` that it was the temporary file:
18 migrations applied, last one rolled back (17), plans recorded, re-applied (18), plans recorded.

To use the indexes in a real environment run `php artisan migrate` there; this was deliberately not
done on the development database.

## Skills used

Skills invoked through the Skill tool in this phase: `laravel-testing` (test infrastructure and F01),
`laravel-database-optimization` (F01), `laravel-best-practices` (F02) and `laravel-performance` (F03).
For F04-F08 I applied the guidance already loaded in the session and did not invoke a skill again per
issue. Recommendations specific to Laravel 13, Pest, Redis, Octane, Horizon or Pulse were not applied.

## Behaviour deliberately preserved (not fixed here)

- Dashboards: `due_date` and `priority` do not exist as columns, so overdue is always 0, the priority
  chart is all zeros and every task counts in the "medium" completion bucket. This is kept exactly, as
  constants with comments, instead of querying missing columns.
- Admin "average completion time" is computed as before, including its sign: `updated_at->diffInDays(created_at)`
  is negative in Carbon 3, so the card shows a negative number. This looks like a defect of its own and
  is reported, not changed (the task was to keep the statistic's meaning).
- Admin dashboard scope is still the admin's own tasks only.
- `GET /api/notes` still embeds `task.tags` and `task.notes` (now loaded explicitly) to keep the response contract.
- `Web\TaskController@index` no longer loads `notes` (the view never used them).
- The admin dashboard no longer loads `$customers`: the view never referenced it.

## Limitations

- No official AFTER benchmark was run; improvement in milliseconds or MB is unmeasured.
- F06 still reads two timestamp columns of the completed tasks to reproduce the average exactly in a
  database-independent way; it does not hydrate models, but it is O(completed tasks) in rows.
- F06 top-tag ties are ordered by first use (lowest task id, then tag id), which emulates the previous
  encounter order but is not guaranteed identical for every tie in every database.
- The dataset in the tests is small; large-data effects (F05 especially) are visible in plans, not timings.
- Only SQLite was exercised (the Dockerfile uses MySQL); the SQL used is standard (`COUNT`, `SUM(CASE)`, `DATE()`, joins).
- Vite assets are bypassed in tests with `withoutVite()`.
- The baseline commit `0e37b5d` also contains `.claude/` (skills) committed by the user; it was not touched.
- The branch `assignment/optimization` did not exist and was created from `0e37b5d`.
