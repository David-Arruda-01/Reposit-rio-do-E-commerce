<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PaymentController;

Route::middleware('auth')->group(function () {
    /*Rota que vai para o checkout do Mercado Pago*/
    Route::get(
        '/pagamento/mercadopago/{order}',
        [PaymentController::class, 'checkout']
    )->name('mercadopago.checkout');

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
});
