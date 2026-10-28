<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminDashboardBannerController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/banners', [AdminDashboardBannerController::class, 'index'])->name('banners');
    Route::put('/banners/{position}', [AdminDashboardBannerController::class, 'save'])
        ->where('position', 'left-top|left-middle|left-bottom|right-top|right-middle|right-bottom')
        ->name('banners.save');
    Route::delete('/banners/{position}', [AdminDashboardBannerController::class, 'destroy'])
        ->where('position', 'left-top|left-middle|left-bottom|right-top|right-middle|right-bottom')
        ->name('banners.destroy');
    Route::get('/announcements', [AdminController::class, 'announcements'])->name('announcements');
    Route::post('/announcements/{type}/{announcement}/suspend', [AdminController::class, 'suspendAnnouncement'])
        ->where(['type' => 'product|service', 'announcement' => '[0-9]+'])
        ->name('announcements.suspend');
    Route::post('/announcements/{type}/{announcement}/restore', [AdminController::class, 'restoreAnnouncement'])
        ->where(['type' => 'product|service', 'announcement' => '[0-9]+'])
        ->name('announcements.restore');
    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::get('/users/{user}', [AdminController::class, 'showUser'])->whereNumber('user')->name('users.show');
    Route::post('/users/{user}/suspend', [AdminController::class, 'suspendUser'])->whereNumber('user')->name('users.suspend');
    Route::post('/users/{user}/restore', [AdminController::class, 'restoreUser'])->whereNumber('user')->name('users.restore');
    Route::get('/logs', [AdminController::class, 'logs'])->name('logs');
    Route::get('/', [AdminController::class, 'index'])->name('dashboard');
});
