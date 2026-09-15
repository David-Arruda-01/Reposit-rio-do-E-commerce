<?php

namespace App\Http\Controllers;

use App\Services\MercadoPagoOAuthService;
use App\Models\Seller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class MercadoPagoOAuthController extends Controller
{
    public function __construct(
        private MercadoPagoOAuthService $oauth,
    ) {}

    public function connect(Request $request)
    {
        $state = $this->oauth->newState();
        $codeVerifier = config('services.mercadopago.oauth_use_pkce')
            ? $this->oauth->newCodeVerifier()
            : null;

        Cache::put('mercado_pago_oauth:' . $state, [
            'user_id' => Auth::id(),
            'code_verifier' => $codeVerifier,
        ], now()->addMinutes(10));

        return redirect()->away($this->oauth->authorizationUrl(
            $state,
            $codeVerifier ? $this->oauth->codeChallenge($codeVerifier) : null
        ));
    }

    public function callback(Request $request)
    {
        $state = (string) $request->query('state');
        $oauthAttempt = Cache::pull('mercado_pago_oauth:' . $state);

        abort_unless(
            $state && is_array($oauthAttempt),
            403,
            'Estado OAuth inválido.'
        );

        $codeVerifier = $oauthAttempt['code_verifier'] ?? null;

        if ($request->filled('error')) {
            return redirect()->to($this->sellerUrl())
                ->with('error', 'A conexão com o Mercado Pago foi cancelada.');
        }

        $code = $request->query('code');
        abort_unless($code, 422, 'Código OAuth não recebido.');

        try {
            $tokenData = $this->oauth->exchangeCode($code, $codeVerifier);

            abort_unless(
                !empty($tokenData['access_token']) && !empty($tokenData['user_id']),
                422,
                'Resposta OAuth do Mercado Pago incompleta.'
            );

            $seller = Seller::where('user_id', $oauthAttempt['user_id'])->firstOrFail();

            $seller->forceFill([
                'mercado_pago_user_id' => (string) ($tokenData['user_id'] ?? ''),
                'mercado_pago_access_token' => $tokenData['access_token'],
                'mercado_pago_refresh_token' => $tokenData['refresh_token'] ?? null,
                'mercado_pago_token_expires_at' => now()->addSeconds((int) ($tokenData['expires_in'] ?? 0)),
                'mercado_pago_connected_at' => now(),
            ])->save();
        } catch (\Throwable $exception) {
            Log::error('Erro ao conectar vendedor ao Mercado Pago via OAuth.', [
                'user_id' => Auth::id(),
                'error' => $exception->getMessage(),
            ]);

            return redirect()->to($this->sellerUrl())
                ->with('error', 'Não foi possível conectar a conta do Mercado Pago.');
        }

        return redirect()->to($this->sellerUrl())
            ->with('success', 'Conta do Mercado Pago conectada com sucesso.');
    }

    private function sellerUrl(): string
    {
        return rtrim(config('services.mercadopago.oauth_success_redirect_url'), '/') . '/seller';
    }
}
