<?php

use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('pagamento')->name('payment.')->group(function () {
    Route::get('/simulacao/{order}', [PaymentController::class, 'checkout'])
        ->whereNumber('order')
        ->name('checkout');

    Route::post('/simulacao/{order}/confirmar', [PaymentController::class, 'simulateLocalPayment'])
        ->whereNumber('order')
        ->name('simulate');

    Route::get('/simulacao/{order}/sucesso', [PaymentController::class, 'success'])
        ->whereNumber('order')
        ->name('success');
});
