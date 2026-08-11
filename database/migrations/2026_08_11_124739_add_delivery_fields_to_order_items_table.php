<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            // ID do Vendedor do produto
            $table->foreignId('seller_id')->after('product_id')->nullable()->constrained('users')->onDelete('cascade');
            
            // Status do envio individual do item
            $table->enum('status_delivery', ['processing', 'shipped', 'delivered', 'cancelled'])
                  ->default('processing')
                  ->after('unit_price');
            
            // Datas de envio e previsão
            $table->timestamp('shipped_at')->nullable()->after('status_delivery');
            $table->date('estimated_delivery_at')->nullable()->after('shipped_at');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropForeign(['seller_id']);
            $table->dropColumn(['seller_id', 'status_delivery', 'shipped_at', 'estimated_delivery_at']);
        });
    }
};