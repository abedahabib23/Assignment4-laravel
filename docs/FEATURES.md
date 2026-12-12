# Features

A map of the Laravel Task Management System as it is currently implemented. For each feature it gives what works, what is incomplete, where the code lives, its routes and its dependencies. Known limitations are listed in their own section at the end.

## How to read this document

**Feature status**
- **Implemented:** the feature works as described.
- **Partial:** some of the feature works; the "Incomplete" lines and the linked limitations say what doesn't.
- **Code only:** the code exists, but the feature can't run without extra configuration and was not exercised.

**Verification labels** (reviewed on 2026-12-12)
- **[Runtime]:** observed while the app was running: in the browser, through HTTP requests, through a `Gate` check in tinker, by inspecting the SQLite schema, or by running the test suite.
- **[Code]:** confirmed by reading the source, but not exercised.
- **[Unverified]:** not checked. These areas are listed under "Unverified areas".

## Architecture and technology stack

| Layer | Implementation |
|---|---|
| Framework | Laravel 12.28, PHP ^8.2. Laravel 12 bootstrap style: routing and middleware live in `bootstrap/app.php`, with no HTTP Kernel |
| Entry points | **Web:** `routes/web.php`, session guard `web`, `app/Http/Controllers/Web/*` and `AuthController`. **API:** `routes/api.php`, JWT guard `api` (tymon/jwt-auth), `app/Http/Controllers/API/*`. Both share models and notifications, but their controllers and authorization are separate |
| Web UI | Blade, with Bootstrap 5, jQuery DataTables and Chart.js loaded from CDNs. Vite builds `resources/js` (Echo and Pusher setup) |
| Database | SQLite by default (`.env.example`). The Docker setup (`Dockerfile`, `docker-compose.yml`) uses `php:8.2-fpm` and MySQL 8 instead **[Unverified]** |
| Queue / cache / session | `database` drivers |
| Broadcasting | Pusher through Laravel Echo. `BROADCAST_CONNECTION=log` by default |
| Exports | maatwebsite/excel (Excel), barryvdh/laravel-dompdf (PDF) |
| API docs | darkaonline/l5-swagger, with annotations in the API controllers |
| Dev tools | Laravel Telescope, Debugbar, Pail; `composer run dev` runs the server, queue listener, logs and Vite together |
| Tests | PHPUnit, in-memory SQLite (`phpunit.xml`) |

## Data model

The tables and foreign keys were checked in the SQLite schema **[Runtime]**:

| Relationship | Type | Table / key | Notes |
|---|---|---|---|
| Task → User (owner) | belongsTo | `tasks.user_id` | cascade on delete |
| Task ↔ User (assignees) | belongsToMany | `task_user` | pivot `status`: `pending`, `accepted` or `rejected`; timestamps |
| Task ↔ Tag | belongsToMany | `tag_task` | composite primary key |
| Task → Note | hasMany | `notes.task_id` | cascade on delete |
| User ↔ Role | belongsToMany | `role_user` | |
| Role ↔ Permission | belongsToMany | `permission_role` | |

**Task model:**
- `tasks` has `title`, `description`, `is_completed`, `user_id` and `deleted_at`. It has **no** `priority` or `due_date` columns.
- `Task` uses `SoftDeletes`. The former global scope that eager-loaded `tags` and `notes` on every task query was removed (F03, commit `4c14c27`); controllers now call `with(...)` where the relations are rendered **[Code, Test]**.

**Indexes:** `users.email`, `tags.name`, `roles.name` and `permissions.name` are unique. The foreign key columns of `tasks`, `notes`, `task_user`, `role_user`, `permission_role` and `tag_task.tag_id` are indexed by the migration `2026_12_12_120000_add_foreign_key_indexes.php` (F05, commit `5f5443e`; run `php artisan migrate` to apply it; query plans verified on SQLite only) **[Runtime, Test]**.

**User model:** `User` has `roles()` and `assignedTasks()`. It has no relationship to the tasks it owns **[Code]**.

## Roles and authorization model

**The role column (enforced):** `users.role` is cast to `App\Enums\UserRole` (`admin`, `teacher`, `customer`; default `customer`). Every role check in the app reads this column **[Code]**.

