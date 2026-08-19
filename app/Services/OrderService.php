<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class OrderService
{
    /*
    |--------------------------------------------------------------------------
    | Lista os pedidos do usuário autenticado
    |--------------------------------------------------------------------------
    */

    public function getUserOrders(): LengthAwarePaginator
    {
        $perPage = config('Order.per_page', 10);

        return Order::with([
                'items.product',
                'items.itemable',
                'items.seller',
            ])
            ->where('user_id', Auth::id())
            ->latest()
            ->paginate(
                $perPage,
                ['*'],
                'orders_page'
            );
    }
}