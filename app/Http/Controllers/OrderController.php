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

        return view(
            'orders.index',
            compact('orders')
        );
    }
}