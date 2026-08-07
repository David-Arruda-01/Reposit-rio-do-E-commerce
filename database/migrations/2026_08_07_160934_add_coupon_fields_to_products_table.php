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
        Schema::table('products', function (Blueprint $table) {
            $table->string('cupom_description')->nullable();
            $table->decimal('value_discount', 10, 2)->nullable();
            $table->char('status_coupon', 1)->default('N'); // 'Y' para ativo/ativado, 'N' para inativo
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['cupom_description', 'value_discount', 'status_coupon']);
        });
    }
};