**The RBAC tables (not enforced):**
- `roles`, `permissions`, `role_user` and `permission_role` can be created, edited and assigned through the web and the API.
- `User::hasRole()` and `hasPermission()` exist, but no route, controller, policy or view calls them **[Code]**.

**Where authorization actually runs** **[Code]**:

| Place | Mechanism |
|---|---|
| `Web\TaskController` | `TaskPolicy` on `index`, `create`, `store`, `edit`, `update` and `destroy`. Inline checks in `show`, `toggleStatus`, `assignUsers` and `respondToTask` |
| `Web\AdminController@index` | Inline check: `role->value !== 'admin'` |
| `Web\UserDashboardController` | Ownership check on toggle; notifications scoped to the current user |
| `API\Admin\UserPdfController` | Inline admin check |
| `API\TaskController` | Ownership check on `assignUsers`, assignee check on `respondToTask`. Nothing else |
| `API\NotificationController` | Scoped to the current user |
| All other Web and API controllers | No authorization beyond authentication |

**Policies that are never called:** `AdminPolicy` (its `authorize` call is commented out), `TagPolicy`, and `UserPolicy` (registered in `AppServiceProvider` but never invoked) **[Code]**.

---

## Features

### 1. Authentication: Partial

**What works:**
- Web login, logout and registration with the session guard.
- After a web login, `AuthController` redirects by role **[Code]**:
  - `admin` → `analytics`
  - `teacher` → `tasks.index`
  - `customer` → `dashboard`
- Guests who open protected pages are redirected to `/login`. Checked for `/tasks`, `/admin/dashboard` and `/admin/users` **[Runtime]**.
- API: JWT register, login, logout, refresh and `me` **[Code]**.

**Incomplete:**
- Registration never sets `role`, so new users are always `customer`.
- Registration sends no verification email and redirects to `/`.
- `User` implements `MustVerifyEmail`, and the verification routes exist, but no route applies the `verified` middleware, so verification is optional (L11) **[Code]**.

| Routes | |
|---|---|
| Web | `GET/POST /login`, `GET/POST /register` (forms are guest-only), `POST /logout`, `GET /email/verify`, `GET /email/verify/{id}/{hash}` (signed), `POST /email/verification-notification` |
| API | `POST /api/auth/register`, `POST /api/auth/login`; `auth:api`: `POST /api/auth/logout`, `POST /api/auth/refresh`, `GET /api/auth/me` |

**Files:**
- Controllers: `app/Http/Controllers/AuthController.php`, `app/Http/Controllers/API/AuthController.php`
- Views: `resources/views/auth/{login,register,verify-email}.blade.php`
- Model and config: `app/Models/User.php`, `config/auth.php`, `config/jwt.php`

**Needs:** `JWT_SECRET` (`php artisan jwt:secret`).

### 2. Roles and permissions: Partial

**What works:** CRUD for roles and permissions, assigning permissions to roles, and listing users through the API **[Code]**.

**Incomplete:**
- The RBAC data is never used for access decisions (L13).
- Any authenticated user can manage roles and permissions, through the web and through the API (L2, L3).
- `API\UserController@show` and `@assignRoles` exist but have no routes (L15).
- The seeder puts the admin role only in `role_user` (L10).

| Routes | |
|---|---|
| Web (`auth`) | `/roles` (index, create, store, edit, update, destroy), `GET/PUT /roles/{role}/permissions` |
| API (`auth:api`) | `/api/roles` CRUD, `POST /api/roles/{role}/permissions`, `/api/permissions` CRUD, `GET /api/users` |

**Files:**
- Controllers: `app/Http/Controllers/Web/RoleController.php`, `app/Http/Controllers/API/{RoleController,PermissionController,UserController}.php`
- Models and enum: `app/Models/{Role,Permission}.php`, `app/Enums/UserRole.php`
- Views: `resources/views/roles/*`
- Seeder: `database/seeders/RolesAndPermissionsSeeder.php`

### 3. Task management: Partial

