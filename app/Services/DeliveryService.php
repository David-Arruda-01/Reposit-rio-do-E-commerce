<?php

namespace App\Services;

use App\Models\OrderItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DeliveryService
{
    /*
    |--------------------------------------------------------------------------
    | Lista as vendas/entregas do vendedor autenticado
    |--------------------------------------------------------------------------
    */

    public function getSellerDeliveries(): LengthAwarePaginator
    {
        $perPage = config('delivery.per_page', 10);

        return OrderItem::with([
            'order:id,user_id,status,payment_reference,refund_status,refund_reference,refunded_at',
            'order.user',
            'product',
            'itemable',
        ])
            ->where('seller_id', Auth::id())
            ->latest()
            ->paginate(
                $perPage,
                ['*'],
                'deliveries_page'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | Verifica se o item pertence ao vendedor autenticado
    |--------------------------------------------------------------------------
    */

    public function authorizeDelivery(OrderItem $orderItem): void
    {
        if ($orderItem->seller_id !== Auth::id()) {
            abort(403);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Atualiza o status da entrega
    |--------------------------------------------------------------------------
    */

    public function updateStatus(
        OrderItem $orderItem,
        array $validated,
        Request $request
    ): void {
        DB::transaction(function () use ($orderItem, $validated, $request): void {
            $statusDelivery =
                $validated['status_delivery']
                ?? $validated['status']
                ?? $orderItem->status_delivery;

            $shippedAt = null;

            if ($statusDelivery === 'shipped' && !$orderItem->shipped_at) {
                $shippedAt = Carbon::now();
                $orderItem->shipped_at = $shippedAt;
            }

            $orderItem->status_delivery = $statusDelivery;

            if ($request->has('estimated_delivery_at')) {
                $orderItem->estimated_delivery_at =
                    $validated['estimated_delivery_at'] ?? null;
            }

            $orderItem->save();

            $order = $orderItem->order;
            if ($shippedAt) {
                $order->shipped_at = $shippedAt;
            }

            if ($request->has('estimated_delivery_at')) {
                $order->estimated_delivery_at =
                    $validated['estimated_delivery_at'] ?? null;
            }

            $order->save();
        });
    }
}
