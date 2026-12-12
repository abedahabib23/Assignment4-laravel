# BEFORE-optimization benchmark: method and results

Baseline captured **before any fix**. Nothing under `app/`, `routes/`, `config/`, `database/`, `resources/` or `tests/` was changed; every file added for this phase lives in `benchmarks/`.

| | |
|---|---|
| Git commit (baseline) | `19e773a8b056be1cf1f26bd7e7f7496a17e49024` (branch `main`, "Update the docs") |
| Tracked files modified vs HEAD | none (`git diff --name-only HEAD` is empty) |
| `git status --short` at capture | `?? .claude/` and `?? benchmarks/` (benchmark files only) |
| Run label / files | `before` → `before.json`, `before-raw.csv`, `before-queries.json` |
| Selected issues | F01, F02, F03, F04, F05, F06, F07, F08 (see "Coverage of F01-F08") |

## 1. What is measured

Three authenticated pages, each requested over **real HTTP** (`GET`, session cookie obtained through the real login form with CSRF):

| Key | Endpoint | Logged in as | Role in the benchmark |
|---|---|---|---|
| `customer_dashboard` | `GET /dashboard` | customer #1 (1000 own tasks) | **primary endpoint** (top-level JSON keys) |
| `admin_dashboard` | `GET /admin/dashboard` | admin (800 own tasks) | additional |
| `tasks_index` | `GET /tasks` | teacher (1000 own tasks, 10 per page) | additional |

Per endpoint: **5 warm-up requests, then 30 sequential measured requests**. Warm-ups are kept in the raw CSV (`phase=warmup`) but excluded from statistics.

| Metric | Where / how it is measured |
|---|---|
| `response_time_ms` | Client side: libcurl `CURLINFO_TOTAL_TIME_T` of the real HTTP exchange with `127.0.0.1` (connect + request + full response body). Not an internal kernel timer. Also stored: `ttfb_ms` and a `hrtime()` wall time around `curl_exec` (`client_wall_ms`) as a cross-check. |
| `database_queries` | Server side: number of `Illuminate\Database\Events\QueryExecuted` events fired while serving that request. Includes the authenticated-user lookup and eager-load queries. |
| `memory_consumption_mb` | Server side: `memory_get_peak_usage(false)` of the **PHP server process** for that request, read in a shutdown function (so it includes the terminate phase). MiB = bytes / 1048576. `memory_get_peak_usage(true)` (allocator chunks) is stored separately as `peak_memory_real_mb`. The HTTP client's memory is never used. |
| `security_issues` | `null`: the security audit report is pending consolidation and nothing has been manually validated. `null` means "unknown", **not** zero. |

How server-side numbers reach the client without touching the response: the client sends `X-Bench-Id: <unique id>`; `benchmarks/server_router.php` appends one line (peak memory, query count) to a side file keyed by that id; the client reads it back after the response has been fully received and timed. Metrics never appear in the HTTP response.

Every request is functionally verified: HTTP 200, expected page marker, not the login page, and the four `stats-number` counters equal the ground truth computed directly in SQL (customer: total/completed/pending; admin: total/completed/pending/rate; teacher: total/completed/rate, plus exactly 10 task cards). Any request failing a check is recorded as failed (`ok=0`, `failure_reason`) and excluded from the statistics.

Statistics: average, min, max, median, P95 (nearest-rank on the sorted measured values, i.e. the 29th of 30), and sample standard deviation.

## 2. Isolation (verified before any request is measured)

- Database: a disposable SQLite file in `%TEMP%\laravel_tasks_bench\bench.sqlite`, rebuilt from scratch on every run (existing migrations + synthetic data). `database/database.sqlite` is never opened.
- `prepare.php` sets the environment before the framework boots, then checks that the file the **SQLite engine itself reports** (`PRAGMA database_list`) is the benchmark file, is not the development database, and that the DB is empty before `migrate`. It aborts with exit code 2 otherwise.
- The server router repeats the check on **every request** (configured path and engine-reported file) and answers 500 `BENCH ISOLATION FAILURE` instead of serving anything if it fails. The runner also confirms the engine file through `/__bench/info` before logging in.
- Development DB before/after: size 331776 bytes, mtime unchanged (`isolation.development_db_unchanged = true` in `before.json`). Only `stat` was used on it.
- External services disabled: broadcasting `null` driver, mail `array`, queue `sync`, Telescope and Debugbar off, no network access is made by the benchmarked pages.
- The framework still reads the project's `.env` (if present) for keys not overridden. This benchmark never reads or prints it; every key that affects these GET pages (DB, session, cache, queue, broadcast, mail, debug tools, app key, JWT secret) is overridden by the process environment. `APP_KEY` and `JWT_SECRET` are synthetic values derived from constant strings; the shared login password is a synthetic local value defined in `lib.php`.

## 3. Environment (no secrets)

