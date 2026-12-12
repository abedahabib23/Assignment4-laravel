# Performance Report

## 1. Summary
Four performance problems were fixed (F03, F04, F05, F06). On the customer dashboard (the primary endpoint) the average response time fell from **277.086 ms to 69.07 ms (+75.1%)**, peak PHP memory from **12.6758 MB to 3.4868 MB (+72.5%)**, and queries from **11 to 8 (+27.3%)**. The admin dashboard went from 1312.466 ms to 129.89 ms (+90.1%). The tasks page uses fewer queries (10 to 7) but its response time did **not** improve measurably (see section 9).

Skill used: `laravel-performance` (plus `laravel-database-optimization` for the query and index parts), invoked with the Skill tool. Both the original audit and the final re-audit were done read-only first.

## 2. Method
Same harness for BEFORE and AFTER (`benchmarks/run.php`): real HTTP requests to `php -S` on an isolated SQLite file, real login, 5 warm-ups + 30 measured requests per endpoint, synthetic dataset (seed 20260101: 32 users, 3960 tasks, 5906 notes, 5885 tag_task, 670 task_user, 450 notifications; identical in both runs). Every response is checked (HTTP 200, right page, counters equal the SQL truth). Details: [benchmarks/method.md](../benchmarks/method.md).

## 3. Original findings and what was done

| ID | Original ref | File and original lines | Root cause | Fix | Commit |
|---|---|---|---|---|---|
| F03 | P01, D08 (High) | `app/Models/Task.php:48-54` | Global scope added `with(['tags','notes'])` to every Task query (2 extra queries each time, all note text loaded) | Scope removed; `with()` added only where the data is shown | `4c14c27` |
| F04 | P02 (High) | `Web/UserDashboardController.php:21-66` | `->get()` of all the user's tasks, then five PHP `filter()` passes | One aggregate query + `LIMIT 5` for recent activity | `fe3ad63` |
| F05 | D01, D04 (High/Low) | migrations (no FK indexes) | SQLite does not index foreign keys | New migration with 9 indexes | `5f5443e` |
| F06 | P03, D09 (Medium) | `Web/AdminController.php:30-113` | All tasks loaded, 30-day loop filtered the whole collection each day | One aggregate query, one grouped timeline query, one grouped top-tags query | `4c0e4c3` |

Memory: before, the customer dashboard hydrated 150 `Task` models (plus their notes and tags) to show 5. After, at most 5 `Task` models are created and no notes or tags (test `CustomerDashboardTest`). The admin dashboard hydrated 125 tasks; now 0 (test `AdminDashboardTest`).

## 4. Before and after (30 measured requests, 0 failures in both runs)

Primary endpoint, customer dashboard `GET /dashboard`:

| Metric | Before | After | Difference | Improvement % |
|---|---|---|---|---|
| Database queries | 11 | 8 | -3 | +27.3% |
| Response time, average (ms) | 277.086 | 69.07 | -208.016 | +75.1% |
| Response time, median (ms) | 263.347 | 69.787 | -193.56 | +73.5% |
| Response time, P95 (ms) | 369.735 | 114.667 | -255.068 | +69.0% |
| Peak PHP memory (MB) | 12.6758 | 3.4868 | -9.189 | +72.5% |
| Security issues (F09 scope only: diagnostic routes open outside `local`) | 4 | 0 | -4 | 100% of this scope; overall count N/A (null) |

Other endpoints (average / median / P95 response time in ms):

| Endpoint | Queries before → after | Before | After | Memory before → after (MB) |
|---|---|---|---|---|
| `GET /admin/dashboard` | 5 → 5 (0%) | 1312.466 / 1186.18 / 2181.109 | 129.89 / 125.124 / 194.939 (+90.1% / +89.5% / +91.1%) | 10.4481 → 3.1928 (+69.4%) |
| `GET /tasks` | 10 → 7 (+30.0%) | 71.528 / 70.974 / 94.089 | 82.867 / 72.875 / 133.87 (**-15.9% / -2.7% / -42.3%**) | 3.8334 → 3.7361 (+2.5%) |

Full tables (min, max, every statistic): [benchmarks/comparison.md](../benchmarks/comparison.md), [comparison.json](../benchmarks/comparison.json), [comparison.csv](../benchmarks/comparison.csv). Raw data: [before-raw.csv](../benchmarks/before-raw.csv), [after-raw.csv](../benchmarks/after-raw.csv). Summaries: [before.json](../benchmarks/before.json), [after.json](../benchmarks/after.json), [after-queries.json](../benchmarks/after-queries.json).

The BEFORE `/tasks` page showed Pending = 0; AFTER it shows 610 on all 35 requests, equal to the database (F01).

![Before vs. After](assets/before-after.png)

The `Security Issues (F09 scope)` group is the focused F09 result only (diagnostic routes reachable outside `local`: 4 before, 0 after, proven by `tests/Feature/Security/DevelopmentRoutesTest.php`). It is **not** an overall security count: no verified overall security baseline exists, so `benchmarks/comparison.json` keeps `security_issues` as null/N/A.

## 5. Measurement limits and noise
- Single run of 5 + 30 requests, `php -S` (one process), Windows desktop with other programs running. Only the before/after ratio on the same machine is meaningful.
- To see the noise I ran the **optimized code** two more times (raw files kept outside the repository): average response times were 80.6 / 81.5 ms (customer), 97.2 / 132.3 ms (admin) and 89.8 / 65.4 ms (tasks). So the tasks page varies between about 65 and 90 ms and its "−15.9%" is within that noise; **I cannot claim a speed-up or a slowdown there**. A repeat BEFORE run on the original code was attempted but failed because of my temporary checkout (missing built assets), so there is no second BEFORE sample.
- Memory and query counts are deterministic (identical in all requests) and do not suffer from this noise.
- The dataset is small (SQLite file about 2 MB); index effects (F05) are visible in query plans ([DATABASE_REPORT.md](DATABASE_REPORT.md)) but are small in timings.
- The index migration was part of the AFTER schema (18 migrations), as required.

## 6. Remaining bottlenecks (not fixed, not in scope)
- Admin average-completion-time still reads two timestamp columns per completed task (no models).
- Customer dashboard still runs 8 queries (user, aggregate, recent activity, assigned tasks with 4 eager loads, notifications).
- Unbounded `per_page` and invalid `sort_order` (500) in the API list (original finding F22).
- No caching, no queue tuning; production tools (config/route cache, Redis, Octane) were not evaluated.

## 7. Reproduce
```powershell
php benchmarks/run.php --label=after      # needs PHP curl, vendor/ installed, port 8199 free
php benchmarks/verify.php --label=after   # recomputes every statistic from the CSV
php benchmarks/compare.php                # builds comparison.json / .csv / .md
php docs/assets/generate-chart.php --png  # rebuilds the chart
```
The BEFORE files were not modified (identical Git hashes to commit `0e37b5d`).
