<?php

namespace App\Http\Controllers;

use App\Models\Seller;
use App\Services\MercadoPagoAccountAlreadyConnectedException;
use App\Services\MercadoPagoOAuthService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class MercadoPagoConnectionController extends Controller
{
    public function connect(Request $request, MercadoPagoOAuthService $oauth)
    {
        $state = Str::random(40);
        $attemptId = Str::uuid()->toString();
        $codeVerifier = $oauth->createPkceVerifier();

        try {
            $authorizationUrl = $oauth->createAuthorizationUrl($state, $codeVerifier);
        } catch (RuntimeException $exception) {
            Log::error('Falha ao iniciar conexão OAuth do Mercado Pago', [
                'attempt_id' => $attemptId,
                'user_id' => Auth::id(),
                'stage' => 'authorization_url',
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return redirect()->route('seller.index')->with('error', $exception->getMessage());
        }

        Cache::put($this->oauthCacheKey($state), [
            'code_verifier' => $codeVerifier,
            'user_id' => Auth::id(),
            'attempt_id' => $attemptId,
        ], now()->addMinutes(10));

        Log::info('Conexão OAuth do Mercado Pago iniciada', [
            'attempt_id' => $attemptId,
            'user_id' => Auth::id(),
            'state_fingerprint' => substr(hash('sha256', $state), 0, 12),
            'mode' => config('services.mercado_pago.mode'),
            'client_id_configured' => (string) config('services.mercado_pago.client_id') !== '',
        ]);

        return redirect()->away($authorizationUrl);
    }

    public function disconnect()
    {
        $seller = Seller::query()->where('user_id', Auth::id())->first();

        if (!$seller) {
            return redirect()->back()->with('status', 'A conta Mercado Pago já está desconectada.');
        }

        $wasConnected = $seller->mercado_pago_user_id !== null
            && $seller->mercado_pago_user_id !== '';

        $seller->forceFill([
            'mercado_pago_user_id' => null,
            'mercado_pago_public_key' => null,
            'mercado_pago_access_token' => null,
            'mercado_pago_refresh_token' => null,
            'mercado_pago_expires_at' => null,
            'mercado_pago_connected_at' => null,
        ])->save();

        if ($wasConnected) {
            Log::info('Conta Mercado Pago desconectada pelo vendedor', [
                'user_id' => Auth::id(),
                'seller_id' => $seller->id,
            ]);
        }

        return redirect()->back()->with(
            'status',
            'Dados da conexão removidos desta loja. A autorização na sua conta Mercado Pago não foi alterada.'
        );
    }

    public function callback(Request $request, MercadoPagoOAuthService $oauth)
    {
        $state = $request->query('state');
        $expected = is_string($state)
            ? Cache::pull($this->oauthCacheKey($state))
            : null;

        if (
            !is_array($expected)
            || !is_string($expected['code_verifier'] ?? null)
            || !is_numeric($expected['user_id'] ?? null)
            || (int) $expected['user_id'] < 1
        ) {
            Log::warning('Callback OAuth do Mercado Pago rejeitado: state ausente, expirado ou inválido', [
                'state_fingerprint' => is_string($state) ? substr(hash('sha256', $state), 0, 12) : null,
                'state_present' => is_string($state) && $state !== '',
            ]);

            abort(403, 'A validação de segurança OAuth do Mercado Pago falhou. Tente conectar novamente.');
        }

        $attemptId = is_string($expected['attempt_id'] ?? null)
            ? $expected['attempt_id']
            : (string) Str::uuid();
        if (!Auth::loginUsingId((int) $expected['user_id'])) {
            Log::warning('Callback OAuth do Mercado Pago rejeitado: usuário iniciador não encontrado', [
                'attempt_id' => $attemptId,
                'user_id' => (int) $expected['user_id'],
                'stage' => 'restore_user',
            ]);

            abort(403, 'O usuário que iniciou a conexão não está mais disponível.');
        }

        if ($request->filled('error')) {
            Log::warning('Autorização OAuth do Mercado Pago recusada pelo provedor', [
                'attempt_id' => $attemptId,
                'user_id' => Auth::id(),
                'stage' => 'provider_authorization',
                'provider_error' => substr((string) $request->query('error'), 0, 100),
            ]);

            return redirect()->route('seller.index')
                ->with('error', 'A conexão com o Mercado Pago foi cancelada ou recusada.');
        }

        $code = $request->query('code');

        if (!is_string($code) || $code === '') {
            Log::error('Callback OAuth do Mercado Pago sem código de autorização', [
                'attempt_id' => $attemptId,
                'user_id' => Auth::id(),
                'stage' => 'authorization_code',
            ]);

            return redirect()->route('seller.index')
                ->with('error', 'O Mercado Pago não retornou o código de autorização.');
        }

        $seller = null;

        try {
            Log::info('Callback OAuth do Mercado Pago validado', [
                'attempt_id' => $attemptId,
                'user_id' => Auth::id(),
                'stage' => 'state_validated',
            ]);

            $seller = Seller::firstOrCreate(
                ['user_id' => Auth::id()],
                ['name' => Auth::user()->name]
            );

            Log::info('Registro de vendedor preparado para conexão Mercado Pago', [
                'attempt_id' => $attemptId,
                'user_id' => Auth::id(),
                'seller_id' => $seller->id,
                'stage' => 'seller_resolved',
            ]);

            $oauth->connectSeller($seller, $code, $expected['code_verifier'], $attemptId);
        } catch (Throwable $exception) {
            $databaseDriverCode = $exception instanceof QueryException
                ? ($exception->errorInfo[1] ?? null)
                : null;

            Log::error('Falha ao conectar conta do vendedor ao Mercado Pago', [
                'attempt_id' => $attemptId,
                'user_id' => Auth::id(),
                'seller_id' => $seller?->id,
                'stage' => $exception instanceof RequestException ? 'token_exchange' : 'persist_tokens',
                'exception' => $exception::class,
                'http_status' => $exception instanceof RequestException ? $exception->response?->status() : null,
                'database_sqlstate' => $exception instanceof QueryException ? $exception->getCode() : null,
                'database_driver_code' => $databaseDriverCode,
                'duplicate_mercado_pago_account' => $exception instanceof MercadoPagoAccountAlreadyConnectedException
                    || $databaseDriverCode === 1062,
            ]);

            return redirect()->route('seller.index')
                ->with(
                    'error',
                    $exception instanceof MercadoPagoAccountAlreadyConnectedException || $databaseDriverCode === 1062
                        ? 'Esta conta Mercado Pago já está vinculada a outro vendedor.'
                        : 'Não foi possível conectar a conta Mercado Pago. Consulte o log da aplicação pelo identificador ' . $attemptId . '.'
                );
        }

        Log::info('Conta Mercado Pago conectada ao vendedor', [
            'attempt_id' => $attemptId,
            'user_id' => Auth::id(),
            'seller_id' => $seller->id,
            'mercado_pago_user_id' => $seller->mercado_pago_user_id,
            'public_key_saved' => is_string($seller->mercado_pago_public_key)
                && $seller->mercado_pago_public_key !== '',
            'expires_at' => $seller->mercado_pago_expires_at?->toIso8601String(),
        ]);

        return redirect()->route('seller.index')
            ->with('success', 'Conta Mercado Pago conectada com sucesso.');
    }

    private function oauthCacheKey(string $state): string
    {
        return 'mercado_pago_oauth:' . $state;
    }
}