**What works:**
- On the web, admins and teachers can list tasks, with search, completion filter and sorting. Teachers only see their own tasks. An admin account opened the task list **[Runtime]**.
- An admin created a task from the web form **[Runtime]**.
- Editing and updating go through `TaskPolicy` (admin: any task; teacher: own tasks) **[Code]**.
- `TaskPolicy` denies customers `viewAny`, `view` and `create` **[Runtime: Gate check]**, so they can't open the task list or the create form. `show` doesn't call the policy (L5).
- API: CRUD, soft delete, restore and force delete **[Code]**.

**Incomplete:**
- Nobody can delete a task from the web UI, admins included (L7).
- `priority` and `due_date` appear in the forms and the validation, but they are never stored (L8).
- `show` and `toggleStatus` don't check permissions properly (L5, L6).
- The API has no ownership or role checks (L1).
- The `tasks` rate limiter is defined but never applied (L17).

| Routes | |
|---|---|
| Web (`auth`) | `GET /tasks`, `GET /tasks/create`, `POST /tasks`, `GET /tasks/{task}`, `GET /tasks/{task}/edit`, `PUT /tasks/{task}`, `PATCH /tasks/{task}/toggle`, `DELETE /tasks/{task}` |
| API (`auth:api`) | `/api/tasks` apiResource, `POST /api/tasks/{id}/restore`, `DELETE /api/tasks/{id}/force` |

**Files:**
- Controllers: `app/Http/Controllers/Web/TaskController.php`, `app/Http/Controllers/API/TaskController.php`
- Model and policy: `app/Models/Task.php`, `app/Policies/TaskPolicy.php`
- Request and resources: `app/Http/Requests/TaskRequest.php` (API), `app/Http/Resources/{TaskResource,TaskCollection}.php`
- Views: `resources/views/tasks/{index,create,edit,show}.blade.php`

### 4. Task assignment and responses: Implemented

**What works** **[Code]**:
- **Who can assign:** on the web, the task owner or an admin; through the API, only the owner (L22). Assigning sends `TaskAssigned` to each assignee.
- **Responding:** only an assignee can answer, with `accepted` or `rejected`. The answer is saved in `task_user.status`, and `TaskResponseNotification` is sent to the owner.
- **Assigned tasks list:** each user sees the tasks assigned to them under `my-assigned-tasks`.

None of this was exercised in the browser **[Unverified]**.

| Routes | |
|---|---|
| Web (`auth`) | `GET/POST /tasks/{task}/assign-users`, `GET /my-assigned-tasks`, `POST /tasks/{task}/respond` |
| API (`auth:api`) | `POST /api/tasks/{task}/assign`, `POST /api/tasks/{task}/respond` |

**Files:**
- Controllers: `Web\TaskController@{assignUsersForm,assignUsers,myAssignedTasks,respondToTask}` and the API equivalents
- Views: `resources/views/tasks/{assign-users,assigned}.blade.php`
- Notifications: `app/Notifications/{TaskAssigned,TaskResponseNotification}.php`

### 5. Tags: Implemented, with no authorization

**What works:** create, rename and delete tags, and attach them to tasks **[Code]**.

**Incomplete:** any authenticated user can manage tags, on the web and through the API. `TagPolicy` exists but is never called (L2, L3, L12).

| Routes | |
|---|---|
| Web (`auth`) | `/tags` resource (the controller implements index, store, update and destroy) |
| API (`auth:api`) | `/api/tags` apiResource |

**Files:**
- Controllers: `app/Http/Controllers/Web/TagController.php`, `app/Http/Controllers/API/TagController.php`
- Model and policy: `app/Models/Tag.php`, `app/Policies/TagPolicy.php` (unused)
- Request, resource and view: `app/Http/Requests/TagRequest.php`, `app/Http/Resources/TagResource.php`, `resources/views/tags/index.blade.php`

### 6. Notes: Partial

**What works:** store, update and destroy notes on a task. The web actions redirect back. API CRUD **[Code]**.

**Incomplete:**
- `NoteController@create` returns the view `notes.create`, but no `resources/views/notes/` directory exists (L14).
- There are no ownership or role checks (L2, L3).

| Routes | |
|---|---|
| Web (`auth`) | `/notes` resource |
| API (`auth:api`) | `/api/notes` apiResource |

