<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('sellers', 'mercado_pago_public_key')) {
            Schema::table('sellers', function (Blueprint $table) {
                $table->string('mercado_pago_public_key')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sellers', 'mercado_pago_public_key')) {
            Schema::table('sellers', function (Blueprint $table) {
                $table->dropColumn('mercado_pago_public_key');
            });
        }
    }
};
