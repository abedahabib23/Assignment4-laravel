# Improvements Report

## 1. Executive summary
An existing Laravel 12 task-management app was audited, 9 improvements (F01–F08 validated issues, plus the security improvement F09) were done one commit each, and each fix was proven with PHPUnit tests and compared with a benchmark. Result: 92 tests pass (75 after F01–F08, of which 38 fail on the original code; the 17 F09 tests were added later; 8 of the first 13 failed without the first F09 commit), and the customer dashboard is **75.1% faster** (277.086 → 69.07 ms), uses **72.5% less memory** (12.6758 → 3.4868 MB) and **27.3% fewer queries** (11 → 8). The app is **not** declared production-ready (section 18).

## 2. Git references
- Original application commit: `19e773a8b056be1cf1f26bd7e7f7496a17e49024`
- Baseline benchmark commit: `0e37b5d6a433d08c31c5045d18515542cc644cd9`
- Working branch: `assignment/optimization`

## 3. Audit methodology and skills
Read-only audit with four skills in turn (`laravel-performance`, `laravel-database-optimization`, `laravel-best-practices`, `laravel-testing`), then a validation pass with reproducible local evidence on a disposable database. The security skill (`laravel-owasp-security`) was used in the final review only (see [SECURITY_REPORT.md](SECURITY_REPORT.md)). Skills are in `.claude/skills/` ([SKILLS.md](SKILLS.md)). All five were invoked through the Skill tool in the final phase.

## 4. Findings, deduplication, verification
Historical counts (reported earlier, verified here only for internal consistency): raw findings 84 = security 9 + performance 20 + database 18 + best practices 21 + testing 16. The 75 non-security findings were reduced to **62 unique** findings after merging duplicate root causes. Validation outcome: 23 confirmed, 9 partially confirmed, 1 false positive, 26 improvement opportunities, 3 needing further verification (23+9+1+26+3 = 62). The per-finding list for the 54 findings outside F01–F08 and the original security report are not stored in this repository, so they are not reconstructed here. The nine security items are *reported observations*, not nine confirmed vulnerabilities.

Student observation vs automated validation: the student noticed F01 (Pending = 0) by hand; everything else was checked by AI-assisted automated validation (HTTP/SQL/EXPLAIN/PHPUnit). No other personal verification by the student is claimed.

## 5. Prioritization
Selected by impact and effort: correctness defects with a one-line cause first (F01, F02, F07, F08), then the performance issues with the largest measured effect (F03, F04, F06) and the cheap index fix (F05). Security fixes were not selected for F01–F08 (separate, larger change); F09 was added afterwards as one small, focused security fix.

## 6. Consolidated table

| ID | Problem | Severity (original) | Root cause | Solution | Evidence | Commit | Status |
|---|---|---|---|---|---|---|---|
| F01 | Pending counter always 0 (B04, P04) | Medium | Reused Query Builder accumulates `where`s | One aggregate query | Pending 0 → 610 in benchmark; 6/8 tests failed before | `e02c28f` | Resolved |
| F02 | `POST /api/tasks` returns empty 200 (B01) | High | Transaction result not returned | `return DB::transaction(...)` | 3/3 tests failed before (200 vs 201) | `b22daf7` | Resolved |
| F03 | Global eager loading (P01, D08) | High | Global scope loads tags+notes on every query | Scope removed, explicit `with()` | 3 → 1 statements; queries 11→8, 10→7 | `4c14c27` | Resolved |
| F04 | Customer dashboard loads all tasks (P02) | High | `get()` then PHP filters | Aggregate + `LIMIT 5` | 150 → ≤5 models; 12.68 → 3.49 MB | `fe3ad63` | Resolved |
| F05 | No FK indexes (D01, D04) | High / Low | SQLite does not index FKs | Migration with 9 indexes | 9/9 `SCAN` → `SEARCH` | `5f5443e` | Resolved (apply migration; SQLite only) |
| F06 | Admin stats in PHP (P03, D09) | Medium | All rows loaded, loop per day | SQL aggregation | 125 → 0 models; 1312 → 130 ms | `4c0e4c3` | Resolved |
| F07 | `?tags=1,2` gives 500 (B05) | Medium | String passed to `?array` | `TaskFilterRequest` | 13/14 tests failed before | `3a89204` | Resolved |
| F08 | Missing title gives 500 (B07) | Medium | `sometimes` also on create | `required` on POST | missing title 500 → 422 | `30c4f9b` | Resolved |
| F09 | `/test-mail` and the three `/api/test-pusher-*` routes are reachable in every environment (FEATURES L16, L23) | Medium (not assigned by a verified audit; severity is a judgment) | Diagnostic routes registered without an environment condition | New `EnsureLocalEnvironment` middleware: 404 outside `local` | 8 of the first 13 new tests failed without it; 404 and nothing sent/disclosed with it | `66426bb`, `0ac5eb2` | Resolved for these four routes (not authenticated in `local`) |

