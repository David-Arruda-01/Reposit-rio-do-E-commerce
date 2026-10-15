<?php

namespace Tests\Feature;

use App\Jobs\SendOrderPaidWhatsAppMessage;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use App\Services\MarketplaceCommissionService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class MercadoPagoCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        config([
            'services.mercado_pago.mode' => 'sandbox',
            'services.mercado_pago.webhook_secret' => 'test-webhook-secret',
            'services.mercado_pago.webhook_url' => 'https://shop-test.ngrok-free.app/api/mercado-pago/webhook',
        ]);
    }

    public function test_brick_payment_uses_server_total_and_idempotency_header(): void
    {
        [$buyer, $order, $product] = $this->createPendingOrder();
        $this->connectSellerForOrder($order);
        $expectedAuthorization = 'Bearer ' . Seller::query()
            ->where('user_id', $order->items()->value('seller_id'))
            ->firstOrFail()
            ->mercado_pago_access_token;
        $payment = [
            'id' => 987654321,
            'external_reference' => (string) $order->id,
            'transaction_amount' => 100.00,
            'currency_id' => 'BRL',
            'status' => 'approved',
        ];
        $idempotencyKey = '1a2b3c4d-5e6f-4789-8123-456789abcdef';

        Http::fake([
            'api.mercadopago.com/v1/payments' => Http::response($payment, 201),
        ]);

        $this->actingAs($buyer)
            ->postJson(route('payment.mercado-pago.pay', $order), [
                'token' => 'brick-card-token',
                'payment_method_id' => 'visa',
                'installments' => 1,
                'transaction_amount' => 1.00,
                'payer' => ['email' => 'buyer@example.test'],
            ], ['X-Idempotency-Key' => $idempotencyKey])
            ->assertOk()
            ->assertJson([
                'status' => 'approved',
                'redirect' => route('payment.success', $order, false),
            ]);

        $this->assertSame('pago', $order->fresh()->status);
        $this->assertSame('2.00', $order->fresh()->marketplace_fee);
        $this->assertSame(3, $product->fresh()->stock);
        Queue::assertPushed(SendOrderPaidWhatsAppMessage::class, 2);
        Http::assertSentCount(1);
        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->url() === 'https://api.mercadopago.com/v1/payments'
            && $request->hasHeader('Authorization', $expectedAuthorization)
            && $request->hasHeader('X-Idempotency-Key', $idempotencyKey)
            && $request['external_reference'] === (string) $order->id
            && $request['transaction_amount'] === 100.0
            && $request['application_fee'] === 2.0
            && $request['token'] === 'brick-card-token'
            && $request['notification_url'] === 'https://shop-test.ngrok-free.app/api/mercado-pago/webhook'
        );
    }

    public function test_provider_error_diagnostics_are_logged_without_payment_secrets(): void
    {
        [$buyer, $order] = $this->createPendingOrder();
        $this->connectSellerForOrder($order);
        Log::spy();

        Http::fake([
            'api.mercadopago.com/v1/payments' => Http::response([
                'error' => 'bad_request',
                'message' => 'Invalid users involved',
                'cause' => [
                    ['code' => 2034, 'description' => 'Example cause'],
                ],
            ], 400),
        ]);

        $this->actingAs($buyer)
            ->postJson(route('payment.mercado-pago.pay', $order), [
                'token' => 'sensitive-card-token',
                'payment_method_id' => 'visa',
                'installments' => 1,
                'payer' => ['email' => 'buyer@example.test'],
            ], ['X-Idempotency-Key' => '1a2b3c4d-5e6f-4789-8123-456789abcdef'])
            ->assertUnprocessable()
            ->assertJson([
                'message' => 'Não foi possível processar o pagamento. Confira seus dados e tente novamente.',
            ]);

        Log::shouldHaveReceived('error')
            ->once()
            ->withArgs(function (string $message, array $context): bool {
                $loggedContext = json_encode($context);

                return $message === 'Não foi possível criar pagamento pelo Payment Brick'
                    && $context['http_status'] === 400
                    && $context['provider_error'] === 'bad_request'
                    && $context['provider_message'] === 'Invalid users involved'
                    && $context['provider_cause_codes'] === ['2034']
                    && !str_contains($loggedContext, 'sensitive-card-token')
                    && !str_contains($loggedContext, 'seller-access-token');
            });
    }

    public function test_valid_approved_webhook_confirms_order_and_decrements_stock_once(): void
    {
        [$buyer, $order, $product] = $this->createPendingOrder();
        $this->connectSellerForOrder($order);
        $order->update(['payment_reference' => '987654321']);
        $payment = [
            'id' => 987654321,
            'external_reference' => (string) $order->id,
            'transaction_amount' => 100.00,
            'currency_id' => 'BRL',
            'status' => 'approved',
        ];

        Http::fake([
            'api.mercadopago.com/v1/payments/987654321' => Http::response($payment),
        ]);

        $headers = $this->signedWebhookHeaders('987654321');
        $payload = ['type' => 'payment', 'data' => ['id' => '987654321']];

        $this->postJson(route('payment.webhook'), $payload, $headers)->assertOk();
        $this->postJson(route('payment.webhook'), $payload, $headers)->assertOk();

        $this->assertSame('pago', $order->fresh()->status);
        $this->assertSame('987654321', $order->fresh()->payment_reference);
        $this->assertSame(3, $product->fresh()->stock);
        Queue::assertPushed(SendOrderPaidWhatsAppMessage::class, 2);
        Http::assertSentCount(2);
    }

    public function test_webhook_with_invalid_signature_does_not_query_or_update_payment(): void
    {
        [, $order, $product] = $this->createPendingOrder();
        Http::fake();

        $this->postJson(route('payment.webhook'), [
            'type' => 'payment',
            'data' => ['id' => '987654321'],
        ], [
            'x-signature' => 'ts=1700000000,v1=invalid',
            'x-request-id' => 'request-test-123',
        ])->assertUnauthorized();

        Http::assertNothingSent();
        $this->assertSame('nao_pago', $order->fresh()->status);
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_return_shows_pending_when_payment_api_cannot_confirm_the_result(): void
    {
        [$buyer, $order, $product] = $this->createPendingOrder();
        $this->connectSellerForOrder($order);
        $order->update(['payment_reference' => '987654321']);
        Http::fake([
            'api.mercadopago.com/v1/payments/987654321' => Http::response(['message' => 'temporarily unavailable'], 503),
        ]);

        $this->actingAs($buyer)
            ->get(route('payment.return', $order) . '?payment_id=987654321&status=approved')
            ->assertOk()
            ->assertSee('Pagamento pendente')
            ->assertSee('Não foi possível confirmar o pagamento agora.');

        $this->assertSame('nao_pago', $order->fresh()->status);
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_marketplace_commission_uses_service_items_as_well_as_products(): void
    {
        [, $order] = $this->createPendingOrder();
        $sellerUserId = $order->items()->value('seller_id');
        $seller = Seller::query()->where('user_id', $sellerUserId)->firstOrFail();
        $service = Service::create([
            'category_id' => Category::query()->firstOrCreate(['nome' => 'Categoria para teste'])->id,
            'user_id' => $sellerUserId,
            'seller_id' => $seller->id,
            'name' => 'Serviço de teste',
            'description' => 'Serviço para teste da comissão',
            'price' => 50.00,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'service_id' => $service->id,
            'seller_id' => $sellerUserId,
            'quantity' => 1,
            'unit_price' => 50.00,
            'status_delivery' => 'processing',
            'itemable_type' => 'Service',
            'itemable_id' => $service->id,
        ]);
        $order->update(['total_amount' => 150.00]);

        $fee = app(MarketplaceCommissionService::class)->calculateAndPersist($order);

        $this->assertSame(3.0, $fee);
        $this->assertSame('3.00', $order->fresh()->marketplace_fee);
    }

    private function signedWebhookHeaders(string $paymentId): array
    {
        $requestId = 'request-test-123';
        $timestamp = '1700000000';
        $manifest = "id:{$paymentId};request-id:{$requestId};ts:{$timestamp};";

        return [
            'x-signature' => 'ts=' . $timestamp . ',v1=' . hash_hmac('sha256', $manifest, 'test-webhook-secret'),
            'x-request-id' => $requestId,
        ];
    }

    private function connectSellerForOrder(Order $order): void
    {
        $seller = Seller::query()->where(
            'user_id',
            $order->items()->value('seller_id')
        )->firstOrFail();

        $seller->forceFill([
            'mercado_pago_user_id' => 'test-collector',
            'mercado_pago_access_token' => 'seller-access-token',
            'mercado_pago_refresh_token' => 'seller-refresh-token',
            'mercado_pago_expires_at' => now()->addHour(),
        ])->save();
    }

    /** @return array{User, Order, Product} */
    private function createPendingOrder(): array
    {
        $buyer = User::factory()->create();
        $sellerUser = User::factory()->create();
        $sellerProfile = Seller::create(['user_id' => $sellerUser->id, 'name' => $sellerUser->name]);
        $category = Category::query()->firstOrCreate(['nome' => 'Categoria para teste']);

        $product = Product::create([
            'category_id' => $category->id,
            'user_id' => $sellerUser->id,
            'seller_id' => $sellerProfile->id,
            'name' => 'Produto de teste',
            'price' => 50.00,
            'description' => 'Produto para teste do Mercado Pago',
            'is_featured' => false,
            'status_coupon' => 'N',
            'stock' => 5,
        ]);

        $order = Order::create([
            'user_id' => $buyer->id,
            'total_amount' => 100.00,
            'payment_method' => 'credit_card',
            'status' => 'nao_pago',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'seller_id' => $sellerUser->id,
            'quantity' => 2,
            'unit_price' => 50.00,
            'status_delivery' => 'processing',
            'itemable_type' => 'Product',
            'itemable_id' => $product->id,
        ]);

        return [$buyer, $order, $product];
    }
}