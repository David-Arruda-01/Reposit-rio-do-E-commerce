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
            // Verifica se as colunas já existem antes de adicionar
            if (!Schema::hasColumn('products', 'cupom_description')) {
                $table->string('cupom_description')->nullable();
            }
            if (!Schema::hasColumn('products', 'value_discount')) {
                $table->decimal('value_discount', 10, 2)->nullable();
            }
            if (!Schema::hasColumn('products', 'status_coupon')) {
                $table->char('status_coupon', 1)->default('N'); // 'Y' para ativo/ativado, 'N' para inativo
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['cupom_description', 'value_discount', 'status_coupon']);
        });
    }
};