| | |
|---|---|
| OS / CPU | Windows 11 (NT 10.0, AMD64), Intel Core i5-10500H |
| PHP | 8.4.27, `cli-server` SAPI, ZTS, Xdebug off, `memory_limit` 512M |
| OPcache | enabled for the server with `-d opcache.enable_cli=1 -d opcache.jit=0` |
| Laravel | 12.28.1 |
| SQLite | 3.53.4 (PDO sqlite) |
| Server | `php -S 127.0.0.1:8199 -t public benchmarks/server_router.php`, one process, one request at a time |
| App settings | `APP_ENV=local`, `APP_DEBUG=false`, `CACHE_STORE=array`, `QUEUE_CONNECTION=sync`, `SESSION_DRIVER=cookie`, `BROADCAST_CONNECTION=null`, `MAIL_MAILER=array`, `LOG_CHANNEL=null`, `TELESCOPE_ENABLED=false`, `DEBUGBAR_ENABLED=false`, `BCRYPT_ROUNDS=4` |
| Framework caches | none built (`artisan optimize` not run); compiled Blade views are written outside the repository |

## 4. Dataset (deterministic)

Seed `20260101` (`mt_srand`), reference time `2026-12-01 12:00:00`, definition in `BENCH_DATASET` (`lib.php`); identical for BEFORE and AFTER.

| Table | Rows | | Table | Rows |
|---|---|---|---|---|
| users | 32 (1 admin, 1 teacher, 30 customers) | | notes | 5906 |
| tasks | 3960 | | tag_task | 5885 |
| tags | 12 | | task_user | 670 |
| notifications (unread) | 450 | | SQLite file | 1,863,680 bytes |

Own tasks: admin 800, teacher 1000, customer #1 1000, 29 other customers 40 each. About 40% completed. Ground truth: customer 1000 total / 380 done / 620 pending; teacher 1000 / 390 / 610; admin 800 / 326 / 474.

## 5. BEFORE results

All 30 measured requests per endpoint returned HTTP 200 and passed the functional checks. **Failed requests: 0** for every endpoint (90 of 90 ok). Warm-ups: 5 each, all 200.

### Primary endpoint: `GET /dashboard` (customer), in `before.json` top-level keys

| Metric | Average | Min | Max | Median | P95 |
|---|---|---|---|---|---|
| `database_queries` | 11 | 11 | 11 | 11 | 11 |
| `response_time_ms` | 277.086 | 229.463 | 497.608 | 263.347 | 369.735 |
| `memory_consumption_mb` | 12.6758 | 12.6758 | 12.6758 | 12.6758 | 12.6758 |
| `security_issues` | null | | | | |

Response-time standard deviation 51.752 ms. Allocator-level peak (`memory_get_peak_usage(true)`): 14 MB.

### Additional endpoints (under `additional_endpoints`)

| Endpoint | Metric | Average | Min | Max | Median | P95 |
|---|---|---|---|---|---|---|
| `admin_dashboard` | DB queries | 5 | 5 | 5 | 5 | 5 |
| | Response ms | 1312.466 | 1134.157 | 2469.471 | 1186.18 | 2181.109 |
| | Peak memory MB | 10.4481 | 10.4481 | 10.4481 | 10.4481 | 10.4481 |
| `tasks_index` | DB queries | 10 | 10 | 10 | 10 | 10 |
| | Response ms | 71.528 | 55.747 | 113.206 | 70.974 | 94.089 |
| | Peak memory MB | 3.8334 | 3.8236 | 3.8824 | 3.8236 | 3.8824 |

Response-time standard deviation: admin 319.722 ms, tasks index 13.408 ms. Summed SQL driver time inside the server (average per request): customer 21.356 ms, admin 15.522 ms, tasks index 9.938 ms.

### Functional baseline recorded (not fixed)

- `tasks_index`: the **Pending counter shows 0 on all 30 requests** while the database says 610 (F01). Recorded as `known_defect_F01_pending_counter_wrong = true`; the request is still counted as ok because total, completed and rate are correct. After the F01 fix this value is expected to become 610.
- `admin_dashboard`: shows the admin's own 800 tasks only, not the 3960 in the system (existing documented limitation, unchanged).
- `due_date` / `priority` do not exist as columns (F13), so overdue/priority sections are empty in all runs.

### SQL shape per request (`before-queries.json`, one extra unmeasured request each)

- Customer dashboard (11): user lookup; **all** of the customer's tasks (no LIMIT) plus global-scope eager loads of `tags` and `notes` for every one of them; assigned tasks with `user`, `assignees`, `tags`, `notes` eager loads; unread notifications list and count.
- Admin dashboard (5): user lookup; all of the admin's tasks; `tags` and `notes` eager loads for all of them; customers list. No aggregate (`count`/`sum`) statement.
- Tasks index (10): user lookup; paginated count and page (10 rows); `tags` and `notes` eager loads for the page; three `count(*)` statements for the statistics (the third contains `is_completed = ? and is_completed = ?`); unread notifications list and count.

### Coverage of F01-F08

