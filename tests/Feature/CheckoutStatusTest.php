<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_creates_order_with_pending_status(): void
    {
        $user = User::factory()->create();

        $seller = Seller::create([
            'user_id' => $user->id,
            'name' => 'Loja Teste',
        ]);

        $product = Product::create([
            'user_id' => $user->id,
            'seller_id' => $seller->id,
            'name' => 'Produto teste',
            'description' => 'Produto de teste',
            'price' => 99.90,
            'stock' => 5,
            'status' => 'ativo',
            'category_id' => 1,
            'image' => 'products/test.jpg',
            'status_coupon' => 'N',
        ]);

        CartItem::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $this->actingAs($user)
            ->post(route('checkout.process'), [
                'payment_method' => 'pix',
            ])
            ->assertRedirect(route('orders.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'payment_method' => 'pix',
            'status' => 'nao_pago',
        ]);

        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);
    }
}
