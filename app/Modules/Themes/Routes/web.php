<?php

use App\Modules\Themes\Http\Controllers\Admin\ThemeController;
use App\Modules\Themes\Http\Controllers\Admin\ThemeCustomizeController;
use App\Modules\Themes\Http\Controllers\Admin\ThemePreviewController;
use App\Modules\Themes\Http\Controllers\Frontend\ThemeContactController;
use App\Modules\Themes\Http\Controllers\Frontend\ThemeServiceController;
use App\Modules\Themes\Http\Controllers\Frontend\ThemeSitemapController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'active'])
    ->prefix('admin/appearance')
    ->name('admin.')
    ->group(function (): void {
        Route::get('themes', [ThemeController::class, 'index'])->name('themes.index');
        Route::post('themes', [ThemeController::class, 'install'])->name('themes.install');
        Route::get('themes/{theme}', [ThemeController::class, 'show'])->name('themes.show');
        Route::get('themes/{theme}/screenshot', [ThemeController::class, 'screenshot'])->name('themes.screenshot');
        Route::post('themes/{theme}/activate', [ThemeController::class, 'activate'])->name('themes.activate');
        Route::post('themes/{theme}/update', [ThemeController::class, 'update'])->name('themes.update');
        Route::get('themes/{theme}/export', [ThemeController::class, 'export'])->name('themes.export');
        Route::delete('themes/{theme}', [ThemeController::class, 'destroy'])->name('themes.destroy');
        Route::post('themes/{theme}/backups', [ThemeController::class, 'backup'])->name('themes.backups.store');
        Route::post('themes/{theme}/backups/{backup}/restore', [ThemeController::class, 'restore'])->name('themes.backups.restore');
        Route::get('themes/{theme}/customize', [ThemeCustomizeController::class, 'settings'])->name('themes.customize');
        Route::put('themes/{theme}/customize/settings', [ThemeCustomizeController::class, 'updateSettings'])->name('themes.customize.settings');
        Route::get('themes/{theme}/customize/sections', [ThemeCustomizeController::class, 'sections'])->name('themes.customize.sections');
        Route::put('themes/{theme}/customize/sections', [ThemeCustomizeController::class, 'updateSections'])->name('themes.customize.sections.update');
        Route::post('themes/{theme}/customize/publish', [ThemeCustomizeController::class, 'publish'])->name('themes.customize.publish');
        Route::post('themes/{theme}/customize/settings/reset', [ThemeCustomizeController::class, 'resetSettings'])->name('themes.customize.settings.reset');
        Route::post('themes/{theme}/customize/sections/reset', [ThemeCustomizeController::class, 'resetSections'])->name('themes.customize.sections.reset');
    });

Route::middleware(['web', 'auth', 'active', 'signed'])
    ->get('admin/appearance/themes/{theme}/preview', [ThemePreviewController::class, 'show'])
    ->name('admin.themes.preview');

Route::middleware(['web'])->group(function (): void {
    Route::get('services/{slug}', ThemeServiceController::class)->name('theme.service.show');
    Route::post('contact', ThemeContactController::class)->middleware('throttle:5,1')->name('theme.contact.submit');
    Route::get('sitemap.xml', ThemeSitemapController::class)->name('theme.sitemap');
});
