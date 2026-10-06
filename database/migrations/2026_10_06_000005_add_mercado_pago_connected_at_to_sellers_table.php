<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('sellers', 'mercado_pago_connected_at')) {
            Schema::table('sellers', function (Blueprint $table) {
                $table->timestamp('mercado_pago_connected_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sellers', 'mercado_pago_connected_at')) {
            Schema::table('sellers', function (Blueprint $table) {
                $table->dropColumn('mercado_pago_connected_at');
            });
        }
    }
};
