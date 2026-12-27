<?php

use App\Modules\Users\Http\Controllers\Admin\AuthController;
use App\Modules\Users\Http\Controllers\Admin\ProfileController;
use App\Modules\Users\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::middleware('guest')->group(function (): void {
            Route::get('login', [AuthController::class, 'showLogin'])->name('login');
            Route::post('login', [AuthController::class, 'store'])->name('login.store');
        });

        Route::post('logout', [AuthController::class, 'destroy'])
            ->middleware('auth')
            ->name('logout');

        Route::middleware(['auth', 'active'])->group(function (): void {
            Route::resource('users', UserController::class)->except('show');

            Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
            Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
            Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
        });
    });
