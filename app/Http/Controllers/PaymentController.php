<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\MercadoPagoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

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
            $order->user_id === auth()->id(),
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
}
