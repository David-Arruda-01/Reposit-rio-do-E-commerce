<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sellers')) {
            Schema::create('sellers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained()->onDelete('cascade');
                $table->string('name');
                $table->timestamps();
            });
        }

        if (!Schema::hasColumn('sellers', 'user_id')) {
            Schema::table('sellers', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained()->onDelete('cascade');
            });
        }

        DB::table('users')->orderBy('id')->get()->each(function ($user) {
            DB::table('sellers')->updateOrInsert(
                ['user_id' => $user->id],
                ['name' => $user->name]
            );
        });

        if (!Schema::hasColumn('products', 'seller_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->foreignId('seller_id')->nullable()->after('user_id')->constrained('sellers')->onDelete('cascade');
            });
        }

        DB::table('products')->whereNull('seller_id')->update([
            'seller_id' => DB::raw('(SELECT id FROM sellers WHERE sellers.user_id = products.user_id LIMIT 1)'),
        ]);

        if (Schema::hasColumn('products', 'type')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('type');
            });
        }

        if (!Schema::hasColumn('products', 'cupom_description')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('cupom_description')->nullable()->after('is_featured');
            });
        }

        if (!Schema::hasColumn('products', 'value_discount')) {
            Schema::table('products', function (Blueprint $table) {
                $table->decimal('value_discount', 10, 2)->nullable()->after('cupom_description');
            });
        }

        if (!Schema::hasColumn('products', 'status_coupon')) {
            Schema::table('products', function (Blueprint $table) {
                $table->enum('status_coupon', ['Y', 'N'])->default('N')->after('value_discount');
            });
        }

        if (!Schema::hasTable('services')) {
            Schema::create('services', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade');
                $table->foreignId('seller_id')->nullable()->constrained('sellers')->onDelete('cascade');
                $table->string('name');
                $table->text('description')->nullable();
                $table->decimal('price', 10, 2)->default(0);
                $table->string('image')->nullable();
                $table->boolean('is_featured')->default(false);
                $table->string('cupom_description')->nullable();
                $table->decimal('value_discount', 10, 2)->nullable();
                $table->enum('status_coupon', ['Y', 'N'])->default('N');
                $table->timestamps();
            });
        } else {
            if (!Schema::hasColumn('services', 'user_id')) {
                Schema::table('services', function (Blueprint $table) {
                    $table->foreignId('user_id')->nullable()->after('id')->constrained()->onDelete('cascade');
                });
            }

            if (!Schema::hasColumn('services', 'seller_id')) {
                Schema::table('services', function (Blueprint $table) {
                    $table->foreignId('seller_id')->nullable()->after('user_id')->constrained('sellers')->onDelete('cascade');
                });
            }

            if (!Schema::hasColumn('services', 'description') && Schema::hasColumn('services', 'descricao')) {
                Schema::table('services', function (Blueprint $table) {
                    $table->renameColumn('descricao', 'description');
                });
            }

            if (!Schema::hasColumn('services', 'description')) {
                Schema::table('services', function (Blueprint $table) {
                    $table->text('description')->nullable()->after('name');
                });
            }

            foreach (['price', 'image', 'is_featured', 'cupom_description', 'value_discount', 'status_coupon'] as $column) {
                if ($column === 'price' && !Schema::hasColumn('services', 'price')) {
                    Schema::table('services', fn(Blueprint $table) => $table->decimal('price', 10, 2)->default(0)->after('description'));
                }
                if ($column === 'image' && !Schema::hasColumn('services', 'image')) {
                    Schema::table('services', fn(Blueprint $table) => $table->string('image')->nullable()->after('price'));
                }
                if ($column === 'is_featured' && !Schema::hasColumn('services', 'is_featured')) {
                    Schema::table('services', fn(Blueprint $table) => $table->boolean('is_featured')->default(false)->after('image'));
                }
                if ($column === 'cupom_description' && !Schema::hasColumn('services', 'cupom_description')) {
                    Schema::table('services', fn(Blueprint $table) => $table->string('cupom_description')->nullable()->after('is_featured'));
                }
                if ($column === 'value_discount' && !Schema::hasColumn('services', 'value_discount')) {
                    Schema::table('services', fn(Blueprint $table) => $table->decimal('value_discount', 10, 2)->nullable()->after('cupom_description'));
                }
                if ($column === 'status_coupon' && !Schema::hasColumn('services', 'status_coupon')) {
                    Schema::table('services', fn(Blueprint $table) => $table->enum('status_coupon', ['Y', 'N'])->default('N')->after('value_discount'));
                }
            }
        }

        DB::table('services')->whereNull('user_id')->update([
            'user_id' => DB::raw('(SELECT user_id FROM products WHERE products.name = services.name LIMIT 1)'),
        ]);

        DB::table('services')->whereNull('seller_id')->update([
            'seller_id' => DB::raw('(SELECT seller_id FROM products WHERE products.name = services.name LIMIT 1)'),
        ]);
    }

    public function down(): void
    {
        if (Schema::hasTable('services')) {
            Schema::dropIfExists('services');
        }

        if (Schema::hasColumn('products', 'seller_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropConstrainedForeignId('seller_id');
            });
        }
    }
};