**Files:**
- Controllers: `app/Http/Controllers/Web/NoteController.php`, `app/Http/Controllers/API/NoteController.php`
- Model: `app/Models/Note.php`
- Requests and resource: `app/Http/Requests/{NoteRequest,StoreNotesRequest,UpdateNotesRequest}.php`, `app/Http/Resources/NoteResource.php`

### 7. User dashboard and in-app notifications: Partial

**What works:**
- The dashboard shows the user's own task counts, total and completed. It rendered for the seeded admin while its `role` was still `customer` **[Runtime]**.
- Users can toggle their own tasks; the ownership check is enforced **[Code]**.
- Users can mark notifications as read, one at a time or all at once, and only their own notifications **[Code]**.

**Incomplete:** the overdue, today's, upcoming and high-priority sections depend on `due_date` and `priority`, which don't exist, so they are always 0 or empty (L8).

| Routes | |
|---|---|
| Web (`auth`) | `GET /dashboard`, `PATCH /dashboard/tasks/{task}/toggle`, `GET /notifications/{notification}/read`, `POST /notifications/mark-all-read` |
| API (`auth:api`) | `GET /api/notifications`, `GET /api/notifications/unread`, `POST /api/notifications/{id}/read`, `DELETE /api/notifications/{id}` |

**Files:**
- Controllers: `app/Http/Controllers/Web/UserDashboardController.php`, `app/Http/Controllers/API/NotificationController.php`
- View: `resources/views/user/index.blade.php`

### 8. Admin analytics, user list and exports: Partial

**What works:**
- `/admin/dashboard` is admin-only and renders Chart.js charts **[Runtime]**.
- `/admin/users` lists users with DataTables **[Runtime]**.
- Excel export of users **[Code]**.
- Per-user PDF through the API, admin-only **[Code]**.

**Incomplete:**
- Analytics counts only the signed-in admin's own tasks, not every task in the system (L9).
- The priority chart is always zero (L8).
- `/admin/users` and `/admin/users/export` have no role check (L4).

| Routes | |
|---|---|
| Web (`auth`) | `GET /admin/dashboard` (`analytics`), `GET /admin/users` (`users.index`), `GET /admin/users/export` (`users.export`) |
| API (`auth:api`) | `GET /api/admin/users/{user}/file` |

**Files:**
- Controllers: `app/Http/Controllers/Web/AdminController.php`, `app/Http/Controllers/API/Admin/UserPdfController.php`
- Export: `app/Exports/UsersExport.php`
- Views: `resources/views/admin/index.blade.php`, `resources/views/users/index.blade.php`, `resources/views/pdf/user.blade.php`
- Unused: `app/Http/Controllers/API/Admin/UserExportController.php` (no route), `app/Policies/AdminPolicy.php`

### 9. Real-time events and broadcasting: Code only

**What's in the code** **[Code]**:
- `API\TaskController@store` fires `TaskCreated` (`ShouldBroadcastNow`).
- The queued listener `NotifyTaskCreated` then sends `TaskCreatedNotification` (database and broadcast).
- Private channels: `App.Models.User.{id}` and `users.{id}`.
- `resources/js/bootstrap.js` configures Echo with Pusher.

**Not verified:** broadcasting was never exercised. It needs `BROADCAST_CONNECTION=pusher`, the `PUSHER_*` keys and a queue worker. The `/api/test-pusher-*` diagnostic routes need no login (L16).

| Routes | |
|---|---|
| API (no auth) | `GET /api/test-pusher-direct`, `GET /api/test-pusher-broadcast`, `GET /api/test-pusher-config` |

**Files:**
- Event and listener: `app/Events/TaskCreated.php`, `app/Listeners/NotifyTaskCreated.php`
- Notification: `app/Notifications/TaskCreatedNotification.php`
- Channels and provider: `routes/channels.php`, `app/Providers/BroadcastServiceProvider.php`
- Controller: `app/Http/Controllers/PusherTestController.php`

### 10. Scheduled verification reminders: Code only

**What's in the code** **[Code]**: once a day, `SendEmailToUnverifiedUsers` (queued) emails `VerifyEmailReminder` to every unverified user. It is scheduled in `routes/console.php`.

**Not verified:** it was never run. It needs the scheduler (`php artisan schedule:work`), a queue worker and mail settings. `MAIL_MAILER=log` writes the emails to the log.

