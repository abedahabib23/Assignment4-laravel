# Features

A feature-by-feature map of the Laravel Task Management System: what each feature does, where its code lives, its routes, and the stack it depends on.

**Stack at a glance:**
- **Backend:** Laravel 12 on PHP ^8.2.
- **Web UI:** Blade with Bootstrap 5, jQuery DataTables and Chart.js, all loaded from CDNs. Vite bundles `resources/js` only.
- **Database:** SQLite by default.
- **Auth:**
  - Web: session guard `web`.
  - API: JWT guard `api` (tymon/jwt-auth).
- **Queue and cache:** the `database` driver.
- **Broadcasting:** Pusher (`log` by default).
- **Exports:** maatwebsite/excel for Excel, barryvdh/laravel-dompdf for PDF.
- **API docs:** darkaonline/l5-swagger.
- **Dev tools:** Telescope, Debugbar, Pail.

The app has two entry points that share models, policies and notifications, but each has its own controllers:
- Web: `routes/web.php` → `app/Http/Controllers/Web/*` plus `AuthController`.
- API: `routes/api.php` → `app/Http/Controllers/API/*`.

---

## 1. Authentication

**Web (session):** login, registration, logout and email verification. After login, `AuthController` redirects by role:
- `admin` → `analytics`
- `teacher` → `tasks.index`
- `customer` → `dashboard`

**API (JWT):** register, login, logout, token refresh, and current user. The API controller carries Swagger annotations.

| Routes | |
|---|---|
| Web | `GET/POST /login`, `GET/POST /register` (guest), `POST /logout`, `GET /email/verify`, `GET /email/verify/{id}/{hash}` (signed), `POST /email/verification-notification` |
| API | `POST /api/auth/register`, `POST /api/auth/login`, `POST /api/auth/logout`, `POST /api/auth/refresh`, `GET /api/auth/me` (last three need `auth:api`) |

**Files:**
- Controllers: `app/Http/Controllers/AuthController.php`, `app/Http/Controllers/API/AuthController.php`
- Views: `resources/views/auth/{login,register,verify-email}.blade.php`
- Model and config: `app/Models/User.php` (implements `JWTSubject`, `MustVerifyEmail`), `config/auth.php`, `config/jwt.php`

**Needs:** `JWT_SECRET` in `.env`, set by `php artisan jwt:secret`.

## 2. Roles and permissions

There are two separate role mechanisms:
- **Role column, used for access checks:** `users.role` is cast to `App\Enums\UserRole` (`admin`, `teacher`, `customer`; default `customer`). Policies, `AdminController` and the login redirect all check this column.
- **RBAC tables, managed but never checked:** `roles`, `permissions`, `role_user` and `permission_role`. They can be created, edited and assigned through the web and the API, but no access check reads them.

| Routes | |
|---|---|
| Web | `/roles` resource (index, create, store, edit, update, destroy), `GET/PUT /roles/{role}/permissions` |
| API | `/api/roles` CRUD, `POST /api/roles/{role}/permissions`, `/api/permissions` CRUD, `GET /api/users` |

**Files:**
- Controllers: `app/Http/Controllers/Web/RoleController.php`, `app/Http/Controllers/API/{RoleController,PermissionController,UserController}.php`
- Models: `app/Models/{Role,Permission}.php`, plus `User::roles()` and `User::hasRole()`
- Enum: `app/Enums/UserRole.php`
- Views: `resources/views/roles/*`
- Seeder: `database/seeders/RolesAndPermissionsSeeder.php`

**Notes:**
- The seeder gives the admin its role through `role_user` only. The `users.role` column stays `customer` until you set it by hand.
- The seeder's `manager` role has no matching enum value.

## 3. Task management

Full CRUD for tasks:
- Filter by status, search, and sort by date.
- Toggle completion.
- Tag tasks (many-to-many).
- Soft delete. The API also has restore and force-delete.

The tasks list shows all tasks to admins and only their own tasks to teachers (`TaskController@index`). Authorization goes through `TaskPolicy` (`authorize('viewAny', …)` and the other abilities).

