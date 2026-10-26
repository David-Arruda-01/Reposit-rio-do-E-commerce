<?php

use App\Http\Controllers\SellerController;
use App\Http\Controllers\FeaturedAnnouncementController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MercadoPagoConnectionController;
use App\Http\Controllers\SellerRefundController;
use Illuminate\Support\Facades\Route;

// Rotas da Área do Vendedor e Dashboard

Route::middleware(['auth'])->group(function () {
    // Dashboard unificada de vitrine
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Rotas da Área do Vendedor
    Route::get('/seller', [SellerController::class, 'index'])->name('seller.index');
    Route::get('/seller/mercado-pago/connect', [MercadoPagoConnectionController::class, 'connect'])
        ->name('seller.mercado-pago.connect');
    Route::delete('/seller/mercado-pago/disconnect', [MercadoPagoConnectionController::class, 'disconnect'])
        ->name('seller.mercado-pago.disconnect');
    Route::post('/seller/orders/{order}/refund', [SellerRefundController::class, 'refund'])
        ->name('seller.orders.refund');
    Route::get('/seller/create', [SellerController::class, 'create'])->name('seller.create');
    Route::post('/seller/store', [SellerController::class, 'store'])->name('seller.store');

    Route::get('/seller/{type}/{announcement}/featured', [FeaturedAnnouncementController::class, 'create'])
        ->where(['type' => 'product|service', 'announcement' => '[0-9]+'])
        ->name('seller.featured.create');
    Route::post('/seller/{type}/{announcement}/featured', [FeaturedAnnouncementController::class, 'store'])
        ->where(['type' => 'product|service', 'announcement' => '[0-9]+'])
        ->name('seller.featured.store');
    Route::post('/seller/{type}/{announcement}/featured/cancel', [FeaturedAnnouncementController::class, 'cancel'])
        ->where(['type' => 'product|service', 'announcement' => '[0-9]+'])
        ->name('seller.featured.cancel');
    Route::get('/seller/featured-payments/{payment}', [FeaturedAnnouncementController::class, 'checkout'])
        ->whereNumber('payment')
        ->name('seller.featured.checkout');
    Route::post('/seller/featured-payments/{payment}/simulate', [FeaturedAnnouncementController::class, 'simulate'])
        ->whereNumber('payment')
        ->name('seller.featured.simulate');

    Route::get('/seller/product/{product}/edit', [SellerController::class, 'editProduct'])->name('seller.product.edit');
    Route::put('/seller/product/{product}', [SellerController::class, 'updateProduct'])->name('seller.product.update');
    Route::delete('/seller/product/{product}', [SellerController::class, 'destroyProduct'])->name('seller.product.destroy');

    Route::get('/seller/service/{service}/edit', [SellerController::class, 'editService'])->name('seller.service.edit');
    Route::put('/seller/service/{service}', [SellerController::class, 'updateService'])->name('seller.service.update');
    Route::delete('/seller/service/{service}', [SellerController::class, 'destroyService'])->name('seller.service.destroy');
});

Route::get('/seller/mercado-pago/callback', [MercadoPagoConnectionController::class, 'callback'])
    ->name('seller.mercado-pago.callback');