<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PaymentController;

Route::middleware('auth')->group(function () {
    Route::get(
        '/pagamento/mercadopago/{order}',
        [PaymentController::class, 'checkout']
    )->whereNumber('order')->name('mercadopago.checkout');

    Route::post(
        '/pagamento/mercadopago/{order}/brick',
        [PaymentController::class, 'processBrickPayment']
    )->whereNumber('order')->name('mercadopago.brick.payment');
});

Route::get(
    '/pagamento/mercadopago/sucesso',
    [PaymentController::class, 'success']
)->name('mercadopago.success');

Route::get(
    '/pagamento/mercadopago/pendente',
    [PaymentController::class, 'pending']
)->name('mercadopago.pending');

Route::get(
    '/pagamento/mercadopago/falha',
    [PaymentController::class, 'failure']
)->name('mercadopago.failure');
