<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SellerController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth'])->group(function () {
    // Dashboard unificada de vitrine
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Rotas da Área do Vendedor
    Route::get('/seller', [SellerController::class, 'index'])->name('seller.index');
    Route::get('/seller/create', [SellerController::class, 'create'])->name('seller.create');
    Route::post('/seller/store', [SellerController::class, 'store'])->name('seller.store');
    Route::get('/seller/{product}/edit', [SellerController::class, 'edit'])->name('seller.edit');
    Route::put('/seller/{product}', [SellerController::class, 'update'])->name('seller.update');
    Route::delete('/seller/{product}', [SellerController::class, 'destroy'])->name('seller.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';
