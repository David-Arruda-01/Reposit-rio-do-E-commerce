<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MercadoPagoGateway
{
    private const API_URL = 'https://api.mercadopago.com';

    public function createPayment(Order $order, array $brickData, string $publicUrl, string $idempotencyKey): array
    {
        $accessToken = (string) config('services.mercado_pago.access_token');

        if ($accessToken === '') {
            throw new RuntimeException('MERCADO_PAGO_ACCESS_TOKEN não está configurado.');
        }

        if (parse_url($publicUrl, PHP_URL_SCHEME) !== 'https' || !parse_url($publicUrl, PHP_URL_HOST)) {
            throw new RuntimeException('MERCADO_PAGO_PUBLIC_URL deve ser uma URL HTTPS pública.');
        }

        $payer = [
            'email' => $brickData['payer']['email'],
        ];

        if (!empty($brickData['payer']['identification']['type']) && !empty($brickData['payer']['identification']['number'])) {
            $payer['identification'] = [
                'type' => $brickData['payer']['identification']['type'],
                'number' => $brickData['payer']['identification']['number'],
            ];
        }

        $payload = [
            'transaction_amount' => (float) $order->total_amount,
            'token' => $brickData['token'],
            'description' => 'Pedido #' . $order->id,
            'installments' => (int) $brickData['installments'],
            'payment_method_id' => $brickData['payment_method_id'],
            'payer' => $payer,
            'external_reference' => (string) $order->id,
            'notification_url' => rtrim($publicUrl, '/') . route('payment.webhook', absolute: false),
        ];

        if (!empty($brickData['issuer_id'])) {
            $payload['issuer_id'] = (string) $brickData['issuer_id'];
        }

        return Http::withToken($accessToken)
            ->acceptJson()
            ->withHeaders(['X-Idempotency-Key' => $idempotencyKey])
            ->timeout(20)
            ->post(self::API_URL . '/v1/payments', $payload)
            ->throw()
            ->json() ?? [];
    }

    public function getPayment(string $paymentId): array
    {
        $accessToken = (string) config('services.mercado_pago.access_token');

        if ($accessToken === '') {
            throw new RuntimeException('MERCADO_PAGO_ACCESS_TOKEN não está configurado.');
        }

        return Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(20)
            ->get(self::API_URL . '/v1/payments/' . rawurlencode($paymentId))
            ->throw()
            ->json() ?? [];
    }
}