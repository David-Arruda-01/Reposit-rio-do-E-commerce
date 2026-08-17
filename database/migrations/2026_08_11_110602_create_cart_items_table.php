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
        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Comprador
            $table->foreignId('product_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('itemable_type')->nullable(); // Para relacionamento polimórfico
            $table->unsignedBigInteger('itemable_id')->nullable(); // Para relacionamento polimórfico
            $table->integer('quantity')->default(1);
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
        Schema::dropIfExists('cart_items');
    }
};
