<?php
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use Illuminate\Support\Facades\Route;

// Rotas do Carrinho e Checkout

Route::middleware(['auth'])->group(function () {
    // Carrinho
    Route::get('/carrinho', [CartController::class, 'index'])->name('cart.index');
    Route::post('/carrinho/adicionar', [CartController::class, 'store'])->name('cart.add');
    Route::patch('/carrinho/atualizar/{cartItem}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/carrinho/remover/{cartItem}', [CartController::class, 'destroy'])->name('cart.remove');

    // Checkout Simulado
    Route::post('/checkout', [CheckoutController::class, 'process'])->name('checkout.process');
});