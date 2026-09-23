<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Service;
use App\Models\Seller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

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

        $itemsBySeller = $cartItems->groupBy(function ($item) {
            $realItem = $item->itemable ?? $item->product;

            if (!$realItem) {
                return null;
            }

            return $realItem->seller_id
                ?: Seller::where('user_id', $realItem->user_id)->value('id');
        });

        $sellerIds = $itemsBySeller->keys()->filter()->values();
        $sellers = Seller::whereIn('id', $sellerIds)->get()->keyBy('id');
        $missingSeller = $itemsBySeller->keys()->first(function ($sellerId) use ($sellers) {
            return !$sellerId || !$sellers->has($sellerId);
        });

        if ($missingSeller) {
            return redirect()->back()->with('error', 'Um dos itens do carrinho não possui um vendedor válido.');
        }

        $disconnectedSeller = $sellers->first(fn(Seller $seller) => ! $seller->mercado_pago_access_token);

        if ($disconnectedSeller) {
            return redirect()->back()->with(
                'error',
                "O vendedor {$disconnectedSeller->name} ainda não conectou o Mercado Pago."
            );
        }

        $orderIds = [];
        $checkoutGroup = (string) Str::uuid();

        // Usamos Transaction para garantir integridade dos dados
        DB::transaction(function () use ($request, $itemsBySeller, $checkoutGroup, &$orderIds) {
            foreach ($itemsBySeller as $sellerId => $sellerItems) {
                $total = $sellerItems->sum(function ($item) {
                    $realItem = $item->itemable ?? $item->product;
                    if (!$realItem) {
                        return 0;
                    }
                    return ($realItem->has_active_coupon ? $realItem->final_price : $realItem->price) * $item->quantity;
                });

                $order = Order::create([
                    'user_id'        => Auth::id(),
                    'seller_id'      => $sellerId,
                    'checkout_group' => $checkoutGroup,
                    'total_amount'   => round($total, 2),
                    'payment_method' => $request->payment_method,
                    'status'         => 'nao_pago',
                ]);

                $orderIds[] = $order->id;

                foreach ($sellerItems as $item) {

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
            }

            // 3. Limpa o carrinho do usuário
            CartItem::where('user_id', Auth::id())->delete();
        });

        // Redireciona para o checkout do Mercado Pago
        return redirect()->route('mercadopago.checkout', $orderIds[0])->with(
            'success',
            count($orderIds) > 1
                ? 'Pedidos criados! Vamos iniciar o pagamento do primeiro vendedor.'
                : 'Pedido criado! Redirecionando para pagamento...'
        );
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
