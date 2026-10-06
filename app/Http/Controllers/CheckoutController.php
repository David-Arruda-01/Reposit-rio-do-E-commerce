<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Service;
use App\Services\MarketplaceCommissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class CheckoutController extends Controller
{
    public function process(Request $request, MarketplaceCommissionService $commission)
    {
        abort_unless(app()->environment(['local', 'testing']), 404);

        try {
            $validated = $request->validate([
                'payment_method' => 'required|in:pix,credit_card,debit_card',
                'seller_id' => 'required|integer|min:1',
            ]);
        } catch (ValidationException $exception) {
            Log::warning('Validação do checkout falhou', [
                'user_id' => Auth::id(),
                'validation_fields' => array_keys($exception->errors()),
            ]);

            throw $exception;
        }

        $userId = Auth::id();
        $paymentMethod = $validated['payment_method'];
        $sellerUserId = (int) $validated['seller_id'];

        Log::info('Checkout iniciado', [
            'user_id' => $userId,
            'seller_id' => $sellerUserId,
            'payment_method' => $paymentMethod,
        ]);

        $cartItems = CartItem::with(['product.seller', 'itemable.seller'])
            ->where('user_id', $userId)
            ->get()
            ->filter(function ($item) use ($sellerUserId, $userId) {
                $realItem = $item->itemable ?? $item->product;

                if (!$realItem) {
                    return false;
                }

                $itemSellerUserId = $realItem->seller->user_id
                    ?? $realItem->user_id
                    ?? $userId;

                return (int) $itemSellerUserId === $sellerUserId;
            })
            ->values();

        if ($cartItems->isEmpty()) {
            Log::warning('Checkout interrompido: nenhum item do vendedor no carrinho', [
                'user_id' => $userId,
                'seller_id' => $sellerUserId,
            ]);

            return redirect()->back()->with('error', 'Não há itens desse vendedor no seu carrinho.');
        }

        $total = $cartItems->sum(function ($item) {
            $realItem = $item->itemable ?? $item->product;
            if (!$realItem) {
                return 0;
            }
            return ($realItem->has_active_coupon ? $realItem->final_price : $realItem->price) * $item->quantity;
        });

        $orderId = null;

        try {
            // Usamos Transaction para garantir integridade dos dados
            DB::transaction(function () use ($cartItems, $total, $paymentMethod, $userId, $commission, &$orderId) {

                $status = 'nao_pago';

                // 1. Cria o pedido
                $order = Order::create([
                    'user_id'        => $userId,
                    'total_amount'   => round($total, 2),
                    'payment_method' => $paymentMethod,
                    'status'         => $status,
                ]);

                $orderId = $order->id;

                // 2. Registra os itens com o seller_id do vendedor
                foreach ($cartItems as $item) {

                    // Busca o item real (pode ser produto legado ou novo formato com itemable)
                    $realItem = $item->itemable ?? $item->product;

                    if (!$realItem) {
                        continue;
                    }

                    // O estoque é validado e baixado somente quando o pagamento é confirmado.

                    $unitPrice = $realItem->has_active_coupon
                        ? $realItem->final_price
                        : $realItem->price;

                    $sellerUserId = $realItem->seller->user_id ??
                        $realItem->user_id ?? $userId;

                    OrderItem::query()->create([
                        'order_id'        => $order->id,
                        'product_id'      => $realItem instanceof Service ? null : $realItem->id,
                        'service_id'      => $realItem instanceof Service ? $realItem->id : null,
                        'seller_id'       => $sellerUserId,
                        'quantity'        => $item->quantity,
                        'unit_price'      => $unitPrice,
                        'status_delivery' => 'processing',
                        'itemable_type' => $realItem instanceof Service ? 'Service' : 'Product',
                        'itemable_id'     => $realItem->id,
                    ]);
                }

                $commission->calculateAndPersist($order);

                // 3. Remove apenas os itens incluídos neste pedido
                CartItem::where('user_id', $userId)
                    ->whereIn('id', $cartItems->pluck('id'))
                    ->delete();
            });
        } catch (Throwable $exception) {
            Log::error('Falha ao criar pedido no checkout', [
                'user_id' => $userId,
                'seller_id' => $sellerUserId,
                'payment_method' => $paymentMethod,
                'cart_item_count' => $cartItems->count(),
                'exception' => $exception::class,
                'message' => substr($exception->getMessage(), 0, 500),
                'file' => basename($exception->getFile()),
                'line' => $exception->getLine(),
            ]);

            throw $exception;
        }

        Log::info('Pedido criado no checkout', [
            'order_id' => $orderId,
            'user_id' => $userId,
            'seller_id' => $sellerUserId,
            'payment_method' => $paymentMethod,
            'cart_item_count' => $cartItems->count(),
        ]);

        return redirect()->to(route('payment.checkout', $orderId, false))
            ->with('success', 'Pedido criado. Escolha como deseja continuar com o pagamento.');
    }

    public function updateStatus(Request $request, OrderItem $orderItem)
    {
        if ($orderItem->seller_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'status_delivery' => ['sometimes', 'required_without:status', 'nullable', 'in:processing,shipped,delivered,cancelled'],
            'status' => ['sometimes', 'required_without:status_delivery', 'nullable', 'in:processing,shipped,delivered,cancelled'],
            'estimated_delivery_at' => 'nullable|date',
        ]);

        $statusDelivery = $validated['status_delivery'] ?? $validated['status'] ?? $orderItem->status_delivery;

        if (
            ($statusDelivery === 'shipped' || $request->filled('estimated_delivery_at'))
            && !$orderItem->shipped_at
        ) {
            $orderItem->shipped_at = now();
        }

        $orderItem->status_delivery = $statusDelivery;

        if ($request->has('estimated_delivery_at')) {
            $orderItem->estimated_delivery_at = $validated['estimated_delivery_at'] ?? null;
        }

        $orderItem->save();

        return back()->with('success', 'Status da entrega atualizado com sucesso!');
    }
}
