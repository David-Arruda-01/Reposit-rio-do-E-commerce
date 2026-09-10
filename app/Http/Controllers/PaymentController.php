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
     * Renderiza o Checkout Bricks para o pedido.
     */
    public function checkout(Order $order)
    {
        abort_unless($order->user_id === Auth::id(), 403);

        if ($order->status === 'pago') {
            return back()->with('error', 'Este pedido já foi pago.');
        }
        $order->load('user');

        return view('payment.checkout', [
            'order' => $order,
            'publicKey' => config('services.mercadopago.public_key'),
        ]);
    }

    /**
     * Cria o pagamento enviado pelo Payment Brick.
     */
    public function processBrickPayment(Request $request, Order $order)
    {
        abort_unless($order->user_id === Auth::id(), 403);

        if ($order->status === 'pago') {
            return response()->json([
                'message' => 'Este pedido já foi pago.',
            ], 422);
        }

        $data = $request->validate([
            'token' => ['nullable', 'string'],
            'issuer_id' => ['nullable', 'string'],
            'payment_method_id' => ['required', 'string'],
            'installments' => ['required', 'integer', 'min:1'],
            'payer.email' => ['required', 'email'],
        ]);

        $paymentData = [
            'transaction_amount' => round((float) $order->total_amount, 2),
            'token' => $data['token'],
            'description' => 'Pedido #' . $order->id,
            'installments' => $data['installments'],
            'payment_method_id' => $data['payment_method_id'],
            'payer' => [
                'email' => $data['payer']['email'],
            ],
            'external_reference' => 'ORDER-' . $order->id,
            'notification_url' => rtrim(config('app.url'), '/') . route(
                'mercadopago.webhook',
                [],
                false
            ),
        ];

        if (empty($paymentData['token'])) {
            unset($paymentData['token']);
        }

        if (!empty($data['issuer_id'])) {
            $paymentData['issuer_id'] = $data['issuer_id'];
        }

        try {
            $payment = $this->mercadoPago->createPayment($paymentData);

            Log::info('Pagamento criado pelo Checkout Bricks', [
                'order_id' => $order->id,
                'payment_id' => $payment->id ?? null,
                'status' => $payment->status ?? null,
            ]);

            return response()->json([
                'id' => $payment->id ?? null,
                'status' => $payment->status ?? null,
                'status_detail' => $payment->status_detail ?? null,
            ]);
        } catch (\Throwable $e) {
            Log::error('Erro ao criar pagamento pelo Checkout Bricks', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Não foi possível processar o pagamento.',
            ], 422);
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

            return view('payment.failure', [
                'paymentId' => null,
                'status' => 'missing_payment_id',
                'orderId' => $this->extractOrderId(
                    $request->get('external_reference')
                ),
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

            $paymentStatus = $payment->status ?? null;

            if ($paymentStatus !== 'approved') {

                Log::warning(
                    'SUCCESS - Pagamento ainda não está aprovado.',
                    [
                        'payment_id' => $paymentId,
                        'status' => $paymentStatus,
                    ]
                );

                $view = in_array($paymentStatus, [
                    'pending',
                    'in_process',
                    'authorized',
                ], true)
                    ? 'payment.pending'
                    : 'payment.failure';

                return view($view, [
                    'paymentId' => $paymentId,
                    'status' => $paymentStatus,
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

            return view('payment.success', [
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

            return view('payment.failure', [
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
        return view('payment.pending', [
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
        return view('payment.failure', [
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
        Log::info('========================================');
        Log::info('MERCADO PAGO WEBHOOK - INÍCIO');
        Log::info('========================================');

        /*
    |--------------------------------------------------------------------------
    | 1. LOG DO WEBHOOK RECEBIDO
    |--------------------------------------------------------------------------
    */

        Log::info('Webhook Mercado Pago recebido.', [
            'body' => $request->all(),
            'query' => $request->query(),
        ]);

        /*
    |--------------------------------------------------------------------------
    | 2. HEADERS IMPORTANTES
    |--------------------------------------------------------------------------
    */
        Log::info('DEBUG - CONTEÚDO REAL DA REQUISIÇÃO', [
            'raw_content' => $request->getContent(),
            'all' => $request->all(),
            'json' => $request->json()->all(),
            'content_type' => $request->header('Content-Type'),
        ]);

        $xSignature = $request->header('x-signature');
        $xRequestId = $request->header('x-request-id');

        Log::info('DEBUG - Headers do webhook', [
            'x_signature' => $xSignature,
            'x_request_id' => $xRequestId,
        ]);

        /*
    |--------------------------------------------------------------------------
    | 3. IDENTIFICAR O TÓPICO
    |--------------------------------------------------------------------------
    */


        $topic = $request->input('type')
            ?? $request->input('topic')
            ?? $request->query('type')
            ?? $request->query('topic');

        Log::info('DEBUG - Tópico identificado.', [
            'topic' => $topic,
            'live_mode' => $request->input('live_mode'),
            'configured_mode' => config('services.mercadopago.mode'),
        ]);

        /*
    |--------------------------------------------------------------------------
    | 4. IGNORAR EVENTOS DIFERENTES DE PAYMENT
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
    | 5. OBTER DATA.ID PARA VALIDAÇÃO DA ASSINATURA
    |--------------------------------------------------------------------------
    |
    | O formato oficial do Webhook pode enviar:
    |
    | data: {
    |     id: "123456"
    | }
    |
    */

        $signatureDataId = data_get($request->all(), 'data.id')
            ?? $request->query('data.id')
            ?? $request->query('data_id')
            ?? $request->input('data_id');

        /*
    |--------------------------------------------------------------------------
    | 6. OBTER O PAYMENT ID
    |--------------------------------------------------------------------------
    */

        $paymentId = $signatureDataId;

        if (!$paymentId) {

            $paymentId = $request->input('id')
                ?? $request->query('id');
        }

        /*
    |--------------------------------------------------------------------------
    | 7. CASO O RESOURCE VENHA COMO URL
    |--------------------------------------------------------------------------
    */

        if (!$paymentId) {

            $resource = $request->input('resource')
                ?? $request->query('resource');

            if ($resource) {

                if (filter_var($resource, FILTER_VALIDATE_URL)) {

                    $paymentId = basename(parse_url($resource, PHP_URL_PATH));
                } else {

                    $paymentId = $resource;
                }
            }
        }

        /*
    |--------------------------------------------------------------------------
    | 8. LOG DOS IDs
    |--------------------------------------------------------------------------
    */

        Log::info('DEBUG - IDs normalizados.', [
            'signature_data_id' => $signatureDataId,
            'payment_id' => $paymentId,
        ]);

        /*
    |--------------------------------------------------------------------------
    | 9. VALIDAR PAYMENT ID
    |--------------------------------------------------------------------------
    */

        if (!$paymentId) {

            Log::warning('Webhook recebido sem Payment ID.', [
                'body' => $request->all(),
                'query' => $request->query(),
            ]);

            return response()->json([
                'status' => 'invalid_request',
            ], 400);
        }

        /*
    |--------------------------------------------------------------------------
    | 10. OBTER WEBHOOK SECRET
    |--------------------------------------------------------------------------
    */

        $secret = config('services.mercadopago.webhook_secret');

        if (empty($secret)) {

            Log::error('MERCADO_PAGO_WEBHOOK_SECRET não configurada.');

            return response()->json([
                'status' => 'configuration_error',
            ], 500);
        }

        Log::info('DEBUG - Webhook Secret configurado.', [
            'secret_exists' => true,
            'secret_length' => strlen($secret),
        ]);

        /*
    |--------------------------------------------------------------------------
    | 11. VALIDAR ASSINATURA
    |--------------------------------------------------------------------------
    */

        if (!$xSignature || !$xRequestId) {

            Log::warning('Webhook sem headers de assinatura.', [
                'has_x_signature' => !empty($xSignature),
                'has_x_request_id' => !empty($xRequestId),
            ]);

            return response()->json([
                'status' => 'invalid_signature',
            ], 401);
        }

        /*
    |--------------------------------------------------------------------------
    | 12. VALIDAÇÃO OFICIAL DO SDK
    |--------------------------------------------------------------------------
    */

        try {

            /*
        |--------------------------------------------------------------------------
        | WEBHOOK MODERNO
        |--------------------------------------------------------------------------
        |
        | Quando temos data.id, usamos o validador oficial.
        |
        */

            if ($signatureDataId) {

                WebhookSignatureValidator::validate(
                    $xSignature,
                    $xRequestId,
                    $signatureDataId,
                    $secret
                );

                Log::info('ASSINATURA VALIDADA COM SUCESSO.', [
                    'payment_id' => $paymentId,
                    'signature_data_id' => $signatureDataId,
                ]);
            } else {

                /*
            |--------------------------------------------------------------------------
            | WEBHOOK FEED / FORMATO ANTIGO
            |--------------------------------------------------------------------------
            |
            | Não possui data.id.
            | Registramos para análise.
            |
            */

                Log::warning(
                    'Webhook payment recebido sem data.id para validação oficial.',
                    [
                        'payment_id' => $paymentId,
                        'body' => $request->all(),
                        'query' => $request->query(),
                    ]
                );

                /*
            | Por enquanto não bloqueamos automaticamente aqui.
            | O pagamento será confirmado diretamente na API.
            */
            }
        } catch (InvalidWebhookSignatureException $e) {

            Log::warning('ASSINATURA INVÁLIDA - WEBHOOK BLOQUEADO.', [
                'payment_id' => $paymentId,
                'signature_data_id' => $signatureDataId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'invalid_signature',
            ], 401);
        } catch (\Throwable $e) {

            Log::error('ERRO AO VALIDAR ASSINATURA.', [
                'payment_id' => $paymentId,
                'error_class' => get_class($e),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
            ], 500);
        }

        /*
    |--------------------------------------------------------------------------
    | 13. TESTE DO PAINEL DO MERCADO PAGO
    |--------------------------------------------------------------------------
    */

        if ((string) $paymentId === '123456') {

            Log::info('Simulação do Mercado Pago recebida.');

            return response()->json([
                'status' => 'received',
            ], 200);
        }

        /*
    |--------------------------------------------------------------------------
    | 14. CONSULTAR PAGAMENTO NA API DO MERCADO PAGO
    |--------------------------------------------------------------------------
    */

        try {

            $paymentId = (string) $paymentId;

            Log::info('WEBHOOK - Consultando pagamento.', [
                'payment_id' => $paymentId,
            ]);

            $payment = $this->mercadoPago->getPayment($paymentId);

            Log::info('WEBHOOK - Pagamento consultado.', [
                'payment_id' => $payment->id ?? null,
                'status' => $payment->status ?? null,
                'status_detail' => $payment->status_detail ?? null,
                'live_mode' => $payment->live_mode ?? null,
                'external_reference' => $payment->external_reference ?? null,
                'transaction_amount' => $payment->transaction_amount ?? null,
            ]);

            /*
        |--------------------------------------------------------------------------
        | 15. VERIFICAR STATUS
        |--------------------------------------------------------------------------
        */

            if (($payment->status ?? null) !== 'approved') {

                Log::info('Pagamento ainda não está aprovado.', [
                    'payment_id' => $payment->id ?? null,
                    'status' => $payment->status ?? null,
                ]);

                return response()->json([
                    'status' => 'received',
                ], 200);
            }

            /*
        |--------------------------------------------------------------------------
        | 16. OBTER EXTERNAL REFERENCE
        |--------------------------------------------------------------------------
        */

            $externalReference = $payment->external_reference ?? null;

            if (!$externalReference) {

                Log::warning('Pagamento aprovado sem external_reference.', [
                    'payment_id' => $payment->id,
                ]);

                return response()->json([
                    'status' => 'received',
                ], 200);
            }

            /*
        |--------------------------------------------------------------------------
        | 17. EXTRAIR ID DO PEDIDO
        |--------------------------------------------------------------------------
        |
        | Exemplo:
        |
        | ORDER-48
        |
        | Resultado:
        |
        | 48
        |
        */

            if (!preg_match(
                '/^ORDER-(\d+)$/',
                $externalReference,
                $matches
            )) {

                Log::warning('external_reference inválida.', [
                    'payment_id' => $payment->id,
                    'external_reference' => $externalReference,
                ]);

                return response()->json([
                    'status' => 'received',
                ], 200);
            }

            $orderId = (int) $matches[1];

            Log::info('ID do pedido encontrado.', [
                'order_id' => $orderId,
                'payment_id' => $payment->id,
            ]);

            /*
        |--------------------------------------------------------------------------
        | 18. ATUALIZAR PEDIDO
        |--------------------------------------------------------------------------
        */

            DB::transaction(function () use (
                $orderId,
                $payment,
                $paymentId
            ) {

                $order = Order::lockForUpdate()->find($orderId);

                /*
            |--------------------------------------------------------------------------
            | PEDIDO NÃO ENCONTRADO
            |--------------------------------------------------------------------------
            */

                if (!$order) {

                    Log::warning('Pedido não encontrado.', [
                        'order_id' => $orderId,
                        'payment_id' => $paymentId,
                    ]);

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
            | CONFERIR VALOR
            |--------------------------------------------------------------------------
            */

                $paymentAmount = (float) $payment->transaction_amount;
                $orderAmount = (float) $order->total_amount;

                if (abs($paymentAmount - $orderAmount) > 0.01) {

                    Log::error('Valor do pagamento diferente do pedido.', [
                        'order_id' => $order->id,
                        'payment_id' => $payment->id,
                        'order_amount' => $orderAmount,
                        'payment_amount' => $paymentAmount,
                    ]);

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

                Log::info('========================================');

                Log::info('PEDIDO MARCADO COMO PAGO COM SUCESSO', [
                    'order_id' => $order->id,
                    'payment_id' => $payment->id,
                    'amount' => $paymentAmount,
                ]);

                Log::info('========================================');
            });

            /*
        |--------------------------------------------------------------------------
        | 19. RESPOSTA AO MERCADO PAGO
        |--------------------------------------------------------------------------
        */

            return response()->json([
                'status' => 'received',
            ], 200);
        } catch (\Throwable $e) {

            Log::error('Erro ao processar webhook do Mercado Pago.', [
                'payment_id' => $paymentId,
                'error_class' => get_class($e),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
            ], 500);
        }
    }
}
