<?php

namespace Tests\Feature;

use App\Jobs\SendOrderPaidWhatsAppMessage;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SendOrderPaidWhatsAppMessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_sends_the_order_paid_message_to_the_recipient_through_waha(): void
    {
        config([
            'services.waha.base_url' => 'http://waha.test',
            'services.waha.api_key' => 'test-api-key',
            'services.waha.session' => 'shop-session',
            'services.waha.timeout' => 7,
        ]);
        Http::fake([
            'waha.test/api/contacts/check-exists*' => Http::response([
                'numberExists' => true,
                'chatId' => '5511987654321@lid',
            ]),
            'waha.test/api/sendText' => Http::response(['id' => 'message-id']),
        ]);

        $buyer = User::factory()->create([
            'phone' => '(11) 98765-4321',
        ]);
        $order = Order::create([
            'user_id' => $buyer->id,
            'total_amount' => 75.00,
            'payment_method' => 'pix',
            'status' => 'pago',
        ]);

        (new SendOrderPaidWhatsAppMessage($order->id, $buyer->id))->handle();

        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'http://waha.test/api/contacts/check-exists?phone=5511987654321&session=shop-session'
            && $request->method() === 'GET'
            && $request->hasHeader('X-Api-Key', 'test-api-key')
        );
        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'http://waha.test/api/sendText'
            && $request->method() === 'POST'
            && $request->hasHeader('X-Api-Key', 'test-api-key')
            && $request['session'] === 'shop-session'
            && $request['chatId'] === '5511987654321@lid'
            && $request['text'] === 'pagamento do pedido '.$order->id.' realizado com sucesso'
        );
        Http::assertSentCount(2);
    }

    public function test_it_does_not_send_a_message_when_the_phone_is_not_registered_on_whatsapp(): void
    {
        config([
            'services.waha.base_url' => 'http://waha.test',
            'services.waha.api_key' => 'test-api-key',
            'services.waha.session' => 'default',
        ]);
        Http::fake([
            'waha.test/api/contacts/check-exists*' => Http::response([
                'numberExists' => false,
            ]),
        ]);

        $buyer = User::factory()->create([
            'phone' => '(11) 98765-4321',
        ]);
        $order = Order::create([
            'user_id' => $buyer->id,
            'total_amount' => 75.00,
            'payment_method' => 'pix',
            'status' => 'pago',
        ]);

        (new SendOrderPaidWhatsAppMessage($order->id, $buyer->id))->handle();

        Http::assertSentCount(1);
        Http::assertNotSent(fn (ClientRequest $request): bool => $request->url() === 'http://waha.test/api/sendText');
    }
}