Per issue, the other required fields (original file and line, expected vs actual behaviour, modified files, regression test, after behaviour) are in [reports/fixes.md](../reports/fixes.md), [CODE_REVIEW_REPORT.md](CODE_REVIEW_REPORT.md) (F01, F02, F07, F08 with original file:line) and [PERFORMANCE_REPORT.md](PERFORMANCE_REPORT.md) (F03–F06 with original file:line). Modified files: F01 `Web/TaskController.php`; F02 `API/TaskController.php`; F03 `Models/Task.php`, `Web/TaskController.php`, `API/TaskController.php`, `API/NoteController.php`, `Web/AdminController.php`; F04 `Web/UserDashboardController.php`; F05 new migration; F06 `Web/AdminController.php`; F07 `API/TaskController.php`, new `Requests/TaskFilterRequest.php`; F08 `Requests/TaskRequest.php`; F09 new `Middleware/EnsureLocalEnvironment.php`, `routes/web.php`, `routes/api.php`, new `tests/Feature/Security/DevelopmentRoutesTest.php` (see [SECURITY_REPORT.md](SECURITY_REPORT.md)).

## 7. Regression testing
92 tests, 331 assertions, 0 failures, 0 skipped (default and reverse order); coverage percentage not measured. Of these, 75 tests/292 assertions were the state after F08 and 17 tests/39 assertions were added for F09. Details: [TESTING_REPORT.md](TESTING_REPORT.md).

## 8. Before and after (customer dashboard, primary)

| Metric | Before | After | Improvement % |
|---|---|---|---|
| Database queries | 11 | 8 | +27.3% |
| Response time (ms, avg) | 277.086 | 69.07 | +75.1% |
| Peak PHP memory (MB) | 12.6758 | 3.4868 | +72.5% |
| Security issues (F09 scope only: diagnostic routes open outside `local`) | 4 | 0 | 100% of this scope; overall count N/A (null) |

Other endpoints: admin dashboard 1312.466 → 129.89 ms (+90.1%), memory +69.4%; tasks page 10 → 7 queries (+30.0%) but its time (71.528 → 82.867 ms, −15.9%) is within run-to-run noise and is **not** claimed as an improvement. Full numbers and limits: [PERFORMANCE_REPORT.md](PERFORMANCE_REPORT.md), [benchmarks/comparison.md](../benchmarks/comparison.md).

![Before vs. After](assets/before-after.png)

## 9. Git history

| SHA | Message |
|---|---|
| `b1a173d` | test: add database and service isolation guard to base test case |
| `e02c28f` | fix: correct task statistics and pending counter |
| `b22daf7` | fix: return created task API response correctly |
| `4c14c27` | perf: eliminate unnecessary global task eager loading |
| `fe3ad63` | perf: optimize customer dashboard queries and memory usage |
| `5f5443e` | perf: add indexes for frequently queried foreign keys |
| `4c0e4c3` | perf: optimize admin dashboard statistics and aggregation |
| `3a89204` | fix: normalize and validate task tag filters |
| `30c4f9b` | fix: enforce task title validation during creation |
| `27beb66` | docs: document validated fixes and regression test results |
| `73f0f13` | perf: record after optimization benchmark results |
| `0ac5eb2` | fix: restrict remaining pusher diagnostic routes to local environments (F09) |
| `66426bb` | fix: restrict development diagnostic routes to local environments (F09) |
| `9fda548` | fix: bind is_completed in raw SQL so statistics also run on PostgreSQL (added after the benchmark; found by code review for PostgreSQL, not measured) |

(Documentation commits that follow are listed by `git log`.)

## 10. Remaining issues
Authorization gaps, debug routes that are open in `local` (outside `local` they were fixed by F09), unenforced email verification, `TaskPolicy` enum bug, missing `priority`/`due_date` columns, negative average completion time, unbounded API `per_page`, 54 other findings not selected. See [SECURITY_REPORT.md](SECURITY_REPORT.md) and [CODE_REVIEW_REPORT.md](CODE_REVIEW_REPORT.md).

## 11. Production readiness
**Not production-ready.** Significant security observations are unresolved and unreviewed, MySQL and the new migration were not tested on production-like data, and authorization has no tests.

## 12. Limitations
Single benchmark run on a Windows desktop with `php -S`; small synthetic dataset; SQLite for tests and benchmark (PostgreSQL 18.4: functional and EXPLAIN check, one query fixed in `9fda548`; MySQL not run); no code coverage measurement; original security report and the 54 other findings not stored in the repository; one BEFORE repeat was attempted but failed for a harness reason (so only the AFTER noise was sampled).

## 13. Conclusion
All eight selected issues (and the ninth improvement, F09) are fixed with a test and a commit each, and the main dashboards are far lighter. The remaining work is mostly security and authorization, which was out of scope for this phase.
