<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryStatusUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_seller_delivery_form_uses_status_delivery_field_name_and_persists_it(): void
    {
        $sellerUser = User::factory()->create();
        Seller::query()->create([
            'user_id' => $sellerUser->id,
            'name' => $sellerUser->name,
        ]);
        $seller = Seller::query()
            ->where('user_id', $sellerUser->id)
            ->firstOrFail();

        $customer = User::factory()->create();
        $category = Category::query()->create([
            'nome' => 'Categoria de teste',
            'type' => 'product',
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'user_id' => $seller->user_id,
            'seller_id' => $seller->id,
            'name' => 'Mouse Gamer',
            'price' => 199.90,
            'description' => 'Mouse profissional',
            'is_featured' => false,
            'status_coupon' => 'N',
        ]);

        $order = Order::create([
            'user_id' => $customer->id,
            'total_amount' => 199.90,
            'payment_method' => 'pix',
            'status' => 'pago',
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'seller_id' => $seller->user_id,
            'quantity' => 1,
            'unit_price' => 199.90,
            'status_delivery' => 'processing',
        ]);

        $response = $this->actingAs($seller->user)->get('/minhas-entregas');

        $response->assertOk()
            ->assertSee('name="status_delivery"', false)
            ->assertDontSee('name="status"', false);

        $updateResponse = $this->actingAs($seller->user)->patch(route('deliveries.updateStatus', $orderItem), [
            'status_delivery' => 'shipped',
            'estimated_delivery_at' => '2026-08-20',
        ]);

        $updateResponse->assertRedirect();

        $this->assertSame('shipped', $orderItem->fresh()->status_delivery);
        $this->assertSame('2026-08-20', $orderItem->fresh()->estimated_delivery_at->toDateString());
        $this->assertNotNull($order->fresh()->shipped_at);
        $this->assertSame('2026-08-20', $order->fresh()->estimated_delivery_at->toDateString());
    }
}
