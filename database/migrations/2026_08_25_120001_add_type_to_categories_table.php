<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->enum('type', ['product', 'service'])
                ->default('product')
                ->after('nome');
        });

        DB::table('categories')
            ->whereIn('nome', [
                'Serviços de Consultoria',
                'Serviços de Manutenção',
                'Serviços de Design',
                'Serviços de Fotografia',
                'Serviços de Transporte',
                'Cursos Online',
                'Eventos',
            ])
            ->update(['type' => 'service']);
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
