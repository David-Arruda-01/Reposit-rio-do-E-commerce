<?php

namespace App\Services;

use App\Models\Seller;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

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

    public function connectSeller(
        Seller $seller,
        string $code,
        string $codeVerifier,
        string $attemptId
    ): void
    {
        Log::info('Iniciando troca do código OAuth por tokens Mercado Pago', [
            'attempt_id' => $attemptId,
            'seller_id' => $seller->id,
            'stage' => 'token_exchange',
        ]);

        $tokens = $this->requestTokens([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'code_verifier' => $codeVerifier,
            'redirect_uri' => $this->redirectUri(),
        ], $attemptId);

        Log::info('Resposta OAuth Mercado Pago validada', [
            'attempt_id' => $attemptId,
            'seller_id' => $seller->id,
            'stage' => 'token_response_validated',
            'public_key_present' => is_string($tokens['public_key'] ?? null)
                && $tokens['public_key'] !== '',
            'expires_in_seconds' => (int) $tokens['expires_in'],
        ]);

        $this->saveTokens($seller, $tokens, $attemptId, markConnected: true);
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

    private function requestTokens(array $grant, ?string $attemptId = null): array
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

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->timeout(20)
                ->post(self::API_URL . '/oauth/token', $payload)
                ->throw();
        } catch (\Illuminate\Http\Client\RequestException $exception) {
            $body = $exception->response?->json();

            Log::error('Mercado Pago recusou a troca de tokens OAuth', [
                'attempt_id' => $attemptId,
                'stage' => 'token_exchange_response',
                'http_status' => $exception->response?->status(),
                'provider_error' => is_array($body) && is_string($body['error'] ?? null)
                    ? substr($body['error'], 0, 100)
                    : null,
                'provider_message' => is_array($body) && is_string($body['message'] ?? null)
                    ? substr($body['message'], 0, 200)
                    : null,
            ]);

            throw $exception;
        }

        $tokens = $response->json();

        if (
            !is_array($tokens)
            || !is_string($tokens['access_token'] ?? null)
            || !is_string($tokens['refresh_token'] ?? null)
            || !is_numeric($tokens['expires_in'] ?? null)
            || !is_scalar($tokens['user_id'] ?? null)
        ) {
            Log::error('Resposta OAuth Mercado Pago incompleta', [
                'attempt_id' => $attemptId,
                'stage' => 'token_response_validation',
                'response_is_array' => is_array($tokens),
                'access_token_present' => is_array($tokens) && is_string($tokens['access_token'] ?? null),
                'refresh_token_present' => is_array($tokens) && is_string($tokens['refresh_token'] ?? null),
                'expires_in_present' => is_array($tokens) && is_numeric($tokens['expires_in'] ?? null),
                'user_id_present' => is_array($tokens) && is_scalar($tokens['user_id'] ?? null),
                'public_key_present' => is_array($tokens) && is_string($tokens['public_key'] ?? null)
                    && $tokens['public_key'] !== '',
            ]);

            throw new RuntimeException('A resposta OAuth do Mercado Pago está incompleta.');
        }

        return $tokens;
    }

    private function saveTokens(
        Seller $seller,
        array $tokens,
        ?string $attemptId = null,
        bool $markConnected = false
    ): void
    {
        $mercadoPagoUserId = (string) $tokens['user_id'];
        $connectedSellerId = Seller::query()
            ->where('mercado_pago_user_id', $mercadoPagoUserId)
            ->where('id', '!=', $seller->id)
            ->value('id');

        if ($connectedSellerId !== null) {
            Log::warning('Conta Mercado Pago já está vinculada a outro vendedor', [
                'attempt_id' => $attemptId,
                'seller_id' => $seller->id,
                'existing_seller_id' => (int) $connectedSellerId,
                'mercado_pago_user_id' => $mercadoPagoUserId,
                'stage' => 'duplicate_account_check',
            ]);

            throw new MercadoPagoAccountAlreadyConnectedException(
                'Esta conta Mercado Pago já está vinculada a outro vendedor.'
            );
        }

        $sellerData = [
            'mercado_pago_user_id' => $mercadoPagoUserId,
            'mercado_pago_access_token' => $tokens['access_token'],
            'mercado_pago_refresh_token' => $tokens['refresh_token'],
            'mercado_pago_expires_at' => now()->addSeconds((int) $tokens['expires_in']),
        ];

        if (is_string($tokens['public_key'] ?? null) && $tokens['public_key'] !== '') {
            $sellerData['mercado_pago_public_key'] = $tokens['public_key'];
        }

        if ($markConnected) {
            $sellerData['mercado_pago_connected_at'] = now();
        }

        try {
            $seller->forceFill($sellerData)->save();
        } catch (Throwable $exception) {
            $databaseDriverCode = $exception instanceof QueryException
                ? ($exception->errorInfo[1] ?? null)
                : null;

            Log::error('Falha ao persistir credenciais OAuth do vendedor', [
                'attempt_id' => $attemptId,
                'seller_id' => $seller->id,
                'stage' => 'persist_tokens',
                'exception' => $exception::class,
                'database_sqlstate' => $exception instanceof QueryException ? $exception->getCode() : null,
                'database_driver_code' => $databaseDriverCode,
                'mercado_pago_user_id' => $mercadoPagoUserId,
                'public_key_present' => isset($sellerData['mercado_pago_public_key']),
            ]);

            if ($databaseDriverCode === 1062) {
                throw new MercadoPagoAccountAlreadyConnectedException(
                    'Esta conta Mercado Pago já está vinculada a outro vendedor.',
                    previous: $exception
                );
            }

            throw $exception;
        }

        Log::info('Credenciais OAuth do vendedor persistidas', [
            'attempt_id' => $attemptId,
            'seller_id' => $seller->id,
            'mercado_pago_user_id' => $mercadoPagoUserId,
            'public_key_saved' => isset($sellerData['mercado_pago_public_key']),
            'connected_at_saved' => isset($sellerData['mercado_pago_connected_at']),
            'stage' => 'persist_tokens_success',
        ]);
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
