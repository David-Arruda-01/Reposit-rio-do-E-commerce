<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            if (!Schema::hasColumn('services', 'duration')) {
                $table->unsignedInteger('duration')->nullable()->after('price');
            }

            if (!Schema::hasColumn('services', 'localAtendimento')) {
                $table->enum('localAtendimento', ['presencial', 'online', 'ambos'])
                    ->nullable()
                    ->after('duration');
            }
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $columns = [];

            if (Schema::hasColumn('services', 'localAtendimento')) {
                $columns[] = 'localAtendimento';
            }

            if (Schema::hasColumn('services', 'duration')) {
                $columns[] = 'duration';
            }

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
