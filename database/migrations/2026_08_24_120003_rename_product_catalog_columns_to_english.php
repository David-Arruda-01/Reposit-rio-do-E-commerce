<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->renameColumn('categoria_id', 'categories_id');
            $table->renameColumn('estoque', 'stock');
            $table->renameColumn('largura', 'width');
            $table->renameColumn('altura', 'height');
            $table->renameColumn('comprimento', 'length');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreign('categories_id')
                ->references('id')
                ->on('categories')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['categories_id']);
            $table->renameColumn('categories_id', 'categoria_id');
            $table->renameColumn('stock', 'estoque');
            $table->renameColumn('width', 'largura');
            $table->renameColumn('height', 'altura');
            $table->renameColumn('length', 'comprimento');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreign('categoria_id')
                ->references('id')
                ->on('categories')
                ->restrictOnDelete();
        });
    }
};
