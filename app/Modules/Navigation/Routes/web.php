<?php

use App\Modules\Navigation\Http\Controllers\Admin\MenuController;
use App\Modules\Navigation\Http\Controllers\Admin\MenuItemController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'active'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::resource('menus', MenuController::class)->except('show');

        Route::post('menus/{menu}/items', [MenuItemController::class, 'store'])->name('menus.items.store');
        Route::get('menus/{menu}/items/{item}/edit', [MenuItemController::class, 'edit'])->name('menus.items.edit');
        Route::put('menus/{menu}/items/{item}', [MenuItemController::class, 'update'])->name('menus.items.update');
        Route::delete('menus/{menu}/items/{item}', [MenuItemController::class, 'destroy'])->name('menus.items.destroy');
        Route::post('menus/{menu}/items/{item}/move/{direction}', [MenuItemController::class, 'move'])->name('menus.items.move');
    });
