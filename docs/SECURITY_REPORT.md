# Security Report

> **Status: documentation review only. No exploitation, no active testing, no secrets read, no external servers contacted. All security conclusions below that are not backed by a test are pending human review.**

## 1. Summary
The security fixes were **not** part of the eight selected fixes (F01–F08). One focused security improvement, **F09** (development-only diagnostic routes, commit `66426bb`), was added afterwards; see section 5. This report consolidates what is documented, what is covered by tests, and what remains open. Skill used: `laravel-owasp-security` (invoked with the Skill tool; its checklist targets Laravel 13 and React/Inertia, this project is Laravel 12 with Blade, so the React/Inertia checks do not apply).

## 2. Original findings: limitation
The original audit counted **9 raw security findings** (84 raw in total with 20 performance, 18 database, 21 best-practice and 16 testing). The security audit report itself is **not available** in this repository or in the recorded work of this phase (the earlier non-security audit explicitly excluded security). Therefore the 9 findings, their severities and file references are **not reproduced here and are not invented**. They must be treated as *reported observations*, not as nine confirmed unresolved vulnerabilities.

## 3. Documented security-relevant limitations (source: `CLAUDE.md` and `docs/FEATURES.md`, which label each item as confirmed in code or at runtime)

| # | Observation | Status after this work |
|---|---|---|
| 1 | API task, tag, note, role and permission endpoints have no ownership or role checks | Unresolved (out of scope, unchanged) |
| 2 | Web role, tag and note controllers, `/admin/users` and its export lack authorization | Unresolved |
| 3 | `Web\TaskController@show` has no ownership check for customers; `toggleStatus` check is always false | Unresolved |
| 4 | `TaskPolicy` compares an enum with a string, so delete/restore/forceDelete/assign always deny | Unresolved |
| 5 | Debug routes `/api/test-pusher-*` and `/test-mail` need no login | **Partly resolved by F09:** `/test-mail` and `/api/test-pusher-config` now answer 404 outside the `local` environment. `/api/test-pusher-direct` and `/api/test-pusher-broadcast` are unchanged and still need no login |
| 6 | Email verification is not enforced | Unresolved |
| 7 | Two parallel role systems (`users.role` and RBAC tables) | Unresolved (design issue) |

Items 1–4 and 6–7 stay **Unresolved / Needs manual verification** and item 5 is partly resolved (severity not assigned here). Whether they are exploitable in a deployment depends on production configuration, which was not reviewed.

## 4. Existing defensive controls (documented; not independently re-verified here)
JWT guard for the API; session guard for the web UI; `users.role` enum with `TaskPolicy` on the web task controller; inline admin checks in `Web\AdminController@index` and `API\Admin\UserPdfController`; ownership check in `assignUsers`; per-user notification scoping; `role` is not mass-assignable (`User::$fillable`).

## 5. Security-related changes made in this work
- F07: `TaskFilterRequest` validates the `tags` filter (integers ≥ 1); bad input now gives 422 instead of a 500 error.
- F08: `TaskRequest` requires a valid title on creation (422 instead of a database error that returned 500).
- **F09, development-only routes (A02 Security Misconfiguration, A01 Broken Access Control):**
  - *Original behavior (documented in `docs/FEATURES.md` L16 and L23):* `GET /test-mail` and `GET /api/test-pusher-config` were registered in every environment and needed no login. The first sends a `VerifyEmailReminder` mail with the first user's data to a hard-coded address; the second returns the broadcasting configuration, including the Pusher key and cluster.
  - *Root cause:* diagnostic routes left in `routes/web.php` and `routes/api.php` with no environment condition.
  - *Correction:* new middleware `App\Http\Middleware\EnsureLocalEnvironment` (`abort_unless(app()->environment('local'), 404)`) on those two routes only. In `local` the behavior is unchanged; in any other environment (`production`, `staging`, `testing`) the route answers 404 and the action never runs.
  - *Modified files:* `app/Http/Middleware/EnsureLocalEnvironment.php` (new), `routes/web.php`, `routes/api.php`, `tests/Feature/Security/DevelopmentRoutesTest.php` (new). Commit `66426bb`.
  - *Tests:* 13 tests, 30 assertions, on a simulated environment (`$this->app['env']`) with `Mail::fake()` and debug output off; the diagnostics themselves are never run. **Without the fix 8 of the 13 fail** (verified by temporarily restoring the old routes); with it all pass.
  - *Not a full fix of the area:* this is not authentication. The routes remain open to anyone in `local`, so `APP_ENV` must never be `local` in a deployed environment (a setting outside the repository that was not reviewed).
- Neither changes authorization. F03 removed a global query scope; this did not change who can see which task (JSON contracts covered by tests).

## 6. Security test coverage
Before: none. Now: `AdminDashboardTest::test_non_admin_users_are_still_forbidden` (customer and teacher get 403 on the admin dashboard), the validation tests for F07/F08 and the 13 F09 tests in `tests/Feature/Security/DevelopmentRoutesTest.php`. No test covers items 1–4, 6 and 7 above.

## 7. Not done / limits
`composer audit` and `npm audit` were not run (they contact external servers). No dependency, header, CORS, cookie, rate-limit or production `.env` review. No false positives were identified in the security area.

## 8. Recommendations (not implemented)
1. Add policies or role checks to the API and the unprotected web controllers, then tests for each.
2. Fix the `TaskPolicy` enum comparison.
3. Remove or protect the two remaining public debug routes (`/api/test-pusher-direct`, `/api/test-pusher-broadcast`; the first one opens a connection to Pusher), the same way as F09 or by deleting them.
4. Enforce email verification if it is required.
5. Run `composer audit` / `npm audit` in a networked environment and review the results.
6. Have a person validate each of the original 9 security observations.
