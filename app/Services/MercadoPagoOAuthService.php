<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class MercadoPagoOAuthService
{
    public function authorizationUrl(string $state, ?string $codeChallenge = null): string
    {
        $clientId = config('services.mercadopago.client_id');
        $redirectUri = config('services.mercadopago.oauth_redirect_uri');

        if (!$clientId || !$redirectUri) {
            throw new RuntimeException(
                'MERCADO_PAGO_CLIENT_ID e MERCADO_PAGO_OAUTH_REDIRECT_URI precisam estar configurados.'
            );
        }

        $query = [
            'response_type' => 'code',
            'client_id' => $clientId,
            'platform_id' => 'mp',
            'redirect_uri' => $redirectUri,
            'state' => $state,
        ];

        if ($codeChallenge) {
            $query['code_challenge'] = $codeChallenge;
            $query['code_challenge_method'] = 'S256';
        }

        return rtrim(config('services.mercadopago.oauth_authorization_url'), '?')
            . '?' . http_build_query($query);
    }

    public function exchangeCode(string $code, ?string $codeVerifier = null): array
    {
        $clientId = config('services.mercadopago.client_id');
        $clientSecret = config('services.mercadopago.client_secret');
        $redirectUri = config('services.mercadopago.oauth_redirect_uri');

        if (!$clientId || !$clientSecret || !$redirectUri) {
            throw new RuntimeException(
                'As credenciais OAuth do Mercado Pago precisam estar configuradas.'
            );
        }

        $payload = [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'code' => $code,
            'grant_type' => 'authorization_code',
            'redirect_uri' => $redirectUri,
            'test_token' => config('services.mercadopago.mode') === 'sandbox',
        ];

        if ($codeVerifier) {
            $payload['code_verifier'] = $codeVerifier;
        }

        $response = $this->httpClient()->post(
            config('services.mercadopago.oauth_token_url'),
            $payload
        );

        $response->throw();

        return $response->json();
    }

    public function refreshToken(string $refreshToken): array
    {
        $clientId = config('services.mercadopago.client_id');
        $clientSecret = config('services.mercadopago.client_secret');

        if (!$clientId || !$clientSecret) {
            throw new RuntimeException('As credenciais OAuth do Mercado Pago precisam estar configuradas.');
        }

        $response = $this->httpClient()->post(
            config('services.mercadopago.oauth_token_url'),
            [
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'refresh_token' => $refreshToken,
                'grant_type' => 'refresh_token',
            ]
        );

        $response->throw();

        return $response->json();
    }

    public function newState(): string
    {
        return Str::random(64);
    }

    public function newCodeVerifier(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(64)), '+/', '-_'), '=');
    }

    public function codeChallenge(string $codeVerifier): string
    {
        return rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');
    }

    private function httpClient(): PendingRequest
    {
        return Http::acceptJson()->asJson()->timeout(15);
    }
}