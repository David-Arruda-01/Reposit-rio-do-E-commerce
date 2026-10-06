<?php

namespace App\Http\Controllers;

use App\Models\Seller;
use App\Services\MercadoPagoOAuthService;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class MercadoPagoConnectionController extends Controller
{
    public function connect(Request $request, MercadoPagoOAuthService $oauth)
    {
        $state = Str::random(40);
        $codeVerifier = $oauth->createPkceVerifier();

        try {
            $authorizationUrl = $oauth->createAuthorizationUrl($state, $codeVerifier);
        } catch (RuntimeException $exception) {
            return redirect()->route('seller.index')->with('error', $exception->getMessage());
        }

        $request->session()->put('mercado_pago_oauth', [
            'state' => $state,
            'code_verifier' => $codeVerifier,
        ]);

        return redirect()->away($authorizationUrl);
    }

    public function callback(Request $request, MercadoPagoOAuthService $oauth)
    {
        $expected = $request->session()->pull('mercado_pago_oauth');
        $state = $request->query('state');

        if (
            !is_array($expected)
            || !is_string($expected['state'] ?? null)
            || !is_string($expected['code_verifier'] ?? null)
            || !is_string($state)
            || !hash_equals($expected['state'], $state)
        ) {
            abort(403, 'A validação de segurança OAuth do Mercado Pago falhou. Tente conectar novamente.');
        }

        if ($request->filled('error')) {
            return redirect()->route('seller.index')
                ->with('error', 'A conexão com o Mercado Pago foi cancelada ou recusada.');
        }

        $code = $request->query('code');

        if (!is_string($code) || $code === '') {
            return redirect()->route('seller.index')
                ->with('error', 'O Mercado Pago não retornou o código de autorização.');
        }

        $seller = Seller::firstOrCreate(
            ['user_id' => Auth::id()],
            ['name' => Auth::user()->name]
        );

        try {
            $oauth->connectSeller($seller, $code, $expected['code_verifier']);
        } catch (RequestException | RuntimeException $exception) {
            Log::error('Falha ao conectar conta do vendedor ao Mercado Pago', [
                'seller_id' => $seller->id,
                'exception' => $exception::class,
                'http_status' => $exception instanceof RequestException ? $exception->response?->status() : null,
            ]);

            return redirect()->route('seller.index')
                ->with('error', 'Não foi possível conectar a conta Mercado Pago. Verifique a configuração e tente novamente.');
        }

        return redirect()->route('seller.index')
            ->with('success', 'Conta Mercado Pago conectada com sucesso.');
    }
}