| Issue | Covered by | How |
|---|---|---|
| F01 pending counter | `tasks_index` | counter value recorded (0 vs 610) |
| F03 global eager loading | all three | query count and the `tags`/`notes` statements |
| F04 dashboard loads all tasks | `customer_dashboard` | queries, time, peak memory |
| F05 missing indexes | all three | `db_query_time_ms`, response time (SQLite scans on `tasks.user_id`, `notes.task_id`, `task_user`, `tag_task.tag_id`) |
| F06 statistics in PHP | `admin_dashboard` | queries, time, peak memory |
| F02, F07, F08 | **not covered here** | These are API correctness defects (empty response after create, `?tags=1,2` 500, missing title 500). They have no performance dimension, so no performance baseline exists for them; they will be verified by regression tests in a later phase. |

## 6. Measurement limitations

1. **Single sample** of 5 + 30 requests per endpoint. Variability is real: admin dashboard measured requests #4-#7 took 2469, 2181, 1965 and 1481 ms against a median of 1186 ms. No outlier was removed. Compare BEFORE and AFTER with the **median and P95**, and repeat both runs before drawing conclusions about small differences.
2. `php -S` is single-threaded and not a production server (no PHP-FPM, no Octane, no concurrency, no network latency). Absolute times are specific to this Windows desktop with background processes; only relative before/after comparison on the same machine is meaningful.
3. OPcache is on (CLI flag), JIT off, `APP_DEBUG=false`, Debugbar/Telescope off. `.env.example` has `APP_DEBUG=true`, so a stock development setup would be slower.
4. Sessions use the `cookie` driver (no session queries). With the stock `database` session driver every request would add session queries to the count. Cache is `array`, so cache-related behaviour is not exercised.
5. Query count is what Laravel's `QueryExecuted` event reports. Statements issued directly through PDO outside `Connection::run` are not counted; the router's own isolation `PRAGMA` is raw PDO and excluded. The small listener closure adds negligible, identical overhead to BEFORE and AFTER.
6. Memory is the Zend memory manager peak of the request; it excludes shared OPcache memory, loaded extensions and OS-level RSS. It is identical across measured requests for the same endpoint, which is expected for a deterministic page.
7. The SQLite file is 1.8 MB and fully cached by the OS, so index effects (F05) will look smaller than on a large, disk-bound production database.
8. Only the HTML document is requested: no browser rendering, no CDN/Vite assets, no JavaScript.
9. Synthetic data only; real distributions (very large tasks, many notes per task) may differ.
10. `security_issues` is `null` (not measured).
11. **Harness note on logging.** The captured BEFORE run used `LOG_CHANNEL=null`. Laravel's `env()` converts that string to PHP `null`, so any *logged error* would fall back to the emergency logger and append to the repository's `storage/logs/laravel.log` (git-ignored). This happened during two failed dry runs while the harness was being debugged (my synthetic notification rows lacked the `title` key, giving HTTP 500; plus one diagnostic script): about 3,300 lines were appended to that log, with UTC timestamps 13:48:59-13:49:45. The captured run itself logged nothing (its pages returned 200 and the last log entry predates it), and no other file inside the repository changed. `lib.php` now sets `LOG_CHANNEL=stderr` (server log in the work directory) so this cannot recur; this affects only error logging, not the measured successful requests. The appended log lines were left in place, not edited.

## 7. Files

| File | Purpose |
|---|---|
| `lib.php` | constants, dataset definition, environment builder, isolation assertion, statistics |
| `prepare.php` | builds the disposable DB and deterministic data, writes expected values |
| `server_router.php` | `php -S` router mirroring `public/index.php` plus out-of-app instrumentation and per-request isolation guard |
| `run.php` | orchestrates prepare, server, login, warm-up, measurement, result files |
| `verify.php` | independent recomputation of every statistic from the raw CSV |
| `before.json` | summary (keys `database_queries`, `response_time_ms`, `memory_consumption_mb`, `security_issues` for the primary endpoint; `additional_endpoints` kept separate) |
| `before-raw.csv` | one row per request (warm-up and measured), incl. status, failure reason, timings, queries, memory, displayed counters |
| `before-queries.json` | SQL statements of one extra unmeasured request per endpoint |

## 8. Exact reproduction

Requirements: PHP 8.4 with `curl` and `pdo_sqlite`, `vendor/` installed (nothing is installed or migrated by the benchmark), TCP port 8199 free. Run from the repository root (PowerShell or any shell):

```powershell
cd I:\laravel_tasks
git checkout 19e773a8b056be1cf1f26bd7e7f7496a17e49024   # baseline commit (BEFORE only)
php benchmarks/run.php --label=before
php benchmarks/verify.php --label=before
```

Options: `--port=8199 --warmup=5 --measured=30 --opcache=1 --work=<dir> --out=<dir>`. The work directory defaults to `%TEMP%\laravel_tasks_bench` and is recreated each run; nothing is written inside the repository except the three result files in `benchmarks/`.

For the later AFTER phase run the identical command on the fixed code with a different label so BEFORE files are not overwritten: `php benchmarks/run.php --label=after`. Do not change `BENCH_DATASET`, the port, warm-up/measured counts or the OPcache setting between the two runs.

The runner stops only the server process it started (by its own PID).
