# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Repository context

This is an existing open-source Laravel task-management app (`upstream` remote: AmerDawood/laravel_tasks) taken over for an assignment: audit it for security, performance, database, code-quality and testing issues, then fix selected issues and measure before/after. Keep every change tied to a documented issue; avoid unrelated refactors or new features. During an audit pass, report findings without editing code.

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

- Run everything in dev: `composer run dev` (artisan serve, `queue:listen`, `pail` logs, Vite via concurrently).
- Tests: `composer test` (clears config, then `php artisan test`). Single test: `php artisan test --filter=TestName` or `php artisan test tests/Feature/SomeTest.php`. `phpunit.xml` forces in-memory SQLite, sync queue, array mail/cache, Telescope off.
- Format: `vendor/bin/pint`.
- Swagger docs: `php artisan l5-swagger:generate`, served at `/api/documentation` (annotations live in `app/Http/Controllers/API/*`).

## Architecture

**Two front doors over one domain.** Blade web UI (`routes/web.php`, session guard `web`, controllers in `app/Http/Controllers/Web`) and a JSON API (`routes/api.php`, JWT guard `api` via tymon/jwt-auth, controllers in `app/Http/Controllers/API`). Both share the models, policies and notifications, but they are separate controller implementations: a behavior fix in one usually needs checking in the other. Laravel 12 bootstrap style: routing and middleware are configured in `bootstrap/app.php` (no HTTP Kernel). `BlockDirectApiAccess` exists but its registration is commented out there. The `/api/test-pusher-*` routes sit outside the `auth:api` group.

**Roles: two parallel systems.**
- `users.role` column, cast to `App\Enums\UserRole` (`admin`, `teacher`, `customer`, default `customer`). This is what actually gates access: policies (`TaskPolicy`, `AdminPolicy`, …), inline checks such as `AdminController` (`$user->role->value !== 'admin'`), teacher scoping in `Web\TaskController@index`, and role-based redirects after login in `AuthController`.
- RBAC tables `roles` / `permissions` / `role_user` / `permission_role` (`User::roles()`, `User::hasRole()`), managed through the Role/Permission/User controllers but not consulted for authorization.
- `RolesAndPermissionsSeeder` assigns the seeded admin only through `role_user`, so after `migrate --seed` every seeded user has `role = customer` and admin pages return 403 until the column is set. The seeder's `manager` role has no enum counterpart.

**Authorization.** Policies are in `app/Policies`. Only `UserPolicy` is registered explicitly (`AppServiceProvider`); the rest rely on auto-discovery. `AppServiceProvider` also defines a `tasks` rate limiter (2/min).

**Task domain.**
- `Task` belongs to an owner (`user_id`).
- Assignees are many-to-many through the `task_user` pivot.
- Tags are many-to-many through `tag_task`.
- `Task` has many `Note`s and uses SoftDeletes. The API exposes restore and force-delete routes.

**Notifications and real-time.**
- The web flow (`Web\TaskController` assign/respond) notifies users directly with `TaskAssigned` and `TaskResponseNotification`. Both are queued and use the `database` and `broadcast` channels.
- The API flow (`API\TaskController@store`) fires the `TaskCreated` event (`ShouldBroadcastNow`). The queued `NotifyTaskCreated` listener then sends `TaskCreatedNotification`.
- `QUEUE_CONNECTION=database`, so queued notifications need a worker; `composer run dev` starts one.
- Broadcasting defaults to `log`; Pusher credentials are only needed for real broadcasts.
- Private channels are defined in `routes/channels.php`.
- `routes/console.php` schedules `SendEmailToUnverifiedUsers` daily.

**API conventions.** API controllers return JSON through `App\Traits\ApiResponse` (`successResponse` / `errorResponse`) and `app/Http/Resources`. Exports: `/admin/users/export` (maatwebsite/excel `UsersExport`), user PDF via dompdf in `API\Admin\UserPdfController`.

**Dev tooling.** Telescope (auto-discovered, no app-level provider) and Debugbar are installed. Debugbar renders on pages when `APP_DEBUG=true`.
