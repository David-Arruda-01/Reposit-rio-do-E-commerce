<?php

namespace Tests\Feature;

use App\Jobs\SendOrderPaidWhatsAppMessage;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class LocalPaymentSimulationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_checkout_keeps_stock_until_local_payment_is_confirmed(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $product = $this->createProduct($seller, stock: 5);

        CartItem::create([
            'user_id' => $buyer->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $checkoutResponse = $this->actingAs($buyer)->post(route('checkout.process'), [
            'payment_method' => 'pix',
            'seller_id' => $seller->id,
        ]);

        $order = Order::query()->where('user_id', $buyer->id)->latest('id')->firstOrFail();

        $checkoutResponse->assertRedirect(route('payment.checkout', $order));
        $this->assertSame('nao_pago', $order->status);
        $this->assertSame('2.00', $order->marketplace_fee);
        $this->assertSame(5, $product->fresh()->stock);

        $this->actingAs($buyer)
            ->postJson(route('payment.simulate', $order), ['status_code' => 'APRO'])
            ->assertOk()
            ->assertJson(['status' => 'approved', 'simulated' => true, 'paid' => true]);

        $this->assertSame('pago', $order->fresh()->status);
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_checkout_creates_an_order_for_only_one_seller_and_keeps_other_items_in_cart(): void
    {
        $buyer = User::factory()->create();
        $firstSeller = User::factory()->create();
        $secondSeller = User::factory()->create();
        $firstProduct = $this->createProduct($firstSeller, stock: 5);
        $secondProduct = $this->createProduct($secondSeller, stock: 4);

        CartItem::create([
            'user_id' => $buyer->id,
            'product_id' => $firstProduct->id,
            'quantity' => 1,
        ]);
        $secondCartItem = CartItem::create([
            'user_id' => $buyer->id,
            'product_id' => $secondProduct->id,
            'quantity' => 2,
        ]);

        $this->actingAs($buyer)->post(route('checkout.process'), [
            'payment_method' => 'pix',
            'seller_id' => $firstSeller->id,
        ])->assertRedirect();

        $order = Order::query()->where('user_id', $buyer->id)->latest('id')->firstOrFail();
        $this->assertCount(1, $order->items);
        $this->assertSame($firstSeller->id, $order->items->first()->seller_id);
        $this->assertSame(
            [$secondCartItem->id],
            CartItem::query()->where('user_id', $buyer->id)->pluck('id')->all()
        );
    }

    public function test_apro_marks_order_paid_and_decrements_stock_once(): void
    {
        [$buyer, $order, $product] = $this->createPendingOrder(stock: 5, quantity: 2);
        $this->actingAs($buyer)
            ->postJson(route('payment.simulate', $order), ['status_code' => 'APRO'])
            ->assertOk()
            ->assertJson([
                'status' => 'approved',
                'status_code' => 'APRO',
                'simulated' => true,
                'paid' => true,
                'id' => 'LOCAL-SIM-ORDER-' . $order->id,
            ]);

        $this->assertSame('pago', $order->fresh()->status);
        $this->assertSame('LOCAL-SIM-ORDER-' . $order->id, $order->fresh()->payment_reference);
        $this->assertSame(3, $product->fresh()->stock);
        Queue::assertPushed(SendOrderPaidWhatsAppMessage::class, 2);

        $this->actingAs($buyer)
            ->postJson(route('payment.simulate', $order), ['status_code' => 'APRO'])
            ->assertOk()
            ->assertJson(['id' => 'LOCAL-SIM-ORDER-' . $order->id, 'paid' => true]);

        $this->assertSame(3, $product->fresh()->stock);
        Queue::assertPushed(SendOrderPaidWhatsAppMessage::class, 2);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('nonApprovalStatuses')]
    public function test_non_approval_statuses_do_not_pay_or_decrement_stock(string $statusCode, string $expectedStatus): void
    {
        [$buyer, $order, $product] = $this->createPendingOrder(stock: 5, quantity: 2);

        $this->actingAs($buyer)
            ->postJson(route('payment.simulate', $order), ['status_code' => $statusCode])
            ->assertOk()
            ->assertJson([
                'status' => $expectedStatus,
                'status_code' => $statusCode,
                'simulated' => true,
                'paid' => false,
            ]);

        $this->assertSame('nao_pago', $order->fresh()->status);
        $this->assertNull($order->fresh()->payment_reference);
        $this->assertSame(5, $product->fresh()->stock);
    }

    public static function nonApprovalStatuses(): array
    {
        return [
            'general decline' => ['OTHE', 'rejected'],
            'pending' => ['CONT', 'pending'],
            'authorization check' => ['CALL', 'rejected'],
            'insufficient funds' => ['FUND', 'rejected'],
            'invalid security code' => ['SECU', 'rejected'],
            'expired card' => ['EXPI', 'rejected'],
            'form error' => ['FORM', 'rejected'],
        ];
    }

    public function test_insufficient_stock_does_not_approve_apro(): void
    {
        [$buyer, $order, $product] = $this->createPendingOrder(stock: 1, quantity: 2);

        $this->actingAs($buyer)
            ->postJson(route('payment.simulate', $order), ['status_code' => 'APRO'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('stock');

        $this->assertSame('nao_pago', $order->fresh()->status);
        $this->assertNull($order->fresh()->payment_reference);
        $this->assertSame(1, $product->fresh()->stock);
    }

    public function test_another_user_cannot_simulate_payment_for_order(): void
    {
        [, $order, $product] = $this->createPendingOrder(stock: 5, quantity: 1);
        $otherUser = User::factory()->create();

        $this->actingAs($otherUser)
            ->postJson(route('payment.simulate', $order), ['status_code' => 'APRO'])
            ->assertForbidden();

        $this->assertSame('nao_pago', $order->fresh()->status);
        $this->assertSame(5, $product->fresh()->stock);
    }

    /** @return array{User, Order, Product} */
    private function createPendingOrder(int $stock, int $quantity): array
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $product = $this->createProduct($seller, $stock);

        $order = Order::create([
            'user_id' => $buyer->id,
            'total_amount' => 50.00 * $quantity,
            'payment_method' => 'pix',
            'status' => 'nao_pago',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'seller_id' => $seller->id,
            'quantity' => $quantity,
            'unit_price' => 50.00,
            'status_delivery' => 'processing',
            'itemable_type' => 'Product',
            'itemable_id' => $product->id,
        ]);

        return [$buyer, $order, $product];
    }

    private function createProduct(User $seller, int $stock): Product
    {
        $category = Category::query()->firstOrCreate(['nome' => 'Categoria para teste']);
        $sellerProfile = Seller::create([
            'user_id' => $seller->id,
            'name' => $seller->name,
        ]);

        return Product::create([
            'category_id' => $category->id,
            'user_id' => $seller->id,
            'seller_id' => $sellerProfile->id,
            'name' => 'Produto de teste',
            'price' => 50.00,
            'description' => 'Produto para teste da simulação local',
            'is_featured' => false,
            'status_coupon' => 'N',
            'stock' => $stock,
        ]);
    }
}
