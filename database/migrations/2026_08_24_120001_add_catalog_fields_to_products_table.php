<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {

            $table->foreignId('category_id')->nullable()->after('id');
            $table->unsignedInteger('stock')->nullable()->after('price');
            $table->decimal('peso', 8, 3)->nullable()->after('stock');
            $table->decimal('width', 8, 2)->nullable()->after('peso');
            $table->decimal('height', 8, 2)->nullable()->after('width');
            $table->decimal('length', 8, 2)->nullable()->after('height');
            $table->enum('status', ['ativo', 'inativo'])->default('ativo')->after('length');
        });

        DB::table('categories')->insertOrIgnore([
            'nome' => 'Geral',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $categoryId = DB::table('categories')->where('nome', 'Geral')->value('id');
        $products = DB::table('products')->select('id', 'user_id', 'name', 'description', 'price', 'image')->get();

        foreach ($products as $product) {
            DB::table('products')->where('id', $product->id)->update([
                'category_id' => $categoryId,
                'stock' => 0,
            ]);
        }

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable(false)->change();
            $table->unsignedInteger('stock')->default(0)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'category_id',
                'peso',
                'stock',
                'width',
                'height',
                'length',
                'status',
            ]);
        });
    }
};
