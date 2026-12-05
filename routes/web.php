<?php

use App\Http\Controllers\BuilderController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BusinessController::class, 'create'])->name('home');
Route::post('/businesses', [BusinessController::class, 'store'])->middleware('throttle:10,1')->name('businesses.store');

// Builder (owned via the secret edit token in the URL)
Route::prefix('b/{business:edit_token}')->group(function () {
    Route::get('/', [BuilderController::class, 'edit'])->name('builder.edit');
    Route::get('/progress', [BuilderController::class, 'progress'])->name('builder.progress');
    Route::get('/status', [BuilderController::class, 'status'])->name('builder.status');
    Route::get('/preview', [SiteController::class, 'preview'])->name('builder.preview');

    Route::put('/sections/{key}', [BuilderController::class, 'updateSection'])->name('builder.section.update');
    Route::post('/sections/{key}/regenerate', [BuilderController::class, 'regenerateSection'])
        ->middleware('throttle:15,1')->name('builder.section.regenerate');
    Route::post('/regenerate-all', [BuilderController::class, 'regenerateAll'])
        ->middleware('throttle:5,1')->name('builder.regenerate');

    Route::put('/settings', [BuilderController::class, 'updateSettings'])->name('builder.settings');
    Route::post('/publish', [BuilderController::class, 'publish'])->name('builder.publish');
    Route::post('/unpublish', [BuilderController::class, 'unpublish'])->name('builder.unpublish');
});

// Public published websites
Route::get('/s/{slug}', [SiteController::class, 'show'])->name('site.show');
