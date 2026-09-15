<?php

use App\Http\Controllers\SellerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MercadoPagoOAuthController;
use Illuminate\Support\Facades\Route;

// Rotas da Área do Vendedor e Dashboard

Route::middleware(['auth'])->group(function () {
    // Dashboard unificada de vitrine
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Rotas da Área do Vendedor
    Route::get('/seller', [SellerController::class, 'index'])->name('seller.index');
    Route::get('/seller/mercado-pago/connect', [MercadoPagoOAuthController::class, 'connect'])
        ->name('seller.mercadopago.connect');
    Route::get('/seller/create', [SellerController::class, 'create'])->name('seller.create');
    Route::post('/seller/store', [SellerController::class, 'store'])->name('seller.store');

    Route::get('/seller/product/{product}/edit', [SellerController::class, 'editProduct'])->name('seller.product.edit');
    Route::put('/seller/product/{product}', [SellerController::class, 'updateProduct'])->name('seller.product.update');
    Route::delete('/seller/product/{product}', [SellerController::class, 'destroyProduct'])->name('seller.product.destroy');

    Route::get('/seller/service/{service}/edit', [SellerController::class, 'editService'])->name('seller.service.edit');
    Route::put('/seller/service/{service}', [SellerController::class, 'updateService'])->name('seller.service.update');
    Route::delete('/seller/service/{service}', [SellerController::class, 'destroyService'])->name('seller.service.destroy');
});

Route::get('/seller/mercado-pago/callback', [MercadoPagoOAuthController::class, 'callback'])
    ->name('seller.mercadopago.callback');
