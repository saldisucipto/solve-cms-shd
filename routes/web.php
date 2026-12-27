<?php

use App\Modules\Content\Http\Controllers\Frontend\BlogController;
use App\Modules\Content\Http\Controllers\Frontend\HomeController;
use App\Modules\Content\Http\Controllers\Frontend\PageController;
use App\Modules\Taxonomy\Http\Controllers\Frontend\CategoryController;
use App\Modules\Taxonomy\Http\Controllers\Frontend\TagController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

Route::get('category/{slug}', [CategoryController::class, 'show'])->name('category.show');

Route::get('tag/{slug}', [TagController::class, 'show'])->name('tag.show');

Route::fallback(PageController::class);
