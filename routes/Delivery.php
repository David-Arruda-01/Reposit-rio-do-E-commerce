<?php
use App\Http\Controllers\OrderController;
use App\Http\Controllers\DeliveryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    // Tela 1: Meus Pedidos (Comprador)
    Route::get('/meus-pedidos', [OrderController::class, 'index'])->name('orders.index');

    // Tela 2: Minhas Entregas (Vendedor)
    Route::get('/minhas-entregas', [DeliveryController::class, 'index'])->name('deliveries.index');
    Route::patch('/minhas-entregas/{orderItem}/status', [DeliveryController::class, 'updateStatus'])->name('deliveries.updateStatus');
});