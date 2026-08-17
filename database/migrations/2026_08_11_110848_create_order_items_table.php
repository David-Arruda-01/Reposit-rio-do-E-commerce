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
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            
            // Relacionamentos principais
            $table->foreignId('order_id')->constrained()->onDelete('cascade');
            $table->foreignId('product_id')->nullable()->constrained()->onDelete('cascade');
            $table->foreignId('seller_id')->constrained('users')->onDelete('cascade'); // Vendedor do item
            
            // Dados da compra
            $table->integer('quantity');
            $table->decimal('unit_price', 10, 2);
            
            // Relacionamento polimórfico para produtos e serviços
            $table->string('itemable_type')->nullable();
            $table->unsignedBigInteger('itemable_id')->nullable();
            
            // Controle do Envio/Entrega
            $table->enum('status_delivery', ['processing', 'shipped', 'delivered', 'cancelled'])
                  ->default('processing');
                  
            $table->timestamp('shipped_at')->nullable();
            $table->date('estimated_delivery_at')->nullable();
            
            $table->timestamps();
            
            // Índice para o relacionamento polimórfico
            $table->index(['itemable_type', 'itemable_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};