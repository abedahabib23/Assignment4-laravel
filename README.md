# Laravel Tasks: audit and optimization assignment

## Project overview
A Laravel 12 task-management application (tasks, tags, notes, assignments, roles, dashboards, JWT API with Swagger docs, notifications). Blade web UI and JSON API share one domain.

## Attribution
Original open-source project: https://github.com/AmerDawood/laravel_tasks (upstream remote `upstream`). This repository is a student assignment fork. Student name, ID and course: *placeholder, to be filled in by the student*.

## Assignment objective
1. **Audit** the app (performance, database, code quality, testing; security as a consolidated review).
2. **Fix** selected validated issues, each with a test and its own commit.
3. **Measure** before and after.

## Technology stack
PHP 8.4 (project requires 8.2+), Laravel 12.28, Blade, SQLite (default) or MySQL, JWT auth (tymon/jwt-auth), L5 Swagger, DomPDF, Laravel Excel, PHPUnit 11.

## Main features
Task CRUD with soft deletes, assignees (accept/reject), tags, notes, role-based pages (admin, teacher, customer), dashboards, notifications, JSON API with Swagger, PDF/Excel export. What is implemented, incomplete or limited: [docs/FEATURES.md](docs/FEATURES.md).

## Architecture
Web UI: `routes/web.php`, controllers in `app/Http/Controllers/Web`. API: `routes/api.php`, controllers in `app/Http/Controllers/API`, JSON through `ApiResponse` and resources. Roles are read from the `users.role` enum column. More in `CLAUDE.md`.

## Installation and local setup
```bash
composer install && npm install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
touch database/database.sqlite
php artisan migrate --seed
npm run build
composer run dev
```
After seeding every user has role `customer`; set `users.role` by hand to use the admin pages.

## Database configuration
SQLite is the default (`.env.example`). For PostgreSQL copy the `DB_*` lines of [`.env.pgsql.example`](.env.pgsql.example) into your `.env` (the three dashboards, the pending counter and the F05 indexes were checked on PostgreSQL 18.4; see [docs/DATABASE_REPORT.md](docs/DATABASE_REPORT.md)). For MySQL set `DB_CONNECTION=mysql` and the `DB_*` variables (the Dockerfile uses MySQL 8). Run `php artisan migrate` to apply the new index migration `2026_12_12_120000_add_foreign_key_indexes.php`.

## Skills used
Five skills in `.claude/skills/`: `laravel-owasp-security`, `laravel-performance`, `laravel-database-optimization`, `laravel-best-practices`, `laravel-testing`. Sources, versions and license notes: [docs/SKILLS.md](docs/SKILLS.md).

## Audit methodology
Read-only audit with the skills, de-duplication of root causes, then validation with reproducible local evidence on a disposable database. Historical counts: 84 raw findings (security 9, performance 20, database 18, best practices 21, testing 16); 62 unique non-security findings after de-duplication. The nine security items are reported observations pending human review, not confirmed vulnerabilities.

## Findings summary
Eight findings were selected and fixed, plus one focused security improvement (F09); the rest, including the authorization gaps, are open. See [docs/IMPROVEMENTS.md](docs/IMPROVEMENTS.md).

## Implemented improvements

| ID | Fix | Commit |
|---|---|---|
| F01 | Correct Pending counter on `/tasks` | `e02c28f` |
| F02 | `POST /api/tasks` returns 201 and the task | `b22daf7` |
| F03 | Removed global eager loading | `4c14c27` |
| F04 | Lighter customer dashboard | `fe3ad63` |
| F05 | Indexes on foreign keys | `5f5443e` |
| F06 | SQL aggregation for the admin dashboard | `4c0e4c3` |
| F07 | `?tags=1,2` filter works, validated | `3a89204` |
| F08 | Title required on creation | `30c4f9b` |
| F09 | `/test-mail` and the three `/api/test-pusher-*` routes only work in the `local` environment (security) | `66426bb`, `0ac5eb2` |

## Before vs. After Optimization (customer dashboard, primary endpoint)

| Metric | Before | After | Improvement % |
|---|---|---|---|
| Database queries | 11 | 8 | +27.3% |
| Response time (ms, average) | 277.086 | 69.07 | +75.1% |
| Peak PHP memory (MB) | 12.6758 | 3.4868 | +72.5% |
| Security issues (F09 scope only: diagnostic routes open outside `local`) | 4 | 0 | 100% of this scope |

Single run (30 measured requests per endpoint) on a Windows desktop with `php -S`, synthetic data, SQLite. The `/tasks` page has fewer queries (10 → 7) but no reliable time improvement. Details and limits: [docs/PERFORMANCE_REPORT.md](docs/PERFORMANCE_REPORT.md).

![Before vs. After Optimization](docs/assets/before-after.png)

The `Security Issues (F09 scope)` group is the focused F09 result only (diagnostic routes reachable outside `local`: 4 before, 0 after, proven by `tests/Feature/Security/DevelopmentRoutesTest.php`). It is **not** an overall security count: no verified overall security baseline exists, so `benchmarks/comparison.json` keeps `security_issues` as null/N/A.

## Testing results
92 tests, 331 assertions, 0 failures, 0 skipped (PHPUnit 11). 38 of the first 75 fail on the original code, and the F09 tests fail without the F09 fix (8 of the first 13; 5 of 17 without the second commit). Coverage percentage was not measured. [docs/TESTING_REPORT.md](docs/TESTING_REPORT.md)

## Run the tests safely
```bash
php vendor/bin/phpunit
```
Tests use in-memory SQLite, array mail and a null broadcaster, and stop if the database is not in-memory SQLite. They never touch `database/database.sqlite`.

## Reproduce the benchmarks
```bash
php benchmarks/run.php --label=after       # isolated SQLite file in the system temp folder, port 8199
php benchmarks/verify.php --label=after
php benchmarks/compare.php
php docs/assets/generate-chart.php --png
```
Method and BEFORE files: [benchmarks/method.md](benchmarks/method.md), [before.json](benchmarks/before.json), [after.json](benchmarks/after.json), [comparison.md](benchmarks/comparison.md).

## Documentation
- [Security report](docs/SECURITY_REPORT.md)
- [Performance report](docs/PERFORMANCE_REPORT.md)
- [Database report](docs/DATABASE_REPORT.md)
- [Code review report](docs/CODE_REVIEW_REPORT.md)
- [Testing report](docs/TESTING_REPORT.md)
- [Improvements report](docs/IMPROVEMENTS.md)
- [Skills](docs/SKILLS.md), [Features map](docs/FEATURES.md), [fix details](reports/fixes.md), [per-test results](reports/regression-tests.md)

## Remaining limitations
Authorization is missing in several controllers, debug routes are public, email verification is not enforced, `TaskPolicy` has an enum bug, `priority`/`due_date` columns do not exist. Benchmarks and PHPUnit use SQLite; PostgreSQL got a functional and `EXPLAIN` check only; MySQL was not run. The app is **not** declared production-ready.

## License
MIT is declared in `composer.json` (the Laravel default). This repository snapshot has no separate `LICENSE` file and the upstream license was not verified, so check the upstream repository and add its license file before public release. Skill folders carry the licenses declared in their own `SKILL.md` (see [docs/SKILLS.md](docs/SKILLS.md)).
