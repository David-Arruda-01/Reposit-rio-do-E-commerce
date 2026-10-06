<?php

namespace App\Services;

use App\Models\Seller;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MercadoPagoOAuthService
{
    private const API_URL = 'https://api.mercadopago.com';
    private const AUTHORIZATION_URL = 'https://auth.mercadopago.com/authorization';

    public function createPkceVerifier(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(64)), '+/', '-_'), '=');
    }

    public function createAuthorizationUrl(string $state, string $codeVerifier): string
    {
        $clientId = (string) config('services.mercado_pago.client_id');

        if ($clientId === '') {
            throw new RuntimeException('MERCADO_PAGO_CLIENT_ID não está configurado.');
        }

        return self::AUTHORIZATION_URL . '?' . http_build_query([
            'client_id' => $clientId,
            'response_type' => 'code',
            'platform_id' => 'mp',
            'scope' => 'offline_access',
            'redirect_uri' => $this->redirectUri(),
            'state' => $state,
            'code_challenge' => $this->codeChallenge($codeVerifier),
            'code_challenge_method' => 'S256',
        ]);
    }

    public function connectSeller(Seller $seller, string $code, string $codeVerifier): void
    {
        $tokens = $this->requestTokens([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'code_verifier' => $codeVerifier,
            'redirect_uri' => $this->redirectUri(),
        ]);

        $this->saveTokens($seller, $tokens);
    }

    public function accessTokenFor(Seller $seller): string
    {
        $seller->refresh();

        if (
            is_string($seller->mercado_pago_access_token)
            && $seller->mercado_pago_access_token !== ''
            && $seller->mercado_pago_expires_at?->isAfter(now()->addMinutes(5))
        ) {
            return $seller->mercado_pago_access_token;
        }

        if (!is_string($seller->mercado_pago_refresh_token) || $seller->mercado_pago_refresh_token === '') {
            throw new RuntimeException('A conta Mercado Pago do vendedor não está conectada. Conecte-a novamente.');
        }

        $tokens = $this->requestTokens([
            'grant_type' => 'refresh_token',
            'refresh_token' => $seller->mercado_pago_refresh_token,
        ]);

        $this->saveTokens($seller, $tokens);

        return $seller->mercado_pago_access_token;
    }

    private function requestTokens(array $grant): array
    {
        $clientId = (string) config('services.mercado_pago.client_id');
        $clientSecret = (string) config('services.mercado_pago.client_secret');

        if ($clientId === '' || $clientSecret === '') {
            throw new RuntimeException('As credenciais OAuth do Mercado Pago não estão configuradas.');
        }

        $payload = [
            ...$grant,
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
        ];

        if (
            ($grant['grant_type'] ?? null) === 'authorization_code'
            && config('services.mercado_pago.mode') === 'sandbox'
        ) {
            $payload['test_token'] = 'true';
        }

        $response = Http::asJson()
            ->acceptJson()
            ->timeout(20)
            ->post(self::API_URL . '/oauth/token', $payload)
            ->throw();

        $tokens = $response->json();

        if (
            !is_array($tokens)
            || !is_string($tokens['access_token'] ?? null)
            || !is_string($tokens['refresh_token'] ?? null)
            || !is_numeric($tokens['expires_in'] ?? null)
            || !is_scalar($tokens['user_id'] ?? null)
        ) {
            throw new RuntimeException('A resposta OAuth do Mercado Pago está incompleta.');
        }

        return $tokens;
    }

    private function saveTokens(Seller $seller, array $tokens): void
    {
        $seller->forceFill([
            'mercado_pago_user_id' => (string) $tokens['user_id'],
            'mercado_pago_access_token' => $tokens['access_token'],
            'mercado_pago_refresh_token' => $tokens['refresh_token'],
            'mercado_pago_expires_at' => now()->addSeconds((int) $tokens['expires_in']),
        ])->save();
    }

    private function redirectUri(): string
    {
        $redirectUri = (string) config('services.mercado_pago.oauth_redirect_uri');

        if (
            parse_url($redirectUri, PHP_URL_SCHEME) !== 'https'
            || !parse_url($redirectUri, PHP_URL_HOST)
        ) {
            throw new RuntimeException('MERCADO_PAGO_OAUTH_REDIRECT_URI deve ser uma URL HTTPS pública cadastrada no aplicativo.');
        }

        return $redirectUri;
    }

    private function codeChallenge(string $codeVerifier): string
    {
        return rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');
    }
}
