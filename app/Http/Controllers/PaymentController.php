<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Services\MercadoPagoService;
use MercadoPago\Webhook\WebhookSignatureValidator;
use MercadoPago\Exceptions\InvalidWebhookSignatureException;

class PaymentController extends Controller
{
    protected MercadoPagoService $mercadoPago;

    public function __construct(MercadoPagoService $mercadoPago)
    {
        $this->mercadoPago = $mercadoPago;
    }

    /**
     * Cria a preferência e envia o cliente
     * para o Checkout Pro.
     */
    public function checkout(Order $order)
    {
        /*
         * Segurança:
         * somente o dono do pedido pode pagar.
         */
        abort_unless(
            $order->user_id === Auth::id(),
            403
        );
        /*
         * Não permite pagamento de pedido já pago.
         */
        if ($order->status === 'pago') {
            return back()->with(
                'error',
                'Este pedido já foi pago.'
            );
        }
        /*
         * Carrega os itens do pedido.
         */
        $order->load([
            'user',
            'items.itemable',
            'items.seller',
        ]);

        /*
         * Não permite pagamento de pedido vazio.
         */
        if ($order->items->isEmpty()) {
            return back()->with(
                'error',
                'Este pedido não possui itens.'
            );
        }

        $items = [];

        foreach ($order->items as $orderItem) {

            /*
             * itemable funciona para Product e Service.
             */
            $item = $orderItem->itemable;

            if (!$item) {
                Log::warning(
                    'Item do pedido não encontrado.',
                    [
                        'order_item_id' => $orderItem->id,
                    ]
                );

                continue;
            }

            /*
             * Dados EXATOS da sua tabela order_items.
             */
            $quantity = (int) $orderItem->quantity;

            $unitPrice = (float) $orderItem->unit_price;

            /*
             * Segurança contra valores inválidos.
             */
            if ($quantity <= 0 || $unitPrice < 0) {
                continue;
            }

            $items[] = [
                'id' => (string) $orderItem->itemable_id,

                'title' => (string) $item->name,

                'description' => (string) (
                    $item->description ?? ''
                ),

                'quantity' => $quantity,

                'currency_id' => 'BRL',

                'unit_price' => round(
                    $unitPrice,
                    2
                ),
            ];
        }

        if (empty($items)) {
            return back()->with(
                'error',
                'Não foi possível encontrar os produtos/serviços deste pedido.'
            );
        }


        //Verificar se o access token está configurado


        $accessToken = config('services.mercadopago.access_token');

        Log::info('DEBUG - Mercado Pago Token Environment', [
            'exists' => !empty($accessToken),
            'prefix' => substr($accessToken ?? '', 0, 15),
            'length' => strlen($accessToken ?? ''),
        ]);
        /*
|--------------------------------------------------------------------------
| URL DO WEBHOOK
|--------------------------------------------------------------------------
*/

        $baseUrl = rtrim(config('app.url'), '/');

        $successUrl = $baseUrl . '/pagamento/mercadopago/sucesso';
        $failureUrl = $baseUrl . '/pagamento/mercadopago/falha';
        $pendingUrl = $baseUrl . '/pagamento/mercadopago/pendente';
        $notificationUrl = $baseUrl . '/api/mercadopago/webhook';

        /*
|--------------------------------------------------------------------------
| DEBUG ANTES DE CRIAR A PREFERÊNCIA
|--------------------------------------------------------------------------
*/

        Log::info('DEBUG - Criando preferência Mercado Pago', [
            'order_id' => $order->id,
            'notification_url' => $notificationUrl,
            'external_reference' => 'ORDER-' . $order->id,
        ]);


        /*
    |--------------------------------------------------------------------------
    | DADOS DA PREFERÊNCIA
    |--------------------------------------------------------------------------
    */

        $preferenceData = [
            'items' => $items,

            'payer' => [
                'name' => $order->user->name,
                'email' => $order->user->email,
            ],

            /*
     * Referência para identificar o pedido
     * quando o pagamento voltar pelo webhook.
     */
            'external_reference' => 'ORDER-' . $order->id,

            /*
     * URL pública que receberá o webhook.
     */
            'notification_url' => $notificationUrl,

            /*
     * Informação adicional do pedido.
     */
            'metadata' => [
                'order_id' => $order->id,
            ],

            /*
     * URLs para onde o comprador será redirecionado.
     */
            'back_urls' => [
                'success' => $successUrl,
                'failure' => $failureUrl,
                'pending' => $pendingUrl,
            ],

            /*
     * Retorna automaticamente após pagamento aprovado.
     */
            'auto_return' => 'approved',
        ];


        /*
|--------------------------------------------------------------------------
| DEBUG - CONFIRMA EXATAMENTE O QUE SERÁ ENVIADO
|--------------------------------------------------------------------------
*/

        Log::info('DEBUG - URLs FINAIS enviadas ao Mercado Pago', [
            'order_id' => $order->id,
            'app_url' => config('app.url'),
            'success_url' => $successUrl,
            'failure_url' => $failureUrl,
            'pending_url' => $pendingUrl,
            'notification_url' => $notificationUrl,
            'preference_data' => $preferenceData,
        ]);

        try {

            $preference = $this->mercadoPago
                ->createPreference($preferenceData);

            Log::info('DEBUG - Preferência criada - dados retornados', [
                'order_id' => $order->id,
                'preference_id' => $preference->id ?? null,
                'init_point' => $preference->init_point ?? null,
                'sandbox_init_point' => $preference->sandbox_init_point ?? null,
                'external_reference' => $preference->external_reference ?? null,
                'notification_url' => $preference->notification_url ?? null,
                'auto_return' => $preference->auto_return ?? null,
            ]);

            /*
             * Redireciona para o Checkout Pro.
             */
            $mode = config('services.mercadopago.mode');

            $checkoutUrl = $mode === 'sandbox'
                ? $preference->sandbox_init_point
                : $preference->init_point;

            Log::info('DEBUG - Redirecionando para Checkout Mercado Pago', [
                'mode' => $mode,
                'checkout_url' => $checkoutUrl,
            ]);

            return redirect()->away($checkoutUrl);
        } catch (\Throwable $e) {

            Log::error(
                'Erro ao criar preferência Mercado Pago.',
                [
                    'order_id' => $order->id,
                    'error' => $e->getMessage(),
                ]
            );

            return back()->with(
                'error',
                'Não foi possível iniciar o pagamento.'
            );
        }
    }

