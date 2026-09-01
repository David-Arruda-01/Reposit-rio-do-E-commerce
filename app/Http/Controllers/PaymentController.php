<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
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

        /*
         * Criamos a preferência.
         *
         * Neste primeiro teste NÃO vamos aplicar
         * marketplace_fee ainda.
         */
        $preferenceData = [
            'items' => $items,

            'payer' => [
                'name' => $order->user->name,
                'email' => $order->user->email,
            ],

            'external_reference' => 'ORDER-' . $order->id,

            'notification_url' => route('mercadopago.webhook'),
        ];

        try {

            $preference = $this->mercadoPago
                ->createPreference($preferenceData);

            Log::info(
                'Preferência Mercado Pago criada.',
                [
                    'order_id' => $order->id,
                    'preference_id' => $preference->id,
                ]
            );

            /*
             * Redireciona para o Checkout Pro.
             */
            return redirect()->away(
                $preference->sandbox_init_point
                    ?? $preference->init_point
            );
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
        return view('payments.success', [
            'paymentId' => $request->get('payment_id'),
            'status' => $request->get('status'),
            'orderId' => $this->extractOrderId(
                $request->get('external_reference')
            ),
        ]);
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
        Log::info('Webhook Mercado Pago recebido.', [
            'body' => $request->all(),
            'query' => $request->query(),
        ]);

        /*
     * ============================================================
     * 1. VALIDAR A ASSINATURA DO MERCADO PAGO
     * ============================================================
     */

        $xSignature = $request->header('x-signature');
        $xRequestId = $request->header('x-request-id');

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
     * O payment ID pode chegar no corpo:
     *
     * data.id
     *
     * ou como parâmetro:
     *
     * ?data.id=123
     */
        $dataId = $request->input('data.id')
            ?? $request->query('data.id');

        if (!$dataId) {

            Log::warning(
                'Webhook Mercado Pago sem data.id.'
            );

            return response()->json([
                'status' => 'invalid_request',
            ], 400);
        }

        /*
     * Obtém a chave secreta configurada no .env.
     */
        $secret = config('services.mercadopago.webhook_secret');

        if (empty($secret)) {

            Log::error(
                'MERCADO_PAGO_WEBHOOK_SECRET não configurada.'
            );

            return response()->json([
                'status' => 'configuration_error',
            ], 500);
        }

        try {

            /*
         * Validação da assinatura.
         *
         * O SDK verifica se o webhook realmente foi
         * assinado pelo Mercado Pago.
         */
            WebhookSignatureValidator::validate(
                $xSignature,
                $xRequestId,
                $dataId,
                $secret
            );

            Log::info(
                'Assinatura do webhook Mercado Pago validada.',
                [
                    'payment_id' => $dataId,
                ]
            );
        } catch (InvalidWebhookSignatureException $e) {

            Log::warning(
                'Assinatura do webhook Mercado Pago inválida.',
                [
                    'payment_id' => $dataId,
                    'error' => $e->getMessage(),
                ]
            );

            return response()->json([
                'status' => 'invalid_signature',
            ], 401);
        } catch (\Throwable $e) {

            Log::error(
                'Erro ao validar assinatura do webhook.',
                [
                    'payment_id' => $dataId,
                    'error' => $e->getMessage(),
                ]
            );

            return response()->json([
                'status' => 'error',
            ], 500);
        }

        /*
     * ============================================================
     * 2. PEGAR O PAYMENT ID
     * ============================================================
     */

        $paymentId = $request->input('data.id')
            ?? $request->query('data.id');

        if (!$paymentId) {

            Log::warning(
                'Webhook Mercado Pago sem payment ID.'
            );

            return response()->json([
                'status' => 'ignored',
            ], 200);
        }

        try {

            /*
         * ========================================================
         * 3. CONSULTAR O PAGAMENTO NO MERCADO PAGO
         * ========================================================
         */
            Log::info('WEBHOOK TESTE - C: antes de consultar pagamento', [
                'payment_id' => $paymentId,
            ]);

            $payment = $this->mercadoPago->getPayment($paymentId);

            Log::info('WEBHOOK TESTE - D: pagamento consultado', [
                'payment_id' => $payment->id ?? null,
                'status' => $payment->status ?? null,
            ]);

            Log::info(
                'Pagamento consultado no Mercado Pago.',
                [
                    'payment_id' => $payment->id,
                    'status' => $payment->status,
                    'status_detail' => $payment->status_detail ?? null,
                    'transaction_amount' =>
                    $payment->transaction_amount ?? null,
                    'external_reference' =>
                    $payment->external_reference ?? null,
                ]
            );

            /*
         * ========================================================
         * 4. SOMENTE APPROVED PODE MARCAR COMO PAGO
         * ========================================================
         */

            if ($payment->status !== 'approved') {

                Log::info(
                    'Pagamento ainda não aprovado.',
                    [
                        'payment_id' => $payment->id,
                        'status' => $payment->status,
                    ]
                );

                return response()->json([
                    'status' => 'received',
                ], 200);
            }

            /*
         * ========================================================
         * 5. RECUPERAR ORDER-ID
         * ========================================================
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
         * Exemplo:
         *
         * ORDER-6
         *
         * vira:
         *
         * 6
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

            /*
         * ========================================================
         * 6. LOCALIZAR O PEDIDO
         * ========================================================
         */

            $order = Order::find($orderId);

            if (!$order) {

                Log::warning(
                    'Pedido não encontrado para pagamento.',
                    [
                        'payment_id' => $payment->id,
                        'order_id' => $orderId,
                    ]
                );

                return response()->json([
                    'status' => 'received',
                ], 200);
            }

            /*
         * ========================================================
         * 7. IDEMPOTÊNCIA
         * ========================================================
         *
         * Se o Mercado Pago enviar a mesma notificação novamente,
         * não processamos o pedido outra vez.
         */

            if ($order->status === 'pago') {

                Log::info(
                    'Pedido já estava pago. Webhook ignorado.',
                    [
                        'order_id' => $order->id,
                        'payment_id' => $payment->id,
                    ]
                );

                return response()->json([
                    'status' => 'received',
                ], 200);
            }

            /*
         * ========================================================
         * 8. CONFERIR O VALOR
         * ========================================================
         */

            $paymentAmount =
                (float) $payment->transaction_amount;

            $orderAmount =
                (float) $order->total_amount;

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

                return response()->json([
                    'status' => 'received',
                ], 200);
            }

            /*
         * ========================================================
         * 9. MARCAR O PEDIDO COMO PAGO
         * ========================================================
         */

            $order->update([
                'status' => 'pago',
                'mercado_pago_payment_id' => (string) $payment->id,
            ]);

            Log::info(
                'Pedido marcado como pago pelo webhook.',
                [
                    'order_id' => $order->id,
                    'payment_id' => $payment->id,
                    'amount' => $paymentAmount,
                ]
            );

            /*
         * ========================================================
         * 10. RESPONDER AO MERCADO PAGO
         * ========================================================
         */

            return response()->json([
                'status' => 'received',
            ], 200);
        } catch (\Throwable $e) {

            Log::error(
                'Erro ao processar webhook do Mercado Pago.',
                [
                    'payment_id' => $paymentId,
                    'error' => $e->getMessage(),
                ]
            );

            return response()->json([
                'status' => 'error',
            ], 500);
        }
    }
}
