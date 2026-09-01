<?php

use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;



/* Rota para receber notificações do Mercado Pago */

Route::post('/mercadopago/webhook', [
    PaymentController::class,
    'webhook'
])->name('mercadopago.webhook');