    /**
     * Pagamento aprovado.
     */
    public function success(Request $request)
    {
        Log::info('MERCADO PAGO - RETORNO SUCCESS RECEBIDO', [
            'query' => $request->query(),
        ]);

        /*
    |--------------------------------------------------------------------------
    | O Mercado Pago pode retornar o ID com nomes diferentes
    |--------------------------------------------------------------------------
    */

        $paymentId = $request->get('payment_id')
            ?? $request->get('collection_id');

        if (!$paymentId) {

            Log::warning(
                'Retorno SUCCESS sem payment_id.',
                [
                    'query' => $request->query(),
                ]
            );

            return view('payments.success', [
                'paymentId' => null,
                'status' => $request->get('status'),
                'orderId' => null,
            ]);
        }

        try {

            /*
        |--------------------------------------------------------------------------
        | CONSULTA O PAGAMENTO DIRETAMENTE NA API
        |--------------------------------------------------------------------------
        |
        | Não confiamos apenas nos parâmetros da URL.
        |
        */

            Log::info(
                'SUCCESS - Consultando pagamento no Mercado Pago.',
                [
                    'payment_id' => $paymentId,
                ]
            );

            $payment = $this->mercadoPago->getPayment($paymentId);

            Log::info(
                'SUCCESS - Pagamento consultado.',
                [
                    'payment_id' => $payment->id ?? null,
                    'status' => $payment->status ?? null,
                    'external_reference' =>
                    $payment->external_reference ?? null,
                    'transaction_amount' =>
                    $payment->transaction_amount ?? null,
                ]
            );

            /*
        |--------------------------------------------------------------------------
        | SOMENTE PAGAMENTO APPROVED
        |--------------------------------------------------------------------------
        */

            if (($payment->status ?? null) !== 'approved') {

                Log::warning(
                    'SUCCESS - Pagamento ainda não está aprovado.',
                    [
                        'payment_id' => $paymentId,
                        'status' => $payment->status ?? null,
                    ]
                );

                return view('payments.pending', [
                    'paymentId' => $paymentId,
                    'status' => $payment->status ?? null,
                    'orderId' => null,
                ]);
            }

            /*
        |--------------------------------------------------------------------------
        | RECUPERA O PEDIDO PELO EXTERNAL_REFERENCE
        |--------------------------------------------------------------------------
        */

            $externalReference = $payment->external_reference ?? null;

            if (
                !$externalReference ||
                !preg_match(
                    '/^ORDER-(\d+)$/',
                    $externalReference,
                    $matches
                )
            ) {

                Log::error(
                    'SUCCESS - external_reference inválida.',
                    [
                        'payment_id' => $paymentId,
                        'external_reference' => $externalReference,
                    ]
                );

                abort(400, 'Referência do pedido inválida.');
            }

            $orderId = (int) $matches[1];

            $order = Order::find($orderId);

            if (!$order) {

                Log::error(
                    'SUCCESS - Pedido não encontrado.',
                    [
                        'order_id' => $orderId,
                        'payment_id' => $paymentId,
                    ]
                );

                abort(404, 'Pedido não encontrado.');
            }

            /*
        |--------------------------------------------------------------------------
        | SEGURANÇA
        |--------------------------------------------------------------------------
        */

            if ($order->user_id !== Auth::id()) {

                Log::warning(
                    'SUCCESS - Usuário tentou acessar pedido de outro usuário.',
                    [
                        'order_id' => $order->id,
                        'user_id' => Auth::id(),
                    ]
                );

                abort(403);
            }

            /*
        |--------------------------------------------------------------------------
        | CONFERE O VALOR
        |--------------------------------------------------------------------------
        */

            $paymentAmount =
                (float) ($payment->transaction_amount ?? 0);

            $orderAmount =
                (float) $order->total_amount;

            if (abs($paymentAmount - $orderAmount) > 0.01) {

                Log::error(
                    'SUCCESS - Valor do pagamento diferente do pedido.',
                    [
                        'order_id' => $order->id,
                        'payment_id' => $paymentId,
                        'order_amount' => $orderAmount,
                        'payment_amount' => $paymentAmount,
                    ]
                );

                abort(400, 'Valor do pagamento inválido.');
            }

            /*
        |--------------------------------------------------------------------------
        | ATUALIZA O PEDIDO
        |--------------------------------------------------------------------------
        */

            if ($order->status !== 'pago') {

                $order->update([
                    'status' => 'pago',
                    'mercado_pago_payment_id' =>
                    (string) $payment->id,
                ]);

                Log::info(
                    'SUCCESS - Pedido marcado como PAGO.',
                    [
                        'order_id' => $order->id,
                        'payment_id' => $payment->id,
                    ]
                );
            } else {

                Log::info(
                    'SUCCESS - Pedido já estava pago.',
                    [
                        'order_id' => $order->id,
                        'payment_id' => $payment->id,
                    ]
                );
            }

            /*
        |--------------------------------------------------------------------------
        | MOSTRA A PÁGINA DE SUCESSO
        |--------------------------------------------------------------------------
        */

            return view('payments.success', [
                'paymentId' => $payment->id,
                'status' => $payment->status,
                'orderId' => $order->id,
            ]);
        } catch (\Throwable $e) {

            Log::error(
                'Erro ao processar retorno SUCCESS do Mercado Pago.',
                [
                    'payment_id' => $paymentId,
                    'error' => $e->getMessage(),
                ]
            );

            return view('payments.failure', [
                'paymentId' => $paymentId,
                'status' => 'error',
                'orderId' => null,
            ]);
        }
    }

