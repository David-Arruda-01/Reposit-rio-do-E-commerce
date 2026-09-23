<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use App\Services\MercadoPagoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Mockery\MockInterface;

class CheckoutStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_creates_order_with_pending_status(): void
    {
        $user = User::factory()->create([
            'email' => 'buyer@example.com',
        ]);

        $sellerUser = User::factory()->create();

        $seller = Seller::create([
            'user_id' => $sellerUser->id,
            'name' => 'Loja Teste',
        ]);

        $seller->forceFill([
            'mercado_pago_access_token' => 'TEST-seller-token',
            'mercado_pago_public_key' => 'TEST-seller-public-key',
            'mercado_pago_refresh_token' => 'TEST-seller-refresh-token',
            'mercado_pago_token_expires_at' => now()->addDay(),
        ])->save();

        $product = Product::create([
            'user_id' => $sellerUser->id,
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
            ->assertRedirect(route('mercadopago.checkout', Order::latest()->value('id')))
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

    public function test_payment_brick_creates_marketplace_payment_with_platform_fee(): void
    {
        config(['services.mercadopago.platform_fee_percentage' => 5]);

        $buyer = User::factory()->create([
            'email' => 'buyer@example.com',
        ]);
        $sellerUser = User::factory()->create();
        $seller = Seller::create([
            'user_id' => $sellerUser->id,
            'name' => 'Loja Payment Brick',
        ]);
        $seller->forceFill([
            'mercado_pago_access_token' => 'TEST-seller-token',
            'mercado_pago_public_key' => 'TEST-seller-public-key',
            'mercado_pago_refresh_token' => 'TEST-seller-refresh-token',
            'mercado_pago_token_expires_at' => now()->addDay(),
        ])->save();

        $order = Order::create([
            'user_id' => $buyer->id,
            'seller_id' => $seller->id,
            'total_amount' => 100,
            'payment_method' => 'credit_card',
            'status' => 'nao_pago',
        ]);

        $this->mock(MercadoPagoService::class, function (MockInterface $mock) use ($order, $seller, $buyer) {
            $mock->shouldReceive('createPayment')
                ->once()
                ->withArgs(function (array $data, string $accessToken, string $idempotencyKey) use ($order, $seller, $buyer) {
                    return $accessToken === 'TEST-seller-token'
                        && $idempotencyKey === 'order-' . $order->id
                        && $data['transaction_amount'] === 100.0
                        && $data['application_fee'] === 5.0
                        && $data['payer']['email'] === $buyer->email
                        && $data['external_reference'] === 'ORDER-' . $order->id;
                })
                ->andReturn((object) [
                    'id' => 987654,
                    'status' => 'approved',
                    'status_detail' => 'accredited',
                ]);
        });

        $response = $this->actingAs($buyer)->postJson(
            route('mercadopago.brick.payment', $order),
            [
                'token' => 'card-token',
                'payment_method_id' => 'master',
                'installments' => 1,
            ]
        );

        $response
            ->assertOk()
            ->assertJson([
                'id' => 987654,
                'status' => 'approved',
            ]);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'platform_fee' => 5.00,
            'seller_amount' => 95.00,
            'mercado_pago_payment_id' => '987654',
            'mercado_pago_idempotency_key' => 'order-' . $order->id,
        ]);
    }
}
