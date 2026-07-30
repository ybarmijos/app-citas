<?php

use Illuminate\Support\Facades\Route;
use Src\Auth\Application\Controllers\WebAuthController;
use Src\Auth\Application\Controllers\UserManagementController;

Route::middleware('guest')->group(function () {
    Route::get('/', function () {
        return redirect()->route('login');
    });

    Route::get('/login', [WebAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [WebAuthController::class, 'login'])
        ->middleware('throttle:5,1');

    Route::get('/register', [WebAuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [WebAuthController::class, 'register'])
        ->middleware('throttle:3,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [WebAuthController::class, 'logout'])->name('logout');

    Route::prefix('admin')->name('admin.')->middleware('role:administrador')->group(function () {
        Route::get('/users', [UserManagementController::class, 'index'])
            ->middleware('permission:users.view')
            ->name('users.index');
        Route::patch('/users/{user}/status', [UserManagementController::class, 'updateStatus'])
            ->middleware('permission:users.update_status')
            ->name('users.status');
        Route::patch('/users/{user}/role', [UserManagementController::class, 'updateRole'])
            ->middleware('permission:users.assign_role')
            ->name('users.role');
    });
});
