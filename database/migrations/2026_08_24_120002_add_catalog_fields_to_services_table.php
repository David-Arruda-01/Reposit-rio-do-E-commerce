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
            $table->foreignId('category_id')->nullable()->after('id');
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
                'category_id' => $categoryId,
            ]);
        }

        Schema::table('services', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn([
                'category_id',
            ]);
        });
    }
};
