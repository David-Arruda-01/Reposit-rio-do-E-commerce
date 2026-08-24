<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('products', 'peso')) {
            Schema::table('products', function (Blueprint $table) {
                $table->decimal('peso', 8, 3)->nullable()->after('stock');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'peso')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('peso');
            });
        }
    }
};
