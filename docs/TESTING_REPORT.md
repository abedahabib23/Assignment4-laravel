# Testing Report

## 1. Starting point
Only the two default `ExampleTest` files and one `UserFactory` existed. Skill used: `laravel-testing` (invoked with the Skill tool). Its examples target Pest and Laravel 13; this project uses **PHPUnit 11.5 on Laravel 12.28**, so classes, `#[DataProvider]` attributes and `RefreshDatabase` were used (no Pest).

## 2. Safe test setup
`phpunit.xml`: in-memory SQLite, array cache/session/mail, sync queue, Telescope off. `tests/TestCase.php` (commit `b1a173d`) additionally checks before **every** test that the database is SQLite and in-memory (`PRAGMA database_list` shows no file), that mail is `array`, and forces the `null` broadcaster. Data is synthetic (`tests/Concerns/CreatesTestData.php`). No config cache exists. Development database before and after the final run: 331,776 bytes, same modification time.

## 3. Final result (full suite, default and reverse order)
**92 tests, 331 assertions, 0 failures, 0 errors, 0 skipped** (default and reverse order, run after F09; about 8 s). Before F09 the result was **75 tests, 292 assertions**, and the run time below belongs to that earlier run: run time 12–14 s on quiet runs and 77 s on one run while the machine was busy.
Code coverage percentage: **not measured** (no Xdebug or PCOV installed).

To check that the tests really catch the original defects, the same 75 tests were run against the **original application code** (a temporary checkout of commit `0e37b5d` with the new `tests/` copied in, synthetic JWT secret): **38 of 75 failed**, as expected.

## 4. Tests by file (90 new tests)

| File | Issue | Tests | Expected | Before fix | After fix | Status |
|---|---|---|---|---|---|---|
| `tests/Feature/TaskStatisticsTest.php` | F01 | 8 | Correct total/completed/pending/rate for mixed, all-done, all-pending, empty, teacher, admin; one aggregate query | 6 failed | 8 pass | PASS |
| `tests/Feature/Api/TaskCreateResponseTest.php` | F02 | 3 | HTTP 201 and JSON; saved once; empty tags | 3 failed (200, empty body) | 3 pass | PASS |
| `tests/Feature/TaskEagerLoadingTest.php` | F03 | 10 | No implicit relation loading; web/API/notes responses keep their content; no N+1 | 1 failed (3 statements); 9 contract guards passed | 10 pass | PASS |
| `tests/Feature/CustomerDashboardTest.php` | F04 | 6 | Same numbers and lists; at most 5 models hydrated; query count independent of rows | 1 failed (150 hydrated) | 6 pass | PASS |
| `tests/Feature/ForeignKeyIndexesTest.php` | F05 | 10 | `SEARCH` instead of `SCAN` for 9 lookups; no duplicate index | 9 failed | 10 pass | PASS |
| `tests/Feature/ForeignKeyIndexesMigrationTest.php` | F05 | 1 | Migration rolls back and applies again | 1 failed | 1 pass | PASS |
| `tests/Feature/AdminDashboardTest.php` | F06 | 8 | Hand-computed statistics, timeline, top tags unchanged; no models hydrated; non-admins forbidden | 1 failed (125 hydrated); 7 characterization tests passed | 8 pass | PASS |
| `tests/Feature/Api/TaskTagFilterTest.php` | F07 | 14 | CSV and array filter work; empty = no filter; bad input = 422 | 13 failed (500 TypeError) | 14 pass | PASS |
| `tests/Feature/Api/TaskTitleValidationTest.php` | F08 | 13 | Missing/blank/invalid/too long title = 422; 255 chars OK; partial update keeps title | 3 failed (500 missing title; 2 more only because F02 was not fixed yet) | 13 pass | PASS |
| `tests/Feature/Security/DevelopmentRoutesTest.php` | F09 | 17 | `/test-mail` and the three `/api/test-pusher-*` routes carry the local-only guard; 404 in production, staging and testing with nothing sent and no configuration in the body; the guard passes in `local` | 8 of the first 13 failed (routes reachable); 5 of 17 fail without the second commit | 17 pass | PASS |

(The "before" column of the final original-code run: AdminDashboard 1/8, TaskCreate 3/3, TagFilter 13/14, TitleValidation 3/13, CustomerDashboard 1/6, ForeignKeyIndexesMigration 1/1, ForeignKeyIndexes 9/10, TaskEagerLoading 1/10, TaskStatistics 6/8 failed = 38.)

Every individual test name, with its issue, expected result, before and after outcome: [reports/regression-tests.md](../reports/regression-tests.md).

## 5. Remaining gaps
- No automated test covers authorization (the documented limitations in `docs/FEATURES.md` are untested), notifications/broadcasting, PDF/Excel export, or the Blade pages beyond the ones touched.
- Many characterization tests pass before and after (by design: they guard behaviour that must not change); only the tests listed as "failed" prove a defect.
- Tests use SQLite only; MySQL was not exercised.
- No browser or JavaScript tests.

## 6. Run the tests safely
```powershell
php vendor/bin/phpunit                       # or: composer test
php vendor/bin/phpunit --filter=TaskTagFilterTest
```
Never point `DB_DATABASE` at the development database for tests; the base test case stops the run if the database is not in-memory SQLite.
