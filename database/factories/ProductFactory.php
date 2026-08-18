<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        // Busca um usuário existente para ser o usuário/vendedor do produto
        $user = User::inRandomOrder()->first();

        return [
            'user_id' => $user->id,
            
            'seller_id' => $user->id,

            'name' => fake()->words(3, true),

            'description' => fake()->paragraph(),

            'price' => fake()->randomFloat(2, 10, 1000),

            'image' => 'products/default.jpg',

            'is_featured' => fake()->boolean(20),

            'cupom_description' => fake()->optional(0.4)->sentence(),

            'value_discount' => fake()->randomFloat(2, 0, 100),

            'status_coupon' => fake()->randomElement(['Y', 'N']),

            'created_at' => now(),

            'updated_at' => now(),
        ];
    }
}