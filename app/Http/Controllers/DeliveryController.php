<?php

namespace App\Http\Controllers;

use App\Models\OrderItem;
use App\Services\DeliveryService;
use Illuminate\Http\Request;

class DeliveryController extends Controller
{
    protected DeliveryService $deliveryService;


    /*
    |--------------------------------------------------------------------------
    | Construtor
    |--------------------------------------------------------------------------
    */

    public function __construct(DeliveryService $deliveryService)
    {
        $this->deliveryService = $deliveryService;
    }


    /*
    |--------------------------------------------------------------------------
    | Lista as vendas/entregas
    |--------------------------------------------------------------------------
    */

    public function index()
    {
        $deliveries = $this->deliveryService
            ->getSellerDeliveries();

        foreach ($deliveries as $delivery) {
            $paymentStatus = $delivery->order?->status;
            $delivery->setAttribute('payment_is_paid', $paymentStatus === 'pago');
            $delivery->setAttribute('payment_is_unpaid', $paymentStatus === 'nao_pago');
        }

        return view(
            'deliveries.index',
            compact('deliveries')
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Atualiza o status da entrega
    |--------------------------------------------------------------------------
    */

    public function updateStatus(
        Request $request,
        OrderItem $orderItem
    ) {

        /*
        |--------------------------------------------------------------------------
        | Segurança
        |--------------------------------------------------------------------------
        */

        $this->deliveryService
            ->authorizeDelivery($orderItem);


        /*
        |--------------------------------------------------------------------------
        | Validação
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([

            'status_delivery' => [
                'sometimes',
                'required_without:status',
                'nullable',
                'in:processing,shipped,delivered,cancelled',
            ],

            'status' => [
                'sometimes',
                'required_without:status_delivery',
                'nullable',
                'in:processing,shipped,delivered,cancelled',
            ],

            'estimated_delivery_at' =>
                'nullable|date',

        ]);


        /*
        |--------------------------------------------------------------------------
        | Atualização
        |--------------------------------------------------------------------------
        */

        $this->deliveryService->updateStatus(
            $orderItem,
            $validated,
            $request
        );


        return back()->with(
            'success',
            'Status da entrega atualizado com sucesso!'
        );
    }
}
