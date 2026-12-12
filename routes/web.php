<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Web\AdminController;
use App\Http\Controllers\Web\NoteController;
use App\Http\Controllers\Web\RoleController;
use App\Http\Controllers\Web\TagController;
use App\Http\Controllers\Web\TaskController;
use App\Http\Controllers\Web\UserDashboardController;
use App\Mail\VerifyEmailReminder;
use App\Models\User;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;


Route::get('/login', [AuthController::class, 'showLoginForm'])
->middleware('guest')
->name('login');
Route::post('/login', [AuthController::class, 'login']);

Route::get('/register', [AuthController::class, 'showRegisterForm'])
->middleware('guest')
->name('register');

Route::post('/register', [AuthController::class, 'register']);

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');



// Must be inside auth middleware
Route::middleware(['auth'])->group(function () {

    // Show verification notice
    Route::get('/email/verify', function () {
        return view('auth.verify-email'); // create this view
    })->name('verification.notice');

    // Handle verification
    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill(); // Marks email as verified
        return redirect('/home'); // or wherever you want
    })->middleware(['signed'])->name('verification.verify');

    // Resend verification
    Route::post('/email/verification-notification', function (Request $request) {
        $request->user()->sendEmailVerificationNotification();
        return back()->with('message', 'Verification link sent!');
    })->name('verification.send');
});

// Route::get('/', [App\Http\Controllers\Controller::class, 'showNotifications'])->middleware('auth:web');


// Route::get('/users', function () {
//     return view('users.index');
// });

// Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');



Route::get('/roles', function () {
    return view('roles.index');
});

// Route::get('/admin', function () {
//     return view('admin.charts');
// });


// Route::get('/tasks', function () {
//     return view('tasks.index');
// });

Route::middleware(['auth'])->group(function () {

   // User Dashboard
     // Dashboard
    Route::get('/dashboard', [UserDashboardController::class, 'index'])->name('dashboard');
    Route::patch('/dashboard/tasks/{task}/toggle', [UserDashboardController::class, 'toggleTask'])->name('dashboard.toggle');



    // Admin Dashboard
        Route::get('/admin/dashboard', [AdminController::class, 'index'])->name('analytics');




    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::get('/tasks/create', [TaskController::class, 'create'])->name('tasks.create');
    Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
    Route::get('/tasks/{task}/edit', [TaskController::class, 'edit'])->name('tasks.edit');
    Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::patch('/tasks/{task}/toggle', [TaskController::class, 'toggleStatus'])->name('tasks.toggle');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');


     // Task assignment routes
        Route::get('/tasks/{task}/assign-users', [TaskController::class, 'assignUsersForm'])->name('tasks.assign-users-form');

        Route::post('/tasks/{task}/assign-users', [TaskController::class, 'assignUsers'])->name('tasks.assign-users');

        Route::get('/my-assigned-tasks', [TaskController::class, 'myAssignedTasks'])->name('tasks.assigned');

        Route::post('/tasks/{task}/respond', [TaskController::class, 'respondToTask'])->name('tasks.respond');




Route::resource('notes', NoteController::class);

Route::get('/admin/users', [AdminController::class, 'showAllUsers'])->name('users.index');

Route::get('/admin/users/export', [AdminController::class, 'export'])->name('users.export');








Route::resource('tags', TagController::class);





// Notification routes
    Route::get('/notifications/{notification}/read', [UserDashboardController::class, 'markAsRead'])
        ->name('notifications.read');
    Route::post('/notifications/mark-all-read', [UserDashboardController::class, 'markAllAsRead'])
        ->name('notifications.markAllRead');



 // Roles management
    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create');
    Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
    Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
    Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');

    // Permissions management
    Route::get('/roles/{role}/permissions', [RoleController::class, 'permissions'])->name('roles.permissions');
    Route::put('/roles/{role}/permissions', [RoleController::class, 'updatePermissions'])->name('roles.updatePermissions');
});





// User Dashboard


// Route::get('/user-dashboard', function () {
//     return view('user.index');
// })->name('user.dashboard');


Route::get('/' , function(){
    return view('index');
});


// Development-only diagnostic: it sends an email, so it exists only in the local environment (F09).
Route::get('/test-mail', function() {
    $user = User::first();
    Mail::to('test@example.com')->send(new VerifyEmailReminder($user));
    return 'Mail sent!';
})->middleware(\App\Http\Middleware\EnsureLocalEnvironment::class);


// Done

// swagger api
// asign the task to user
// user can accept or reject the task
// docker
// Rate Limiting
// Generate file for users

// make the blade for task
// dashboard for admin

// make blade for notes , tags

// make excel file in admin dashboard

// when assign user to task send notification
// show notifications in dialog in user-dashboard

// Charts

// email when user not verified (jobs)

// make full swager