| Routes | |
|---|---|
| Web (`auth`) | `GET /tasks`, `GET /tasks/create`, `POST /tasks`, `GET /tasks/{task}`, `GET /tasks/{task}/edit`, `PUT /tasks/{task}`, `PATCH /tasks/{task}/toggle`, `DELETE /tasks/{task}` |
| API (`auth:api`) | `/api/tasks` apiResource, `POST /api/tasks/{id}/restore`, `DELETE /api/tasks/{id}/force` |

**Files:**
- Controllers: `app/Http/Controllers/Web/TaskController.php`, `app/Http/Controllers/API/TaskController.php`
- Model: `app/Models/Task.php` (uses `SoftDeletes`)
- Policy: `app/Policies/TaskPolicy.php`
- Requests and resources: `app/Http/Requests/TaskRequest.php`, `app/Http/Resources/{TaskResource,TaskCollection}.php`
- Views: `resources/views/tasks/{index,create,edit,show}.blade.php`

**Tables:** `tasks` (`title`, `description`, `is_completed`, `user_id`, `deleted_at`) and `tag_task`.

**Notes:**
- The web form and its validation accept `priority` and `due_date`, but the `tasks` table has no such columns and `Task::$fillable` doesn't include them, so both values are dropped.
- A `tasks` rate limiter (2/min) is defined in `AppServiceProvider` but no route applies it.
- `TaskPolicy` compares `$user->role === 'admin'`, but `role` is cast to the `UserRole` enum, so a string comparison like this is always false. Controllers that check `$user->role->value` behave differently from the policy.

## 4. Task assignment and responses

The task owner or an admin assigns users to a task. Each assignee sees the task under "my assigned tasks" and answers **accepted** or **rejected**, which is stored in the pivot. Assigning a user sends them `TaskAssigned`; a response sends the owner `TaskResponseNotification`.

| Routes | |
|---|---|
| Web | `GET/POST /tasks/{task}/assign-users`, `GET /my-assigned-tasks`, `POST /tasks/{task}/respond` |
| API | `POST /api/tasks/{task}/assign`, `POST /api/tasks/{task}/respond` |

**Files:**
- Controllers: `Web/TaskController@{assignUsersForm,assignUsers,myAssignedTasks,respondToTask}` and the API equivalents
- Views: `resources/views/tasks/{assign-users,assigned}.blade.php`
- Notifications: `app/Notifications/{TaskAssigned,TaskResponseNotification}.php`

**Table:** `task_user` (`task_id`, `user_id`, `status` enum `pending|accepted|rejected`).

## 5. Tags

Create, rename and delete tags, and attach them to tasks.

| Routes | |
|---|---|
| Web | `/tags` resource (the controller implements index, store, update and destroy) |
| API | `/api/tags` apiResource |

**Files:**
- Controllers: `app/Http/Controllers/Web/TagController.php`, `app/Http/Controllers/API/TagController.php`
- Model: `app/Models/Tag.php`
- Policy: `app/Policies/TagPolicy.php`
- Request and resource: `app/Http/Requests/TagRequest.php`, `app/Http/Resources/TagResource.php`
- View: `resources/views/tags/index.blade.php`

**Tables:** `tags` and `tag_task`.

## 6. Notes

Text notes attached to a task (`Task hasMany Note`).

| Routes | |
|---|---|
| Web | `/notes` resource (store, update and destroy redirect back) |
| API | `/api/notes` apiResource |

**Files:**
- Controllers: `app/Http/Controllers/Web/NoteController.php`, `app/Http/Controllers/API/NoteController.php`
- Model: `app/Models/Note.php`
- Requests and resource: `app/Http/Requests/{NoteRequest,StoreNotesRequest,UpdateNotesRequest}.php`, `app/Http/Resources/NoteResource.php`

**Table:** `notes` (`task_id`, `content`; cascade delete).

**Note:** `NoteController@create` returns `view('notes.create')`, but no `resources/views/notes/` directory exists.

## 7. User dashboard and in-app notifications

A personal dashboard showing:
- Task counts (total, completed, in progress, overdue)
- Today's and upcoming tasks
- High-priority tasks
- Notifications

Users can also mark tasks done and mark notifications read, one at a time or all at once.

| Routes | |
|---|---|
| Web (`auth`) | `GET /dashboard`, `PATCH /dashboard/tasks/{task}/toggle`, `GET /notifications/{notification}/read`, `POST /notifications/mark-all-read` |
| API | `GET /api/notifications`, `GET /api/notifications/unread`, `POST /api/notifications/{id}/read`, `DELETE /api/notifications/{id}` |

