<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;


Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);

Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
Route::post('/register', [AuthController::class, 'register']);

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');



Route::get('/', [App\Http\Controllers\Controller::class, 'showNotifications'])->middleware('auth:web');

//swagger api
// asign the task to user
// user can accept or reject the task

// ==========================================================================


//live traking for task (commented or not)
//email
//make the blade
//dashboard for admin
//docker
//aws for files
//Rate Limiting
//Testing & Quality
//Charts



