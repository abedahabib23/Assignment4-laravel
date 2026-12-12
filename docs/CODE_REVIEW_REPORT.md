# Code Review Report

Scope: the application code touched by F01–F08 and the issues recorded in the earlier audit. Skills used: `laravel-best-practices` (invoked with the Skill tool; Laravel 13/Pest advice was adapted to Laravel 12/PHPUnit) and `laravel-performance`.

## 1. Architecture
Two entry points over one domain: Blade web UI (`routes/web.php`, session guard) and JSON API (`routes/api.php`, JWT guard). Controllers are separate implementations of similar logic with different authorization (documented in `CLAUDE.md`).

## 2. Confirmed functional defects (fixed)

| ID | Original ref (severity) | File:line (original) | Problem and root cause | Fix | Commit |
|---|---|---|---|---|---|
| F01 | B04, P04 (Medium) | `Web/TaskController.php:60-68` | Pending counter always 0: one Query Builder reused, so conditions accumulated | One aggregate query | `e02c28f` |
| F02 | B01 (High) | `API/TaskController.php:156-177` | `store()` did not return the `DB::transaction()` result, so HTTP 200 with an empty body | `return DB::transaction(...)` | `b22daf7` |
| F07 | B05 (Medium) | `API/TaskController.php:76`, `Task.php:76` | `?tags=1,2` (the documented form) hit a `?array` type: 500 | `TaskFilterRequest` normalizes and validates | `3a89204` |
| F08 | B07 (Medium) | `Requests/TaskRequest.php:26` | `title` was `sometimes` for create too: 500 NOT NULL error | `required` on POST, `sometimes\|required` on update | `30c4f9b` |

Performance-related fixes (F03–F06) are in [PERFORMANCE_REPORT.md](PERFORMANCE_REPORT.md).

## 3. Observations (confirmed in code, not fixed)
- **DRY:** web and API controllers duplicate task logic, with different authorization.
- **Controller responsibilities:** controllers still hold query and statistics logic (the fixes kept it in place on purpose; moving it to services or actions would be a refactor outside the task). `Web\TaskController@store` validates inline while the API uses a Form Request.
- **Dead or wrong data:** views and dashboards read `priority` and `due_date`, which do not exist as columns, so those sections are always empty.
- **Admin dashboard:** "average completion time" is negative (Carbon's `diffInDays` is signed); preserved as it was. The admin dashboard counts only the admin's own tasks.
- **Policy bug:** enum compared with a string in `TaskPolicy` (see [SECURITY_REPORT.md](SECURITY_REPORT.md)).
- **API list:** invalid `sort_order` gives 500 and `per_page` is unbounded (original finding F22).

These are *confirmed defects or limitations*; SOLID/Clean-Code remarks (e.g. fat controllers, mixed responsibilities) are *recommendations* and none was applied.

## 4. Changes that need attention in review
- `GET /api/notes` now eager-loads `task.tags` and `task.notes` explicitly to keep its JSON unchanged after the global scope was removed.
- The admin dashboard no longer queries `customers` (the view never used it).
- `Web\TaskController@index` no longer loads `notes` (the view does not show them).

## 5. False positives and corrections
The earlier validation recorded 1 false positive among 62 unique non-security findings; its details are not stored in this repository and are not reproduced here. In this phase no new false positive was found.

## 6. Recommendations (not implemented)
Extract dashboard statistics into a small query/service class; use Form Requests everywhere; add the missing columns or remove the dead UI; add authorization tests; fix the policy enum comparison.