**Files:**
- Controllers: `app/Http/Controllers/Web/UserDashboardController.php`, `app/Http/Controllers/API/NotificationController.php`
- View: `resources/views/user/index.blade.php`

**Table:** `notifications` (Laravel database notifications).

## 8. Admin analytics, user list and exports

- **Analytics:** Chart.js charts of task status distribution and a priority breakdown. Only `admin` can open it; the check is inline in the controller.
- **User list:** a DataTables page of all users.
- **Exports:** an Excel export of users, and a per-user PDF through the API.

| Routes | |
|---|---|
| Web | `GET /admin/dashboard` (`analytics`), `GET /admin/users` (`users.index`), `GET /admin/users/export` (`users.export`) |
| API | `GET /api/admin/users/{user}/file` (PDF) |

**Files:**
- Controllers: `app/Http/Controllers/Web/AdminController.php`, `app/Http/Controllers/API/Admin/{UserPdfController,UserExportController}.php`
- Export and policy: `app/Exports/UsersExport.php`, `app/Policies/AdminPolicy.php`
- Views: `resources/views/admin/index.blade.php`, `resources/views/users/index.blade.php`, `resources/views/pdf/user.blade.php`

**Note:** `/admin/users` and `/admin/users/export` need a login but have no role check. A `customer` account can open the user list.

## 9. Real-time events and broadcasting

Creating a task through the API fires `TaskCreated`, which broadcasts immediately (`ShouldBroadcastNow`). The queued listener `NotifyTaskCreated` then notifies the task owner with `TaskCreatedNotification` (database + broadcast). Private channels are `App.Models.User.{id}` and `users.{id}`. Pusher diagnostic routes are also included.

| Routes | |
|---|---|
| API (no auth) | `GET /api/test-pusher-direct`, `GET /api/test-pusher-broadcast`, `GET /api/test-pusher-config` |

**Files:**
- Event and listener: `app/Events/TaskCreated.php`, `app/Listeners/NotifyTaskCreated.php`
- Notification: `app/Notifications/TaskCreatedNotification.php`
- Channels and provider: `routes/channels.php`, `app/Providers/BroadcastServiceProvider.php`
- Controller: `app/Http/Controllers/PusherTestController.php`
- Front end: `resources/js/bootstrap.js` (Echo setup)

**Needs:**
- `BROADCAST_CONNECTION=pusher` and the `PUSHER_*` keys for real broadcasting.
- A running queue worker for the queued notifications and the listener (`composer run dev` starts one).

## 10. Scheduled verification reminders

Every day, emails a reminder to users who haven't verified their email address.

**Files:**
- Job: `app/Jobs/SendEmailToUnverifiedUsers.php`
- Mail and view: `app/Mail/VerifyEmailReminder.php`, `resources/views/emails/verify-reminder.blade.php`
- Schedule: `routes/console.php` (`Schedule::job(...)->daily()`)

**Needs:** the scheduler running (`php artisan schedule:work` locally), a queue worker, and mail settings. `MAIL_MAILER=log` writes the emails to the log instead.

## 11. API documentation

Swagger/OpenAPI docs are generated from annotations in the API controllers.

**Route:** `GET /api/documentation`

**Files:**
- Config: `config/l5-swagger.php`
- View: `resources/views/vendor/l5-swagger/index.blade.php`

**Command:** `php artisan l5-swagger:generate`

## 12. Public landing page

**Route:** `GET /` → `resources/views/index.blade.php` ("TaskMaster" landing page).

## 13. Developer tooling and deployment

| Tool | Notes |
|---|---|
| Laravel Telescope | Auto-discovered. Its migration is not published to `database/migrations`; run `php artisan migrate --path=vendor/laravel/telescope/database/migrations` |
| Laravel Debugbar | Shown on every page when `APP_DEBUG=true` |
| Laravel Pail | Part of `composer run dev` |
| Docker | `Dockerfile`, `docker-compose.yml` |
| Tests | PHPUnit, in-memory SQLite (`phpunit.xml`). Only the default `ExampleTest` files exist |
