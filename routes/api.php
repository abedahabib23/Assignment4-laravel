<?php

use App\Http\Controllers\API\Admin\UserPdfController;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\NoteController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\API\PermissionController;
use App\Http\Controllers\API\RoleController;
use App\Http\Controllers\API\TagController;
use App\Http\Controllers\API\TagsController;
use App\Http\Controllers\API\TaskController;
use App\Http\Controllers\API\UserController;
use App\Jobs\SendEmailToUnverifiedUsers;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Authentication
Route::group(['prefix' => 'auth'], function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:api');
    Route::post('refresh', [AuthController::class, 'refresh'])->middleware('auth:api');
    Route::get('me', [AuthController::class, 'me'])->middleware('auth:api');
});



Route::middleware(['auth:api'])->group(function () {

        // Roles
    Route::get('roles', [RoleController::class, 'index']);
    Route::post('roles', [RoleController::class, 'store']);
    Route::get('roles/{role}', [RoleController::class, 'show']);
    Route::put('roles/{role}', [RoleController::class, 'update']);
    Route::delete('roles/{role}', [RoleController::class, 'destroy']);

    // Assign Permissions to Role
    Route::post('roles/{role}/permissions', [RoleController::class, 'assignPermissions']);

    // Permissions
    Route::get('permissions', [PermissionController::class, 'index']);
    Route::post('permissions', [PermissionController::class, 'store']);
    Route::get('permissions/{permission}', [PermissionController::class, 'show']);
    Route::put('permissions/{permission}', [PermissionController::class, 'update']);
    Route::delete('permissions/{permission}', [PermissionController::class, 'destroy']);



 // Notes & Tags
Route::apiResource('notes', NoteController::class);
Route::apiResource('tags', TagController::class);



// Route::middleware('throttle:5,1')->group(function () {
// Tasks
Route::apiResource('tasks', TaskController::class);
Route::post('tasks/{id}/restore', [TaskController::class, 'restore']);
Route::delete('tasks/{id}/force', [TaskController::class, 'forceDelete']);
Route::post('/tasks/{task}/assign', [TaskController::class, 'assignUsers'])
    ->middleware('auth:api');
Route::post('/tasks/{task}/respond', [TaskController::class, 'respondToTask']);

// });


 // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread', [NotificationController::class, 'unread']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);



// Generate PDF for User (Admin Only)
    Route::get('admin/users/{user}/file', [UserPdfController::class, 'generate']);
    Route::get('users',[UserController::class ,'index']);

});




// Test Pusher
// Development-only diagnostics (F09): they contact Pusher or dump broadcasting configuration, so they exist only in the local environment.
Route::get('/test-pusher-direct', [App\Http\Controllers\PusherTestController::class, 'testDirect'])
    ->middleware(App\Http\Middleware\EnsureLocalEnvironment::class);
Route::get('/test-pusher-broadcast', [App\Http\Controllers\PusherTestController::class, 'testBroadcast'])
    ->middleware(App\Http\Middleware\EnsureLocalEnvironment::class);
Route::get('/test-pusher-config', [App\Http\Controllers\PusherTestController::class, 'checkConfig'])
    ->middleware(App\Http\Middleware\EnsureLocalEnvironment::class);




// Route::get('/send-unverified-emails', function () {
//     SendEmailToUnverifiedUsers::dispatch(); // Dispatch the job immediately
//     return redirect()->back()->with('success', 'Job dispatched successfully!');
// })->name('send-unverified-emails');
