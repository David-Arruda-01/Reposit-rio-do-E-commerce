<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sellers', function (Blueprint $table) {
            $table->string('mercado_pago_user_id')->nullable()->unique();
            $table->text('mercado_pago_access_token')->nullable();
            $table->text('mercado_pago_refresh_token')->nullable();
            $table->timestamp('mercado_pago_token_expires_at')->nullable();
            $table->timestamp('mercado_pago_connected_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sellers', function (Blueprint $table) {
            $table->dropUnique(['mercado_pago_user_id']);
            $table->dropColumn([
                'mercado_pago_user_id',
                'mercado_pago_access_token',
                'mercado_pago_refresh_token',
                'mercado_pago_token_expires_at',
                'mercado_pago_connected_at',
            ]);
        });
    }
};