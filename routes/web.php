<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;


Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);

Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
Route::post('/register', [AuthController::class, 'register']);

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');



Route::get('/', [App\Http\Controllers\Controller::class, 'showNotifications'])->middleware('auth:web');

Route::get('/users', function () {
    return view('users.index');
});

Route::get('/tasks', function () {
    return view('tasks.index');
});

Route::get('/roles', function () {
    return view('roles.index');
});

Route::get('/charts', function () {
    return view('admin.charts');
});




// User Dashboard


Route::get('/user-dashboard', function () {
    return view('user.index');
});


Route::get('test' , function(){
    return view('notifications');
});

// Done

// swagger api
// asign the task to user
// user can accept or reject the task
// docker
// Rate Limiting
// Generate file for users



// ==========================================================================


// live traking for task (compleated or not)
// make the blade for task , notes
// dashboard for admin

// aws for files
// Charts
// gernerate excel for all users

// ==========================================================================


// In the last


// email
// Testing & Quality


