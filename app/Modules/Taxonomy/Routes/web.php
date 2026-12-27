<?php

use App\Modules\Taxonomy\Http\Controllers\Admin\CategoryController;
use App\Modules\Taxonomy\Http\Controllers\Admin\TagController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'active'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::resource('categories', CategoryController::class)->except('show');
        Route::resource('tags', TagController::class)->except('show');
    });
