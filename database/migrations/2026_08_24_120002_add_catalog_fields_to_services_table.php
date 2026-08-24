<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->foreignId('categoria_id')->nullable()->after('usuario_id')->constrained('categories')->restrictOnDelete();
            $table->string('nome', 150)->nullable()->after('categoria_id');
            $table->text('descricao')->nullable()->after('nome');
            $table->decimal('preco', 10, 2)->nullable()->after('descricao');
            $table->unsignedInteger('duracao')->nullable()->after('preco');
            $table->enum('localAtendimento', ['presencial', 'online', 'ambos'])->nullable()->after('duracao');
            $table->enum('status', ['ativo', 'inativo'])->default('ativo')->after('localAtendimento');
            $table->string('imagemPrincipal', 255)->nullable()->after('status');
        });

        DB::table('categories')->insertOrIgnore([
            'nome' => 'Geral',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $categoryId = DB::table('categories')->where('nome', 'Geral')->value('id');
        $services = DB::table('services')->select('id', 'user_id', 'name', 'description', 'price', 'image')->get();

        foreach ($services as $service) {
            DB::table('services')->where('id', $service->id)->update([
                'categoria_id' => $categoryId,
                'nome' => $service->name,
                'descricao' => $service->description ?? '',
                'preco' => $service->price,
                'localAtendimento' => 'ambos',
                'imagemPrincipal' => $service->image,
            ]);
        }

        Schema::table('services', function (Blueprint $table) {
            $table->foreignId('categoria_id')->nullable(false)->change();
            $table->string('nome', 150)->nullable(false)->change();
            $table->text('descricao')->nullable(false)->change();
            $table->decimal('preco', 10, 2)->nullable(false)->change();
            $table->enum('localAtendimento', ['presencial', 'online', 'ambos'])->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropForeign(['categoria_id']);
            $table->dropForeign(['usuario_id']);
            $table->dropColumn([
                'usuario_id',
                'categoria_id',
                'nome',
                'descricao',
                'preco',
                'duracao',
                'localAtendimento',
                'status',
                'imagemPrincipal',
            ]);
        });
    }
};
