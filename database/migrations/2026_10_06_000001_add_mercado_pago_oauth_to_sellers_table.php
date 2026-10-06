<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sellers', function (Blueprint $table) {
            $table->string('mercado_pago_user_id')->nullable();
            $table->text('mercado_pago_access_token')->nullable();
            $table->text('mercado_pago_refresh_token')->nullable();
            $table->timestamp('mercado_pago_expires_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sellers', function (Blueprint $table) {
            $table->dropColumn([
                'mercado_pago_user_id',
                'mercado_pago_access_token',
                'mercado_pago_refresh_token',
                'mercado_pago_expires_at',
            ]);
        });
    }
};
