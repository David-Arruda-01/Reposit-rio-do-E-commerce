<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function process(Request $request)
    {
        $request->validate([
            'payment_method' => 'required|in:pix,credit_card,debit_card',
        ]);

        $cartItems = CartItem::with(['product', 'itemable'])
            ->where('user_id', Auth::id())
            ->get();

        if ($cartItems->isEmpty()) {
            return redirect()->back()->with('error', 'Seu carrinho está vazio.');
        }

        $total = $cartItems->sum(function ($item) {
            $realItem = $item->itemable ?? $item->product;
            if (!$realItem) {
                return 0;
            }
            return ($realItem->has_active_coupon ? $realItem->final_price : $realItem->price) * $item->quantity;
        });

        $orderId = null;

        // Usamos Transaction para garantir integridade dos dados
        DB::transaction(function () use ($request, $cartItems, $total, &$orderId) {

            $status = 'nao_pago';

            // 1. Cria o pedido
            $order = Order::create([
                'user_id'        => Auth::id(),
                'total_amount'   => round($total, 2),
                'payment_method' => $request->payment_method,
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

                if ($realItem instanceof Product) {
                    $realItem = Product::whereKey($realItem->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($realItem->stock < $item->quantity) {
                        throw ValidationException::withMessages([
                            'stock' => "Estoque insuficiente para o produto {$realItem->name}.",
                        ]);
                    }

                    $realItem->decrement('stock', $item->quantity);
                }

                $unitPrice = $realItem->has_active_coupon
                    ? $realItem->final_price
                    : $realItem->price;

                $sellerUserId = $realItem->seller->user_id ??
                    $realItem->user_id ?? Auth::id();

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

            // 3. Limpa o carrinho do usuário
            CartItem::where('user_id', Auth::id())->delete();
        });

        // Redireciona para o checkout do Mercado Pago
        return redirect()->route('mercadopago.checkout', $orderId)->with('success', 'Pedido criado! Redirecionando para pagamento...');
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
