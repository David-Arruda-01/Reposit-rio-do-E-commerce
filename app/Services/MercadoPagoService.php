<?php

namespace App\Services;

use Illuminate\Support\Str;
use MercadoPago\Client\Preference\PreferenceClient;
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Client\Common\RequestOptions;
use MercadoPago\Exceptions\MPApiException;
use MercadoPago\MercadoPagoConfig;
use Illuminate\Support\Facades\Log;

class MercadoPagoService
{
    protected PreferenceClient $preferenceClient;
    protected PaymentClient $paymentClient;

    public function __construct()
    {
        $accessToken = config('services.mercadopago.access_token');

        if ($accessToken) {
            $this->configure($accessToken);
        }
    }

    /**
     * Cria uma preferência de pagamento.
     */
    public function createPreference(array $data)
    {
        try {
            $this->configure();
            $requestOptions = new RequestOptions();

            $requestOptions->setCustomHeaders([
                'X-Idempotency-Key: ' . Str::uuid(),
            ]);

            return $this->preferenceClient->create(
                $data,
                $requestOptions
            );
        } catch (MPApiException $e) {

            Log::error('Erro na API do Mercado Pago', [
                'status' => $e->getApiResponse()->getStatusCode(),
                'content' => $e->getApiResponse()->getContent(),
            ]);

            throw $e;
        }
    }

    /**
     * Consulta um pagamento pelo ID.
     */
    public function getPayment(string|int $paymentId, string $accessToken)
    {
        $this->configure($accessToken);

        return $this->paymentClient->get($paymentId);
    }

    /**
     * Cria um pagamento enviado pelo Checkout Bricks.
     */
    public function createPayment(array $data, string $accessToken, string $idempotencyKey)
    {
        try {
            $this->configure($accessToken);
            $requestOptions = new RequestOptions();

            $requestOptions->setCustomHeaders([
                'X-Idempotency-Key: ' . $idempotencyKey,
            ]);

            return $this->paymentClient->create(
                $data,
                $requestOptions
            );
        } catch (MPApiException $e) {
            Log::error('Erro na API de pagamentos do Mercado Pago', [
                'status' => $e->getApiResponse()->getStatusCode(),
                'content' => $e->getApiResponse()->getContent(),
            ]);

            throw $e;
        }
    }

    private function configure(?string $accessToken = null): void
    {
        $accessToken ??= config('services.mercadopago.access_token');

        if (empty($accessToken)) {
            throw new \RuntimeException('Token de acesso do Mercado Pago não configurado.');
        }

        MercadoPagoConfig::setAccessToken($accessToken);
        $this->preferenceClient = new PreferenceClient();
        $this->paymentClient = new PaymentClient();
    }
}
