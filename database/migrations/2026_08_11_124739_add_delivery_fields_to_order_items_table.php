<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (!Schema::hasColumn('order_items', 'seller_id')) {
                $table->foreignId('seller_id')->after('product_id')->nullable()->constrained('users')->onDelete('cascade');
            }

            if (!Schema::hasColumn('order_items', 'status_delivery')) {
                $table->enum('status_delivery', ['processing', 'shipped', 'delivered', 'cancelled'])
                    ->default('processing')
                    ->after('unit_price');
            }

            if (!Schema::hasColumn('order_items', 'shipped_at')) {
                $table->timestamp('shipped_at')->nullable()->after('status_delivery');
            }

            if (!Schema::hasColumn('order_items', 'estimated_delivery_at')) {
                $table->date('estimated_delivery_at')->nullable()->after('shipped_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (Schema::hasColumn('order_items', 'seller_id')) {
                $table->dropForeign(['seller_id']);
                $table->dropColumn('seller_id');
            }

            if (Schema::hasColumn('order_items', 'status_delivery')) {
                $table->dropColumn('status_delivery');
            }

            if (Schema::hasColumn('order_items', 'shipped_at')) {
                $table->dropColumn('shipped_at');
            }

            if (Schema::hasColumn('order_items', 'estimated_delivery_at')) {
                $table->dropColumn('estimated_delivery_at');
            }
        });
    }
};