    /**
     * Pagamento pendente.
     */
    public function pending(Request $request)
    {
        return view('payments.pending', [
            'paymentId' => $request->get('payment_id'),
            'status' => $request->get('status'),
            'orderId' => $this->extractOrderId(
                $request->get('external_reference')
            ),
        ]);
    }

    /**
     * Pagamento recusado.
     */
    public function failure(Request $request)
    {
        return view('payments.failure', [
            'paymentId' => $request->get('payment_id'),
            'status' => $request->get('status'),
            'orderId' => $this->extractOrderId(
                $request->get('external_reference')
            ),
        ]);
    }

    /**
     * Extrai o ID do pedido.
     *
     * ORDER-123 → 123
     */
    private function extractOrderId(?string $reference): ?int
    {
        if (!$reference) {
            return null;
        }

        if (
            preg_match(
                '/^ORDER-(\d+)$/',
                $reference,
                $matches
            )
        ) {
            return (int) $matches[1];
        }

        return null;
    }

    /**
     * Webhook do Mercado Pago.
     */
    public function webhook(Request $request)
    {
        /*
    |--------------------------------------------------------------------------
    | DEBUG 1 - WEBHOOK COMPLETO RECEBIDO
    |--------------------------------------------------------------------------
    */

        Log::info('========================================');
        Log::info('MERCADO PAGO WEBHOOK - INÍCIO');
        Log::info('========================================');

        Log::info('Webhook Mercado Pago recebido.', [
            'body' => $request->all(),
            'query' => $request->query(),
        ]);

        /*
    |--------------------------------------------------------------------------
    | DEBUG 2 - HEADERS IMPORTANTES
    |--------------------------------------------------------------------------
    */

        $xSignature = $request->header('x-signature');
        $xRequestId = $request->header('x-request-id');

        Log::info('DEBUG - Headers do webhook', [
            'x_signature' => $xSignature,
            'x_request_id' => $xRequestId,
            'all_headers' => $request->headers->all(),
        ]);

        /*
    |--------------------------------------------------------------------------
    | 1. IDENTIFICAR O TÓPICO
    |--------------------------------------------------------------------------
    */

        $topic = $request->input('type')
            ?? $request->input('topic')
            ?? $request->query('type')
            ?? $request->query('topic');

        Log::info('DEBUG - Tópico do webhook identificado.', [
            'topic' => $topic,
        ]);
        Log::info('DEBUG - Ambiente Mercado Pago', [
            'access_token_exists' => !empty(config('services.mercadopago.access_token')),
            'app_env' => config('app.env'),
        ]);

        /*
    |--------------------------------------------------------------------------
    | 2. IGNORAR EVENTOS QUE NÃO SÃO PAYMENT
    |--------------------------------------------------------------------------
    */

        if ($topic !== 'payment') {

            Log::info('Webhook ignorado: tópico não é payment.', [
                'topic' => $topic,
            ]);

            return response()->json([
                'status' => 'ignored',
            ], 200);
        }

        /*
    |--------------------------------------------------------------------------
    | 3. OBTER O DATA.ID PARA A ASSINATURA
    |--------------------------------------------------------------------------
    |
    | IMPORTANTE:
    |
    | $signatureDataId é utilizado SOMENTE para validar
    | a assinatura do webhook.
    |
    | NÃO devemos colocar automaticamente o payment ID aqui.
    |
    */

        $signatureDataId = data_get($request->all(), 'data.id')
            ?? $request->query('data.id')
            ?? $request->query('data_id')
            ?? $request->input('data_id');

        /*
    |--------------------------------------------------------------------------
    | 4. OBTER O PAYMENT ID
    |--------------------------------------------------------------------------
    |
    | O Mercado Pago pode enviar:
    |
    | Formato novo:
    |
    | {
    |     "type": "payment",
    |     "data": {
    |         "id": "123456"
    |     }
    | }
    |
    | Formato Feed:
    |
    | {
    |     "resource": "123456",
    |     "topic": "payment",
    |     "id": "123456"
    | }
    |
    */

        $paymentId = $signatureDataId;

        if (!$paymentId) {

            $paymentId = $request->input('id')
                ?? $request->query('id')
                ?? $request->input('resource')
                ?? $request->query('resource');
        }

        /*
    |--------------------------------------------------------------------------
    | 5. DEBUG DOS IDs
    |--------------------------------------------------------------------------
    */

        Log::info('DEBUG - IDs normalizados do webhook', [
            'topic' => $topic,
            'signature_data_id' => $signatureDataId,
            'payment_id' => $paymentId,
        ]);

        /*
    |--------------------------------------------------------------------------
    | 6. VALIDAR SE ENCONTRAMOS O PAYMENT ID
    |--------------------------------------------------------------------------
    */

        if (!$paymentId) {

            Log::warning('Webhook Mercado Pago sem Payment ID.', [
                'topic' => $topic,
                'body' => $request->all(),
                'query' => $request->query(),
            ]);

            return response()->json([
                'status' => 'invalid_request',
            ], 400);
        }

        /*
    |--------------------------------------------------------------------------
    | 7. VALIDAR HEADERS DA ASSINATURA
    |--------------------------------------------------------------------------
    */

        if (!$xSignature || !$xRequestId) {

            Log::warning(
                'Webhook Mercado Pago sem headers de assinatura.',
                [
                    'has_x_signature' => !empty($xSignature),
                    'has_x_request_id' => !empty($xRequestId),
                ]
            );

            return response()->json([
                'status' => 'invalid_signature',
            ], 401);
        }

        /*
    |--------------------------------------------------------------------------
    | 8. OBTER WEBHOOK SECRET
    |--------------------------------------------------------------------------
    */

        $secret = config('services.mercadopago.webhook_secret');

        Log::info('DEBUG - Webhook Secret', [
            'secret_exists' => !empty($secret),
            'secret_length' => $secret ? strlen($secret) : 0,
            'secret_preview' => $secret
                ? substr($secret, 0, 5) . '...'
                : null,
        ]);

        if (empty($secret)) {

            Log::error(
                'MERCADO_PAGO_WEBHOOK_SECRET não configurada.'
            );

            return response()->json([
                'status' => 'configuration_error',
            ], 500);
        }

        /*
    |--------------------------------------------------------------------------
    | 9. VALIDAR ASSINATURA DO WEBHOOK
    |--------------------------------------------------------------------------
    |
    | IMPORTANTE:
    |
    | Aqui usamos $signatureDataId.
    |
    | NÃO usamos $paymentId automaticamente, porque o SDK
    | espera especificamente o data.id na construção do manifesto.
    |
    */

        Log::info('DEBUG - Antes da validação da assinatura', [
            'payment_id' => $paymentId,
            'signature_data_id' => $signatureDataId,
            'x_signature' => $xSignature,
            'x_request_id' => $xRequestId,
        ]);

        /*
    |--------------------------------------------------------------------------
    | DEBUG AVANÇADO - DESCOBRIR MANIFEST CORRETO
    |--------------------------------------------------------------------------
    */

        preg_match('/ts=(\d+)/', $xSignature, $tsMatches);
        preg_match('/v1=([a-f0-9]+)/', $xSignature, $hashMatches);

        $ts = $tsMatches[1] ?? null;
        $receivedHash = $hashMatches[1] ?? null;

        $debugManifests = [
            'normal' =>
            "id:{$signatureDataId};request-id:{$xRequestId};ts:{$ts};",

            'payment_id' =>
            "id:{$paymentId};request-id:{$xRequestId};ts:{$ts};",

            'lowercase_id' =>
            "id:" . strtolower($signatureDataId) .
                ";request-id:{$xRequestId};ts:{$ts};",

            'without_final_semicolon' =>
            "id:{$signatureDataId};request-id:{$xRequestId};ts:{$ts}",

            'query_only' =>
            "id:" . ($request->query('data_id') ?? '') .
                ";request-id:{$xRequestId};ts:{$ts};",
        ];

        foreach ($debugManifests as $name => $manifest) {

            $calculatedHash = hash_hmac(
                'sha256',
                $manifest,
                $secret
            );

            Log::info('DEBUG - Teste de assinatura', [
                'version' => $name,
                'manifest' => $manifest,
                'calculated_hash' => $calculatedHash,
                'received_hash' => $receivedHash,
                'matches' => hash_equals(
                    $calculatedHash,
                    $receivedHash ?? ''
                ),
            ]);


            try {

                WebhookSignatureValidator::validate(
                    $xSignature,
                    $xRequestId,
                    $signatureDataId,
                    $secret
                );

                Log::info(
                    'DEBUG - Assinatura do webhook VALIDADA COM SUCESSO.',
                    [
                        'payment_id' => $paymentId,
                        'signature_data_id' => $signatureDataId,
                    ]
                );
            } catch (InvalidWebhookSignatureException $e) {

                Log::warning(
                    'ASSINATURA INVÁLIDA - Webhook bloqueado.',
                    [
                        'payment_id' => $paymentId,
                        'signature_data_id' => $signatureDataId,
                        'x_signature' => $xSignature,
                        'x_request_id' => $xRequestId,
                        'error' => $e->getMessage(),
                    ]
                );

                return response()->json([
                    'status' => 'invalid_signature',
                ], 401);
            } catch (\Throwable $e) {

                Log::error(
                    'ERRO AO VALIDAR ASSINATURA.',
                    [
                        'payment_id' => $paymentId,
                        'signature_data_id' => $signatureDataId,
                        'error_class' => get_class($e),
                        'error' => $e->getMessage(),
                    ]
                );

                return response()->json([
                    'status' => 'error',
                ], 500);
            }

            /*
    |--------------------------------------------------------------------------
    | 10. TESTE DO PAINEL DO MERCADO PAGO
    |--------------------------------------------------------------------------
    */

            if ((string) $paymentId === '123456') {

                Log::info(
                    'DEBUG - Simulação do Mercado Pago recebida.',
                    [
                        'payment_id' => $paymentId,
                    ]
                );

                return response()->json([
                    'status' => 'received',
                ], 200);
            }

            /*
    |--------------------------------------------------------------------------
    | 11. CONSULTAR O PAGAMENTO NO MERCADO PAGO
    |--------------------------------------------------------------------------
    */

            $paymentId = (string) $paymentId;

            try {

                Log::info(
                    'WEBHOOK - Antes de consultar pagamento',
                    [
                        'payment_id' => $paymentId,
                    ]
                );

                $payment = $this->mercadoPago->getPayment($paymentId);

                Log::info(
                    'WEBHOOK - Pagamento consultado',
                    [
                        'payment_id' => $payment->id ?? null,
                        'status' => $payment->status ?? null,
                        'status_detail' => $payment->status_detail ?? null,
                        'external_reference' => $payment->external_reference ?? null,
                        'transaction_amount' => $payment->transaction_amount ?? null,
                    ]
                );

                /*
        |--------------------------------------------------------------------------
        | 12. VERIFICAR STATUS DO PAGAMENTO
        |--------------------------------------------------------------------------
        */

                if ($payment->status !== 'approved') {

                    Log::info(
                        'Pagamento recebido, mas ainda não está aprovado.',
                        [
                            'payment_id' => $payment->id,
                            'status' => $payment->status,
                            'status_detail' => $payment->status_detail ?? null,
                        ]
                    );

                    return response()->json([
                        'status' => 'received',
                    ], 200);
                }

                /*
        |--------------------------------------------------------------------------
        | 13. PEGAR A EXTERNAL REFERENCE
        |--------------------------------------------------------------------------
        */

                $externalReference = $payment->external_reference;

                if (!$externalReference) {

                    Log::warning(
                        'Pagamento aprovado sem external_reference.',
                        [
                            'payment_id' => $payment->id,
                        ]
                    );

                    return response()->json([
                        'status' => 'received',
                    ], 200);
                }

                /*
        |--------------------------------------------------------------------------
        | 14. DESCOBRIR O ID DO PEDIDO
        |--------------------------------------------------------------------------
        |
        | Exemplo:
        |
        | ORDER-33
        |
        | Resultado:
        |
        | 33
        |
        */

                if (!preg_match(
                    '/^ORDER-(\d+)$/',
                    $externalReference,
                    $matches
                )) {

                    Log::warning(
                        'external_reference inválida.',
                        [
                            'payment_id' => $payment->id,
                            'external_reference' => $externalReference,
                        ]
                    );

                    return response()->json([
                        'status' => 'received',
                    ], 200);
                }

                $orderId = (int) $matches[1];

                Log::info(
                    'ID do pedido encontrado.',
                    [
                        'order_id' => $orderId,
                        'payment_id' => $payment->id,
                    ]
                );

                /*
        |--------------------------------------------------------------------------
        | 15. ATUALIZAR O PEDIDO
        |--------------------------------------------------------------------------
        */

                DB::transaction(function () use (
                    $orderId,
                    $payment,
                    $paymentId
                ) {

                    $order = Order::lockForUpdate()->find($orderId);

                    if (!$order) {

                        Log::warning(
                            'Pedido não encontrado.',
                            [
                                'order_id' => $orderId,
                                'payment_id' => $paymentId,
                            ]
                        );

                        return;
                    }

                    /*
            |--------------------------------------------------------------------------
            | IDEMPOTÊNCIA
            |--------------------------------------------------------------------------
            */

                    if ($order->status === 'pago') {

                        Log::info(
                            'Pedido já estava pago. Nenhuma alteração necessária.',
                            [
                                'order_id' => $order->id,
                                'payment_id' => $payment->id,
                            ]
                        );

                        return;
                    }

                    /*
            |--------------------------------------------------------------------------
            | CONFERIR O VALOR
            |--------------------------------------------------------------------------
            */

                    $paymentAmount = (float) $payment->transaction_amount;
                    $orderAmount = (float) $order->total_amount;

                    if (abs($paymentAmount - $orderAmount) > 0.01) {

                        Log::error(
                            'Valor do pagamento diferente do pedido.',
                            [
                                'order_id' => $order->id,
                                'payment_id' => $payment->id,
                                'order_amount' => $orderAmount,
                                'payment_amount' => $paymentAmount,
                            ]
                        );

                        return;
                    }

                    /*
            |--------------------------------------------------------------------------
            | MARCAR PEDIDO COMO PAGO
            |--------------------------------------------------------------------------
            */

                    $order->update([
                        'status' => 'pago',
                        'mercado_pago_payment_id' => (string) $payment->id,
                    ]);

                    Log::info(
                        '========================================'
                    );

                    Log::info(
                        'PEDIDO MARCADO COMO PAGO COM SUCESSO',
                        [
                            'order_id' => $order->id,
                            'payment_id' => $payment->id,
                            'amount' => $paymentAmount,
                        ]
                    );

                    Log::info(
                        '========================================'
                    );
                });

                /*
        |--------------------------------------------------------------------------
        | 16. RESPONDER AO MERCADO PAGO
        |--------------------------------------------------------------------------
        */

                return response()->json([
                    'status' => 'received',
                ], 200);
            } catch (\Throwable $e) {

                Log::error(
                    'Erro ao processar webhook do Mercado Pago.',
                    [
                        'payment_id' => $paymentId,
                        'error_class' => get_class($e),
                        'error' => $e->getMessage(),
                    ]
                );

                return response()->json([
                    'status' => 'error',
                ], 500);
            }
        }
    }
}
