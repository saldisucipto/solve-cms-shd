<?php

use App\Modules\Dashboard\Http\Controllers\Admin\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'active'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/', fn () => redirect()->route('admin.dashboard'))->name('home');

        Route::get('dashboard', DashboardController::class)->name('dashboard');
    });
