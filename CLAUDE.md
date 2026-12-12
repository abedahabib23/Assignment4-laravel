# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Repository context

This repository is an existing open-source Laravel task-management app (`upstream` remote: AmerDawood/laravel_tasks), taken over for an assignment with three phases:

1. **Audit** for security, performance, database, code-quality and testing issues. Report findings only; do not edit code in this phase.
2. **Fix** selected issues.
3. **Measure** each fix before and after.

Keep every change tied to a documented issue, and avoid unrelated refactors or new features.

`docs/FEATURES.md` is the feature map. It says which features are implemented, which are incomplete, and which limitations are known, and it labels how each statement was verified. Update it whenever behavior changes.

## Commands

Setup (SQLite is the default DB in `.env.example`):

```bash
composer install && npm install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret            # required for the API guard
touch database/database.sqlite
php artisan migrate --seed
php artisan migrate --path=vendor/laravel/telescope/database/migrations   # Telescope's table is not in database/migrations
npm run build
```

After seeding, every user has `users.role = customer` (see "Roles" below). Set the role column by hand to use the admin pages.

- Run everything in dev with `composer run dev`. It starts `php artisan serve`, `queue:listen`, `pail` logs and Vite through concurrently.
- Run the tests with `composer test`, which clears config and then runs `php artisan test`.
  - Single test: `php artisan test --filter=TestName`, or `php artisan test tests/Feature/SomeTest.php`.
  - `phpunit.xml` uses in-memory SQLite, the sync queue, array mail and cache, and turns Telescope off.
  - Only the two default `ExampleTest` files exist, and `UserFactory` is the only factory.
- Format with `vendor/bin/pint`.
- Generate the Swagger docs with `php artisan l5-swagger:generate`. They are served at `/api/documentation`, and the annotations live in `app/Http/Controllers/API/*`.
- `Dockerfile` and `docker-compose.yml` use `php:8.2-fpm` with MySQL 8, unlike the SQLite default above.

## Architecture

**Two entry points share one domain:**
- **Blade web UI:** `routes/web.php`, session guard `web`, controllers in `app/Http/Controllers/Web` plus `AuthController`.
- **JSON API:** `routes/api.php`, JWT guard `api` (tymon/jwt-auth), controllers in `app/Http/Controllers/API`.

Both use the same models and notifications. The controllers are separate implementations, and their authorization differs (see below), so a behavior change in one usually needs checking in the other.

Laravel 12 bootstrap style: routing and middleware are set up in `bootstrap/app.php`, with no HTTP Kernel. `BlockDirectApiAccess` exists, but its registration there is commented out.

**Roles.** There are two parallel systems:
- **The column that gates access:** `users.role`, cast to `App\Enums\UserRole` (`admin`, `teacher`, `customer`; default `customer`). Every access check reads this column: inline checks such as `$user->role->value !== 'admin'` and `TaskPolicy`. Registration never sets it.
- **RBAC tables nobody reads:** `roles`, `permissions`, `role_user` and `permission_role` (`User::roles()`, `hasRole()`, `hasPermission()`). The Role/Permission/User controllers manage them, but no access check reads them.
- **Seeder mismatch:** `RolesAndPermissionsSeeder` puts the admin role only in `role_user`, so seeded users keep `role = customer`. Its `manager` role has no enum counterpart.

**Authorization in practice:**
- **Web, policies:** `Web\TaskController` is the only controller that calls a policy (`TaskPolicy`), for `index`, `create`, `store`, `edit`, `update` and `destroy`. Its other actions use inline role or ownership checks.
- **Inline role checks:** `Web\AdminController@index` and `API\Admin\UserPdfController` check the role inline.
- **Policies that are never called:** `AdminPolicy` (its `authorize` call is commented out), `TagPolicy`, and `UserPolicy` (registered in `AppServiceProvider`).
- **API:** apart from the PDF endpoint, API controllers make no policy or role checks. The only other checks are ownership in `assignUsers`, assignee membership in `respondToTask`, and per-user notification scoping.
- **Enum comparison bug:** in `TaskPolicy`, `delete`, `restore`, `forceDelete` and `assignUsers` compare the enum with a string (`$user->role === 'admin'`), so they always deny.

**Task domain:**
- A `Task` belongs to its owner through `user_id`.
- Assignees are many-to-many through `task_user`, with a pivot `status` of `pending`, `accepted` or `rejected`.
- Tags are many-to-many through `tag_task`.
- A task has many `Note`s, deleted in cascade.
- `Task` uses SoftDeletes. A global scope (`Task::booted`) eager-loads `tags` and `notes` on every task query.
- The `tasks` table has no `priority` or `due_date` columns, although views, validation and dashboard code use them.

**Notifications and real-time:**
- **Web flow:** `Web\TaskController` notifies users directly with `TaskAssigned` and `TaskResponseNotification` when a task is assigned or answered. Both are queued and use the `database` and `broadcast` channels.
- **API flow:** `API\TaskController@store` fires the `TaskCreated` event (`ShouldBroadcastNow`). The queued `NotifyTaskCreated` listener then sends `TaskCreatedNotification`.
- **Queue:** `QUEUE_CONNECTION=database`, so queued work needs a worker.
- **Broadcasting:** defaults to `log`. Echo with Pusher is set up in `resources/js/bootstrap.js`, and the channels are in `routes/channels.php`.
- **Scheduler:** `routes/console.php` schedules `SendEmailToUnverifiedUsers` daily.

**API conventions.** API controllers return JSON through `App\Traits\ApiResponse` (`successResponse`, `errorResponse`) and `app/Http/Resources`.

**Exports:**
- Excel: `/admin/users/export` uses maatwebsite/excel through `UsersExport`.
- PDF: `GET /api/admin/users/{user}/file` uses dompdf through `UserPdfController`.

**Dev tooling.** Telescope is auto-discovered, with no app-level provider. Debugbar renders on every page when `APP_DEBUG=true`.

## Known limitations

These are confirmed in the code or at runtime. Do not fix them unless the current task covers them. `docs/FEATURES.md` → "Known limitations" has the full list, with locations and how each one was verified.

- **Authorization is missing in places:**
  - API task, tag, note, role and permission endpoints.
  - Web role, tag and note controllers.
  - `/admin/users` and its export.
  - `Web\TaskController@show` for customers.
  - `toggleStatus`, whose check reads `Auth::user()->value` and is therefore always false.
- **Task deletion is broken:** no user, admin included, can delete a task from the web UI, because of the `TaskPolicy` enum comparison.
- **Dashboards are incomplete:**
  - Due date and priority features are always empty or zero.
  - Admin analytics counts only the admin's own tasks.
- **Debug routes need no login:** `/api/test-pusher-*` and `/test-mail` are public.
- **Email verification is not enforced:** the `verified` middleware is never applied, and registration does not send a verification email.
