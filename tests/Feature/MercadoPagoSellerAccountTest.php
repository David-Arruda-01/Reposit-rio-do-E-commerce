<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use App\Services\MercadoPagoOAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MercadoPagoSellerAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.mercado_pago.mode' => 'sandbox',
            'services.mercado_pago.client_id' => 'test-client-id',
            'services.mercado_pago.client_secret' => 'test-client-secret',
            'services.mercado_pago.oauth_redirect_uri' => 'https://shop.example.test/seller/mercado-pago/callback',
        ]);
    }

    public function test_seller_can_connect_mercado_pago_with_state_and_pkce(): void
    {
        $sellerUser = User::factory()->create();
        Seller::create(['user_id' => $sellerUser->id, 'name' => $sellerUser->name]);

        Http::fake([
            'api.mercadopago.com/oauth/token' => Http::response([
                'user_id' => 987654,
                'public_key' => 'TEST-public-key',
                'access_token' => 'connected-access-token',
                'refresh_token' => 'connected-refresh-token',
                'expires_in' => 21600,
            ]),
        ]);

        $connectResponse = $this->actingAs($sellerUser)
            ->get(route('seller.mercado-pago.connect'))
            ->assertRedirect();

        $authorizationUrl = $connectResponse->headers->get('Location');
        parse_str((string) parse_url($authorizationUrl, PHP_URL_QUERY), $authorizationParameters);
        $oauthState = Cache::get('mercado_pago_oauth:' . $authorizationParameters['state']);
        $this->assertIsArray($oauthState);
        $this->assertSame('test-client-id', $authorizationParameters['client_id']);
        $this->assertSame('mp', $authorizationParameters['platform_id']);
        $this->assertSame('offline_access', $authorizationParameters['scope']);
        $this->assertSame('S256', $authorizationParameters['code_challenge_method']);
        $this->assertSame(40, strlen($authorizationParameters['state']));
        $this->assertSame(86, strlen($oauthState['code_verifier']));

        $challenge = rtrim(
            strtr(base64_encode(hash('sha256', $oauthState['code_verifier'], true)), '+/', '-_'),
            '='
        );
        $this->assertSame($challenge, $authorizationParameters['code_challenge']);

        Auth::logout();

        $this->get(route('seller.mercado-pago.callback', [
            'code' => 'authorization-code',
            'state' => $authorizationParameters['state'],
        ]))
            ->assertRedirect(route('seller.index'))
            ->assertSessionHas('success');

        $this->assertAuthenticatedAs($sellerUser);
        $this->assertFalse(Cache::has('mercado_pago_oauth:' . $authorizationParameters['state']));

        $seller = Seller::query()->where('user_id', $sellerUser->id)->firstOrFail();
        $this->assertSame('987654', $seller->mercado_pago_user_id);
        $this->assertSame('TEST-public-key', $seller->mercado_pago_public_key);
        $this->assertNotNull($seller->mercado_pago_connected_at);
        $this->assertSame('connected-access-token', $seller->mercado_pago_access_token);
        $this->assertSame('connected-refresh-token', $seller->mercado_pago_refresh_token);
        $this->assertNotSame(
            'connected-access-token',
            DB::table('sellers')->where('id', $seller->id)->value('mercado_pago_access_token')
        );

        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->url() === 'https://api.mercadopago.com/oauth/token'
            && str_contains($request->header('Content-Type')[0] ?? '', 'application/x-www-form-urlencoded')
            && $request['grant_type'] === 'authorization_code'
            && $request['code'] === 'authorization-code'
            && $request['code_verifier'] === $oauthState['code_verifier']
            && $request['redirect_uri'] === config('services.mercado_pago.oauth_redirect_uri')
            && $request['test_token'] === 'true'
        );
    }

    public function test_callback_without_valid_oauth_session_is_forbidden(): void
    {
        $this->get(route('seller.mercado-pago.callback', [
            'code' => 'authorization-code',
            'state' => 'invalid-state',
        ]))->assertForbidden();

        $this->assertGuest();
    }

    public function test_mercado_pago_account_cannot_be_connected_to_two_sellers(): void
    {
        $firstSellerUser = User::factory()->create();
        $firstSeller = Seller::create([
            'user_id' => $firstSellerUser->id,
            'name' => $firstSellerUser->name,
        ]);
        $firstSeller->forceFill(['mercado_pago_user_id' => '987654'])->save();

        $secondSellerUser = User::factory()->create();
        $secondSeller = Seller::create([
            'user_id' => $secondSellerUser->id,
            'name' => $secondSellerUser->name,
        ]);

        Http::fake([
            'api.mercadopago.com/oauth/token' => Http::response([
                'user_id' => 987654,
                'public_key' => 'TEST-public-key',
                'access_token' => 'connected-access-token',
                'refresh_token' => 'connected-refresh-token',
                'expires_in' => 21600,
            ]),
        ]);

        $connectResponse = $this->actingAs($secondSellerUser)
            ->get(route('seller.mercado-pago.connect'))
            ->assertRedirect();
        $authorizationUrl = $connectResponse->headers->get('Location');
        parse_str((string) parse_url($authorizationUrl, PHP_URL_QUERY), $authorizationParameters);

        $this->get(route('seller.mercado-pago.callback', [
            'code' => 'authorization-code',
            'state' => $authorizationParameters['state'],
        ]))
            ->assertRedirect(route('seller.index'))
            ->assertSessionHas('error', 'Esta conta Mercado Pago já está vinculada a outro vendedor.');

        $this->assertSame('987654', $firstSeller->fresh()->mercado_pago_user_id);
        $this->assertNull($secondSeller->fresh()->mercado_pago_user_id);
    }

    public function test_oauth_callback_state_can_only_be_used_once(): void
    {
        $sellerUser = User::factory()->create();

        Cache::put('mercado_pago_oauth:valid-state', [
            'code_verifier' => 'code-verifier',
            'user_id' => $sellerUser->id,
        ], now()->addMinutes(10));

        $this->get(route('seller.mercado-pago.callback', ['state' => 'valid-state']))
            ->assertRedirect(route('seller.index'))
            ->assertSessionHas('error');

        $this->get(route('seller.mercado-pago.callback', ['state' => 'valid-state']))
            ->assertForbidden();
    }

    public function test_seller_can_disconnect_mercado_pago_from_seller_dashboard(): void
    {
        $sellerUser = User::factory()->create();
        $seller = Seller::create([
            'user_id' => $sellerUser->id,
            'name' => $sellerUser->name,
        ]);
        $seller->forceFill([
            'mercado_pago_user_id' => '987654',
            'mercado_pago_public_key' => 'TEST-public-key',
            'mercado_pago_access_token' => 'seller-access-token',
            'mercado_pago_refresh_token' => 'seller-refresh-token',
            'mercado_pago_expires_at' => now()->addHour(),
            'mercado_pago_connected_at' => now(),
        ])->save();

        $this->actingAs($sellerUser)
            ->get(route('seller.index'))
            ->assertOk()
            ->assertSee('Conta Conectada')
            ->assertSee('Gerenciar conta')
            ->assertSee('Reconectar conta')
            ->assertSee('Desconectar conta')
            ->assertSee('As orientações estão nos')
            ->assertSee(route('terms'));

        $this->actingAs($sellerUser)
            ->delete(route('seller.mercado-pago.disconnect'))
            ->assertRedirect()
            ->assertSessionHas(
                'status',
                'Dados da conexão removidos desta loja. A autorização na sua conta Mercado Pago não foi alterada.'
            );

        $seller->refresh();
        $this->assertSame($sellerUser->id, $seller->user_id);
        $this->assertNull($seller->mercado_pago_user_id);
        $this->assertNull($seller->mercado_pago_public_key);
        $this->assertNull($seller->mercado_pago_access_token);
        $this->assertNull($seller->mercado_pago_refresh_token);
        $this->assertNull($seller->mercado_pago_expires_at);
        $this->assertNull($seller->mercado_pago_connected_at);

        $this->actingAs($sellerUser->fresh())
            ->get(route('seller.index'))
            ->assertOk()
            ->assertSee('Conta Desconectada')
            ->assertSee('As orientações estão nos')
            ->assertSee('Conectar conta')
            ->assertSee('Desconectar conta')
            ->assertSee('disabled');
    }

    public function test_terms_explain_how_to_revoke_mercado_pago_authorization(): void
    {
        $this->get(route('terms'))
            ->assertOk()
            ->assertSee('Conexão com o Mercado Pago')
            ->assertSee('Desconectar conta')
            ->assertSee('Aplicativos autorizados')
            ->assertSee('revogar ou remover o acesso');
    }

    public function test_disconnecting_when_no_mercado_pago_account_is_connected_is_safe(): void
    {
        $sellerUser = User::factory()->create();

        $this->actingAs($sellerUser)
            ->delete(route('seller.mercado-pago.disconnect'))
            ->assertRedirect()
            ->assertSessionHas('status', 'A conta Mercado Pago já está desconectada.');
    }

    public function test_expired_access_token_is_refreshed_and_rotates_both_tokens(): void
    {
        $sellerUser = User::factory()->create();
        $seller = Seller::create([
            'user_id' => $sellerUser->id,
            'name' => $sellerUser->name,
        ]);
        $seller->forceFill([
            'mercado_pago_user_id' => '987654',
            'mercado_pago_access_token' => 'expired-access-token',
            'mercado_pago_refresh_token' => 'old-refresh-token',
            'mercado_pago_expires_at' => now()->subMinute(),
            'mercado_pago_connected_at' => now()->subDay(),
        ])->save();
        $originalConnectedAt = $seller->mercado_pago_connected_at;

        Http::fake([
            'api.mercadopago.com/oauth/token' => Http::response([
                'user_id' => 987654,
                'access_token' => 'rotated-access-token',
                'refresh_token' => 'rotated-refresh-token',
                'expires_in' => 21600,
            ]),
        ]);

        $this->assertSame(
            'rotated-access-token',
            app(MercadoPagoOAuthService::class)->accessTokenFor($seller)
        );
        $seller->refresh();
        $this->assertSame('rotated-refresh-token', $seller->mercado_pago_refresh_token);
        $this->assertTrue($seller->mercado_pago_expires_at->isFuture());
        $this->assertTrue($originalConnectedAt->equalTo($seller->mercado_pago_connected_at));

        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->url() === 'https://api.mercadopago.com/oauth/token'
            && $request['grant_type'] === 'refresh_token'
            && $request['refresh_token'] === 'old-refresh-token'
        );
    }

    public function test_seller_can_fully_refund_a_paid_mercado_pago_order_once(): void
    {
        [$sellerUser, $order] = $this->createPaidOrder();
        $expectedAuthorization = 'Bearer ' . Seller::query()
            ->where('user_id', $order->items()->value('seller_id'))
            ->firstOrFail()
            ->mercado_pago_access_token;
        Http::fake([
            'api.mercadopago.com/v1/payments/987654321/refunds' => Http::response([
                'id' => 554433,
                'payment_id' => 987654321,
                'amount' => 125.50,
                'status' => 'approved',
            ], 201),
        ]);

        $this->actingAs($sellerUser)
            ->post(route('seller.orders.refund', $order))
            ->assertRedirect()
            ->assertSessionHas('success', 'Estorno total confirmado pelo Mercado Pago.');

        $order->refresh();
        $this->assertSame('refunded', $order->refund_status);
        $this->assertSame('554433', $order->refund_reference);
        $this->assertNotNull($order->refunded_at);
        $this->assertNotEmpty($order->refund_idempotency_key);

        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->url() === 'https://api.mercadopago.com/v1/payments/987654321/refunds'
            && $request->hasHeader('Authorization', $expectedAuthorization)
            && $request->hasHeader('X-Idempotency-Key', $order->refund_idempotency_key)
        );
        Http::assertSentCount(1);

        $this->actingAs($sellerUser)
            ->post(route('seller.orders.refund', $order))
            ->assertRedirect()
            ->assertSessionHas('error', 'Este pedido já foi estornado.');
        Http::assertSentCount(1);
    }

    public function test_pending_refund_is_queried_until_mercado_pago_confirms_it(): void
    {
        [$sellerUser, $order] = $this->createPaidOrder();
        Http::fake([
            'api.mercadopago.com/v1/payments/987654321/refunds' => Http::sequence()
                ->push([
                    'id' => 778899,
                    'payment_id' => 987654321,
                    'amount' => 125.50,
                    'status' => 'in_process',
                ], 201),
            'api.mercadopago.com/v1/payments/987654321/refunds/778899' => Http::response([
                'id' => 778899,
                'payment_id' => 987654321,
                'amount' => 125.50,
                'status' => 'approved',
            ]),
        ]);

        $this->actingAs($sellerUser)
            ->post(route('seller.orders.refund', $order))
            ->assertRedirect()
            ->assertSessionHas('status', 'O Mercado Pago está processando o estorno.');

        $order->refresh();
        $this->assertSame('pending', $order->refund_status);
        $this->assertSame('778899', $order->refund_reference);

        $this->actingAs($sellerUser)
            ->post(route('seller.orders.refund', $order))
            ->assertRedirect()
            ->assertSessionHas('success', 'Estorno total confirmado pelo Mercado Pago.');

        $this->assertSame('refunded', $order->fresh()->refund_status);
        Http::assertSentCount(2);
        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->method() === 'GET'
            && $request->url() === 'https://api.mercadopago.com/v1/payments/987654321/refunds/778899'
        );
    }

    public function test_seller_cannot_refund_another_sellers_order(): void
    {
        [, $order] = $this->createPaidOrder();
        $otherSeller = User::factory()->create();
        Http::fake();

        $this->actingAs($otherSeller)
            ->post(route('seller.orders.refund', $order))
            ->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_local_simulation_reference_cannot_be_refunded_through_mercado_pago(): void
    {
        [$sellerUser, $order] = $this->createPaidOrder('LOCAL-SIM-ORDER-1');
        Http::fake();

        $this->actingAs($sellerUser)
            ->post(route('seller.orders.refund', $order))
            ->assertRedirect()
            ->assertSessionHas('error', 'Este pedido não possui um pagamento real do Mercado Pago para estornar.');

        Http::assertNothingSent();
    }

    /** @return array{User, Order} */
    private function createPaidOrder(string $paymentReference = '987654321'): array
    {
        $buyer = User::factory()->create();
        $sellerUser = User::factory()->create();
        $seller = Seller::create([
            'user_id' => $sellerUser->id,
            'name' => $sellerUser->name,
        ]);
        $seller->forceFill([
            'mercado_pago_user_id' => '123456',
            'mercado_pago_access_token' => 'seller-access-token',
            'mercado_pago_refresh_token' => 'seller-refresh-token',
            'mercado_pago_expires_at' => now()->addHour(),
        ])->save();

        $category = Category::query()->firstOrCreate(['nome' => 'Categoria para teste de estorno']);
        $product = Product::create([
            'category_id' => $category->id,
            'user_id' => $sellerUser->id,
            'seller_id' => $seller->id,
            'name' => 'Produto de teste para estorno',
            'price' => 125.50,
            'description' => 'Produto para teste de estorno',
            'is_featured' => false,
            'status_coupon' => 'N',
            'stock' => 5,
        ]);

        $order = Order::create([
            'user_id' => $buyer->id,
            'total_amount' => 125.50,
            'payment_method' => 'credit_card',
            'payment_reference' => $paymentReference,
            'status' => 'pago',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'seller_id' => $sellerUser->id,
            'quantity' => 1,
            'unit_price' => 125.50,
            'status_delivery' => 'processing',
            'itemable_type' => 'Product',
            'itemable_id' => $product->id,
        ]);

        return [$sellerUser, $order];
    }
}