`GET /test-mail` sends the same email for the first user to a fixed test address, and needs no login (L23).

**Files:** `app/Jobs/SendEmailToUnverifiedUsers.php`, `app/Mail/VerifyEmailReminder.php`, `resources/views/emails/verify-reminder.blade.php`

### 11. API documentation: Implemented

**What works:**
- `GET /api/documentation` is registered **[Runtime: `route:list`]**.
- The annotations live in `API\{Auth,Notification,Permission,Role,Tag,Task,User}Controller` **[Code]**.

**Not verified:** the docs were never generated and the Swagger UI page was never opened.

**Files and command:** `config/l5-swagger.php`, `resources/views/vendor/l5-swagger/index.blade.php`; generate with `php artisan l5-swagger:generate`.

### 12. Public landing page: Implemented

**What works:** `GET /` returns `resources/views/index.blade.php` with HTTP 200 **[Runtime: `Feature\ExampleTest`]**.

### 13. Developer tooling: Implemented

**Telescope:** auto-discovered. Its migration isn't in `database/migrations`, so it must be run from the package (L20).

**Debugbar:** renders on every page when `APP_DEBUG=true` **[Code]**.

**Pail:** part of `composer run dev`.

**Tests:** two default tests, both passing (L21) **[Runtime]**.

---

## Known limitations

IDs (L1, L2, …) are referenced from the features above. Line numbers point to the code as it was at review time.

