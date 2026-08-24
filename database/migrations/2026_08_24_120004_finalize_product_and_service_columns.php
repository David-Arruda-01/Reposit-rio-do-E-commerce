<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('products', 'categories_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropForeign(['categories_id']);
                $table->renameColumn('categories_id', 'category_id');
            });
        }

        if (Schema::hasColumn('products', 'usuario_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropForeign(['usuario_id']);
                $table->dropColumn('usuario_id');
            });
        }

        $productColumns = array_values(array_filter(
            ['nome', 'descricao', 'preco', 'imagemPrincipal'],
            fn(string $column): bool => Schema::hasColumn('products', $column)
        ));

        if ($productColumns !== []) {
            Schema::table('products', function (Blueprint $table) use ($productColumns) {
                $table->dropColumn($productColumns);
            });
        }

        Schema::table('products', function (Blueprint $table) {
            $table->foreign('category_id')
                ->references('id')
                ->on('categories')
                ->restrictOnDelete();
        });

        Schema::table('services', function (Blueprint $table) {
            $table->dropForeign(['usuario_id']);
            $table->dropForeign(['categoria_id']);
            $table->dropColumn(['usuario_id', 'categoria_id', 'nome', 'descricao', 'preco', 'imagemPrincipal']);
            $table->renameColumn('duracao', 'duration');
            $table->foreignId('category_id')->nullable()->after('id');
        });

        Schema::table('services', function (Blueprint $table) {
            $table->foreign('category_id')
                ->references('id')
                ->on('categories')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->renameColumn('category_id', 'categories_id');
            $table->string('nome', 150)->nullable();
            $table->text('descricao')->nullable();
            $table->decimal('preco', 10, 2)->nullable();
            $table->string('imagemPrincipal', 255)->nullable();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreign('categories_id')
                ->references('id')
                ->on('categories')
                ->restrictOnDelete();
        });

        Schema::table('services', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropColumn('category_id');
            $table->renameColumn('duration', 'duracao');
            $table->foreignId('usuario_id')->nullable()->after('id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('categoria_id')->nullable()->after('usuario_id')->constrained('categories')->restrictOnDelete();
            $table->string('nome', 150)->nullable();
            $table->text('descricao')->nullable();
            $table->decimal('preco', 10, 2)->nullable();
            $table->string('imagemPrincipal', 255)->nullable();
        });
    }
};
