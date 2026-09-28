<?php

namespace App\Http\Controllers;

use App\Services\OrderService;

class OrderController extends Controller
{
    protected OrderService $orderService;

    /*
    |--------------------------------------------------------------------------
    | Construtor
    |--------------------------------------------------------------------------
    */

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }


    /*
    |--------------------------------------------------------------------------
    | Lista os pedidos do usuário
    |--------------------------------------------------------------------------
    */

    public function index()
    {
        $orders = $this->orderService->getUserOrders();

        foreach ($orders as $order) {
            $order->setAttribute('payment_is_paid', $order->status === 'pago');
            $order->setAttribute('payment_is_unpaid', $order->status === 'nao_pago');
        }

        return view(
            'orders.index',
            compact('orders')
        );
    }
}
