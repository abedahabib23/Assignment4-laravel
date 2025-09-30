<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;


Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);

Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
Route::post('/register', [AuthController::class, 'register']);

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');



Route::get('/', [App\Http\Controllers\Controller::class, 'showNotifications'])->middleware('auth:web');



// Done

// swagger api
// asign the task to user
// user can accept or reject the task
// docker
// Rate Limiting
// Generate file for users



// ==========================================================================

// Working on it



// live traking for task (compleated or not)
// make the blade for task , notes 
// dashboard for admin
// aws for files
// Testing & Quality
// Charts
// gernerate excel for all users

// ==========================================================================


// In the last


// email

