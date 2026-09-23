<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('mercado_pago_idempotency_key')->nullable()->unique()->after('mercado_pago_payment_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['mercado_pago_idempotency_key']);
            $table->dropColumn('mercado_pago_idempotency_key');
        });
    }
};