| ID | Limitation | Location | Verification |
|---|---|---|---|
| L1 | The API task endpoints make no ownership or role checks. Any JWT user can show, update, delete, restore or force-delete any task. `index` returns every task, filtered by `user_id` only if one is passed | `app/Http/Controllers/API/TaskController.php` (`index` :69, `show` :122, `update` :212, `destroy` :246, `restore` :256, `forceDelete` :270) | [Code] |
| L2 | The API role, permission, tag and note endpoints make no authorization checks | `app/Http/Controllers/API/{RoleController,PermissionController,TagController,NoteController}.php` | [Code] |
| L3 | The web role, tag and note controllers make no authorization checks, so any logged-in user can manage roles, permissions, tags and notes | `app/Http/Controllers/Web/{RoleController,TagController,NoteController}.php` | [Code] |
| L4 | `/admin/users` and `/admin/users/export` require a login but no role. A `customer` account opened the user list | `routes/web.php:116`, `routes/web.php:118`, `AdminController@showAllusers` / `@export` | List: [Runtime]; export: [Code] |
| L5 | `Web\TaskController@show` only restricts teachers, so a customer can view any task by ID | `app/Http/Controllers/Web/TaskController.php:124` | [Code] |
| L6 | `toggleStatus` checks `Auth::user()->value === 'teacher'`, which should be `->role->value`. The condition is never true, and no policy is called, so any logged-in user can toggle any task | `app/Http/Controllers/Web/TaskController.php:190` | [Code] |
| L7 | `TaskPolicy::delete`, `restore`, `forceDelete` and `assignUsers` compare the enum with a string (`$user->role === 'admin'`), so they always deny. For the seeded admin, the Gate allowed `view` and `update` but denied `delete` and `assignUsers`. As a result, the web `destroy` action returns 403 for everyone. The web `assignUsers` action uses an inline check instead, so it is not affected | `app/Policies/TaskPolicy.php:52`, `:63`, `:72`, `:90` | Gate: [Runtime]; effect on `destroy`: [Code] |
| L8 | `priority` and `due_date` have no columns and are missing from `Task::$fillable`. They are still validated in `Web\TaskController@store`, shown in the task views, and read by the dashboards, which therefore always show 0 or empty | `database/migrations/*_create_tasks_table.php`, `app/Models/Task.php`, `UserDashboardController`, `AdminController@index` | Schema: [Runtime]; effects: [Code] |
| L9 | Admin analytics only counts tasks where `user_id` is the admin. The dashboard showed 0 tasks while the task list had 2 | `app/Http/Controllers/Web/AdminController.php:30` | [Runtime] |
| L10 | The seeder assigns the admin role only through `role_user`, so `users.role` stays `customer` and the seeded admin gets 403 on admin pages. The seeder's `manager` role is not a `UserRole` value | `database/seeders/RolesAndPermissionsSeeder.php:40`, `SampleDataSeeder.php` | [Runtime] |
| L11 | Email verification is not enforced: `verified` middleware is never applied, and registration sends no verification email | `routes/web.php`, `AuthController@register` | [Code] |
| L12 | `AdminPolicy`, `TagPolicy` and `UserPolicy` are never invoked | `app/Policies/*`, `AdminController.php:21` (commented-out `authorize`) | [Code] |
| L13 | The RBAC tables (`roles`, `permissions` and their pivots) are never used for access decisions | `app/Models/User.php` (`hasRole`, `hasPermission`) | [Code] |
| L14 | `NoteController@create` returns `notes.create`, which doesn't exist | `app/Http/Controllers/Web/NoteController.php` | [Code] (file listing; route not requested) |
| L15 | `API\UserController@show` and `@assignRoles` have no routes | `app/Http/Controllers/API/UserController.php:81`, `:122`; `routes/api.php` | [Code] |
| L16 | The `/api/test-pusher-*` routes need no login. **Partly resolved by F09 (`66426bb`):** `test-pusher-config` now answers 404 outside `local`; `test-pusher-direct` and `test-pusher-broadcast` are unchanged | `routes/api.php` | [Code] |
| L17 | The `tasks` rate limiter (2/min) is defined, but no route uses it | `app/Providers/AppServiceProvider.php:32` | [Code] |
| L18 | ~~A global scope eager-loads `tags` and `notes` on every task query~~ **Resolved** by F03 (`4c14c27`) | `app/Models/Task.php` | [Test: `TaskEagerLoadingTest`] |
| L19 | ~~Foreign key columns have no indexes~~ **Resolved** by F05 (`5f5443e`) once the new migration is applied | `database/migrations/2026_12_12_120000_add_foreign_key_indexes.php` | [Test: `ForeignKeyIndexesTest`] |
| L20 | Telescope's migration isn't in `database/migrations`. Without the table, every request logs `no such table: telescope_entries`; 21 such errors were logged before the table was created | `vendor/laravel/telescope/database/migrations` | [Runtime] |
| L21 | Test coverage is minimal: two default `ExampleTest`s (both pass), only `UserFactory` (which doesn't set `role`), and no CI workflow | `tests/`, `database/factories/` | [Runtime] |
| L22 | The two entry points disagree on assignment: the API lets only the owner assign users, while the web lets the owner or an admin | `API\TaskController@assignUsers`, `Web\TaskController@assignUsers` | [Code] |
| L23 | ~~`GET /test-mail` needs no login~~ **Resolved by F09 (`66426bb`):** 404 outside `local`. In `local` it still needs no login and sends `VerifyEmailReminder` with the first user's data to a hard-coded test address | `routes/web.php:171` | [Code] |

## Unverified areas

These were never exercised at runtime, so the statements about them come from the code only:
- API flows, including JWT login and the task, tag, note, role and permission endpoints.
- Task assignment and responses in the browser.
- Tags, notes and roles in the UI.
- Excel export and PDF generation.
- Pusher broadcasting and queued notification delivery.
- The scheduled reminder job.
- The email verification links.
- The Swagger UI.
- The Docker setup.

## Changes after the optimization phase

Verified by PHPUnit (75 tests) and an AFTER benchmark. Details: [IMPROVEMENTS.md](IMPROVEMENTS.md).

| ID | Behaviour now | Commit |
|---|---|---|
| F01 | `/tasks` shows the correct Pending count (one aggregate query) | `e02c28f` |
| F02 | `POST /api/tasks` returns HTTP 201 with the created task | `b22daf7` |
| F04 | Customer dashboard loads at most 5 task models and uses an aggregate query | `fe3ad63` |
| F06 | Admin dashboard statistics, timeline and top tags are computed in SQL | `4c0e4c3` |
| F07 | `GET /api/tasks?tags=1,2` works (also `tags[]=`); invalid values give 422 | `3a89204` |
| F08 | `POST /api/tasks` without a valid title gives 422; partial updates still work | `30c4f9b` |
