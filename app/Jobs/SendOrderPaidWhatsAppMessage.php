<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class SendOrderPaidWhatsAppMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public int $timeout = 15;

    public function __construct(
        public int $orderId,
        public int $recipientUserId,
    ) {}

    public function handle(): void
    {
        $order = Order::query()->find($this->orderId);
        $recipient = User::query()->find($this->recipientUserId);

        if (! $order || ! $recipient) {
            Log::warning('Notificação de pagamento ignorada: pedido ou destinatário não encontrado.', [
                'order_id' => $this->orderId,
                'recipient_user_id' => $this->recipientUserId,
            ]);

            return;
        }

        $phone = $recipient->phone;
        $digits = is_string($phone) ? preg_replace('/\D/', '', $phone) : '';

        if (! is_string($digits) || $digits === '') {
            Log::warning('Notificação de pagamento não enviada: destinatário sem telefone válido.', [
                'order_id' => $order->id,
                'recipient_user_id' => $recipient->id,
            ]);

            return;
        }

        if (strlen($digits) === 10 || strlen($digits) === 11) {
            $digits = '55' . $digits;
        } elseif (
            (strlen($digits) !== 12 && strlen($digits) !== 13)
            || ! str_starts_with($digits, '55')
        ) {
            Log::warning('Notificação de pagamento não enviada: telefone deve conter DDD brasileiro válido.', [
                'order_id' => $order->id,
                'recipient_user_id' => $recipient->id,
            ]);

            return;
        }

        $baseUrl = rtrim((string) config('services.waha.base_url'), '/');

        if ($baseUrl === '') {
            Log::error('Notificação de pagamento não enviada: WAHA_BASE_URL não está configurada.', [
                'order_id' => $order->id,
                'recipient_user_id' => $recipient->id,
            ]);

            throw new RuntimeException('WAHA_BASE_URL não está configurada.');
        }

        $request = Http::acceptJson()
            ->asJson()
            ->timeout((int) config('services.waha.timeout', 10));
        $apiKey = (string) config('services.waha.api_key');

        if ($apiKey !== '') {
            $request = $request->withHeader('X-Api-Key', $apiKey);
        }

        try {
            $session = (string) config('services.waha.session', 'default');
            $contact = $request->get($baseUrl . '/api/contacts/check-exists', [
                'phone' => $digits,
                'session' => $session,
            ])->throw()->json();

            if (! is_array($contact) || ($contact['numberExists'] ?? false) !== true) {
                Log::warning('Notificação de pagamento não enviada: telefone não encontrado no WhatsApp.', [
                    'order_id' => $order->id,
                    'recipient_user_id' => $recipient->id,
                ]);

                return;
            }

            $chatId = $contact['chatId'] ?? null;

            if (
                ! is_string($chatId)
                || (! str_ends_with($chatId, '@c.us') && ! str_ends_with($chatId, '@lid'))
            ) {
                throw new RuntimeException('WAHA retornou um chatId inválido ao consultar o telefone.');
            }

            $request->post($baseUrl . '/api/sendText', [
                'session' => $session,
                'chatId' => $chatId,
                'text' => $this->messageForRecipient($order, $recipient->id),
            ])->throw();
        } catch (Throwable $exception) {
            Log::error('Falha ao enviar notificação de pagamento pelo WAHA.', [
                'order_id' => $order->id,
                'recipient_user_id' => $recipient->id,
                'exception' => $exception::class,
                'http_status' => $exception instanceof RequestException
                    ? $exception->response->status()
                    : null,
            ]);

            throw $exception;
        }

        Log::info('Notificação de pagamento enviada pelo WAHA.', [
            'order_id' => $order->id,
            'recipient_user_id' => $recipient->id,
        ]);
    }

    private function messageForRecipient(Order $order, int $recipientUserId): string
    {
        if ($recipientUserId === (int) $order->user_id) {
            return 'pagamento do pedido ' . $order->id . ' realizado com sucesso';
        }

        $items = $order->items()
            ->where('seller_id', $recipientUserId)
            ->get(['itemable_type', 'itemable_id', 'quantity']);

        if ($items->isEmpty()) {
            return 'pagamento do pedido ' . $order->id . ' realizado com sucesso';
        }

        $purchasedItems = $items->map(function ($item): string {
            $itemId = $item->itemable_id;

            return match (strtolower((string) $item->itemable_type)) {
                'product' => $item->quantity . ' do Produto: ' . $itemId,
                'service' => 'Serviço: ' . $itemId,
                default => 'Item: ' . $itemId,
            };
        })->implode(', ');

        return 'O cliente ' . $order->user_id . ' comprou ' . $purchasedItems;
    }
}
