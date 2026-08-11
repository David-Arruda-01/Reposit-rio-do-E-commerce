<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Comprador
            
            // Colunas corrigidas para bater com o CheckoutController
            $table->decimal('total_amount', 10, 2); // Renomeado de 'total' para 'total_amount'
            $table->string('payment_method');       // Ex: 'pix', 'credit_card', 'debit_card'
            $table->enum('status', ['nao_pago', 'pago'])->default('nao_pago');
            
            // Colunas para controle de envio/previsão (opcionais na tabela pai)
            $table->timestamp('shipped_at')->nullable();
            $table->date('estimated_delivery_at')->nullable();
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};