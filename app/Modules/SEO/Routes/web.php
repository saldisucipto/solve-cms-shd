<?php

use App\Modules\SEO\Http\Controllers\Admin\SeoController;
use App\Modules\SEO\Http\Controllers\Admin\SeoRedirectController;
use App\Modules\SEO\Http\Controllers\Admin\SeoThemeContentController;
use App\Modules\SEO\Http\Controllers\RobotsController;
use App\Modules\SEO\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web'])->group(function (): void {
    Route::get('sitemap.xml', [SitemapController::class, 'index'])->name('seo.sitemap');
    Route::get('sitemap/{page}.xml', [SitemapController::class, 'chunk'])->whereNumber('page')->name('seo.sitemap.chunk');
    Route::get('robots.txt', RobotsController::class)->name('seo.robots');
});

Route::middleware(['web', 'auth', 'active'])
    ->prefix('admin/settings/seo')
    ->name('admin.seo.')
    ->group(function (): void {
        Route::get('/', [SeoController::class, 'edit'])->name('settings');
        Route::put('/', [SeoController::class, 'update'])->name('settings.update');
        Route::get('redirects', [SeoRedirectController::class, 'index'])->name('redirects.index');
        Route::get('redirects/create', [SeoRedirectController::class, 'create'])->name('redirects.create');
        Route::post('redirects', [SeoRedirectController::class, 'store'])->name('redirects.store');
        Route::get('redirects/{redirect}/edit', [SeoRedirectController::class, 'edit'])->name('redirects.edit');
        Route::put('redirects/{redirect}', [SeoRedirectController::class, 'update'])->name('redirects.update');
        Route::delete('redirects/{redirect}', [SeoRedirectController::class, 'destroy'])->name('redirects.destroy');
        Route::get('theme-content', [SeoThemeContentController::class, 'index'])->name('theme-content.index');
        Route::get('theme-content/{type}/{slug}/edit', [SeoThemeContentController::class, 'edit'])->name('theme-content.edit');
        Route::post('theme-content', [SeoThemeContentController::class, 'update'])->name('theme-content.update');
    });
