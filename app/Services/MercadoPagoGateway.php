<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MercadoPagoGateway
{
    private const API_URL = 'https://api.mercadopago.com';

    public function createPayment(
        Order $order,
        array $brickData,
        string $webhookUrl,
        string $idempotencyKey,
        string $accessToken,
        float $applicationFee
    ): array
    {
        if ($accessToken === '') {
            throw new RuntimeException('O vendedor não possui um Access Token Mercado Pago válido.');
        }

        if (
            parse_url($webhookUrl, PHP_URL_SCHEME) !== 'https'
            || !parse_url($webhookUrl, PHP_URL_HOST)
            || parse_url($webhookUrl, PHP_URL_PATH) !== '/api/mercado-pago/webhook'
        ) {
            throw new RuntimeException('MERCADO_PAGO_WEBHOOK deve ser a URL HTTPS pública da rota /api/mercado-pago/webhook.');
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
            'application_fee' => $applicationFee,
            'token' => $brickData['token'],
            'description' => 'Pedido #' . $order->id,
            'installments' => (int) $brickData['installments'],
            'payment_method_id' => $brickData['payment_method_id'],
            'payer' => $payer,
            'external_reference' => (string) $order->id,
            'notification_url' => $webhookUrl,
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

    public function getPayment(string $paymentId, string $accessToken): array
    {
        if ($accessToken === '') {
            throw new RuntimeException('O vendedor não possui um Access Token Mercado Pago válido.');
        }

        return Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(20)
            ->get(self::API_URL . '/v1/payments/' . rawurlencode($paymentId))
            ->throw()
            ->json() ?? [];
    }

    public function refundPayment(string $paymentId, string $accessToken, string $idempotencyKey): array
    {
        if ($accessToken === '') {
            throw new RuntimeException('O vendedor não possui um Access Token Mercado Pago válido.');
        }

        return Http::withToken($accessToken)
            ->acceptJson()
            ->withHeaders(['X-Idempotency-Key' => $idempotencyKey])
            ->timeout(20)
            ->post(self::API_URL . '/v1/payments/' . rawurlencode($paymentId) . '/refunds')
            ->throw()
            ->json() ?? [];
    }

    public function getRefund(string $paymentId, string $refundId, string $accessToken): array
    {
        if ($accessToken === '') {
            throw new RuntimeException('O vendedor não possui um Access Token Mercado Pago válido.');
        }

        return Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(20)
            ->get(
                self::API_URL . '/v1/payments/' . rawurlencode($paymentId)
                    . '/refunds/' . rawurlencode($refundId)
            )
            ->throw()
            ->json() ?? [];
    }
}