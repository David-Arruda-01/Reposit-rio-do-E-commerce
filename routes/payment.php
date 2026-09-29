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

    Route::post('/simulacao/{order}/mercado-pago/pagamento', [PaymentController::class, 'createMercadoPagoPayment'])
        ->whereNumber('order')
        ->name('mercado-pago.pay');

    Route::get('/simulacao/{order}/mercado-pago/retorno', [PaymentController::class, 'mercadoPagoReturn'])
        ->whereNumber('order')
        ->name('return');

    Route::get('/simulacao/{order}/resultado/{statusCode}', [PaymentController::class, 'simulationResult'])
        ->whereNumber('order')
        ->where('statusCode', 'OTHE|CONT|CALL|FUND|SECU|EXPI|FORM')
        ->name('result');

    Route::get('/simulacao/{order}/sucesso', [PaymentController::class, 'success'])
        ->whereNumber('order')
        ->name('success');
});
