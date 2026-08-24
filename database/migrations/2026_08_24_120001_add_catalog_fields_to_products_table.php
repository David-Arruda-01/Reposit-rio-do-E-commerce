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

            $table->foreignId('categoria_id')->nullable()->after('id')->constrained('categories')->restrictOnDelete();
            $table->string('nome', 150)->nullable()->after('categoria_id');
            $table->text('descricao')->nullable()->after('nome');
            $table->decimal('preco', 10, 2)->nullable()->after('descricao');
            $table->unsignedInteger('estoque')->nullable()->after('preco');
            $table->decimal('peso', 8, 3)->nullable()->after('estoque');
            $table->decimal('largura', 8, 2)->nullable()->after('peso');
            $table->decimal('altura', 8, 2)->nullable()->after('largura');
            $table->decimal('comprimento', 8, 2)->nullable()->after('altura');
            $table->string('imagemPrincipal', 255)->nullable()->after('comprimento');
            $table->enum('status', ['ativo', 'inativo'])->default('ativo')->after('imagemPrincipal');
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
                'categoria_id' => $categoryId,
                'nome' => $product->name,
                'descricao' => $product->description ?? '',
                'preco' => $product->price,
                'estoque' => 0,
                'imagemPrincipal' => $product->image,
            ]);
        }

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('categoria_id')->nullable(false)->change();
            $table->string('nome', 150)->nullable(false)->change();
            $table->text('descricao')->nullable(false)->change();
            $table->decimal('preco', 10, 2)->nullable(false)->change();
            $table->unsignedInteger('estoque')->default(0)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['categoria_id']);
            $table->dropColumn([
                'categoria_id',
                'nome',
                'descricao',
                'preco',
                'estoque',
                'peso',
                'largura',
                'altura',
                'comprimento',
                'imagemPrincipal',
                'status',
            ]);
        });
    }
};
