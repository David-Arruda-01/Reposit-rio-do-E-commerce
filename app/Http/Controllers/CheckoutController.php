<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{
    public function process(Request $request)
    {
        $request->validate([
            'payment_method' => 'required|in:pix,credit_card,debit_card',
        ]);

        $cartItems = CartItem::with('product')
            ->where('user_id', Auth::id())
            ->get();

        if ($cartItems->isEmpty()) {
            return redirect()->back()->with('error', 'Seu carrinho está vazio.');
        }

        $total = $cartItems->sum(function ($item) {
            return ($item->product->has_active_coupon ? $item->product->final_price : $item->product->price) * $item->quantity;
        });

        // Usamos Transaction para garantir integridade dos dados
        DB::transaction(function () use ($request, $cartItems, $total) {
            
            // 1. Cria o pedido
            $order = Order::create([
                'user_id'        => Auth::id(),
                'total_amount'   => $total,
                'payment_method' => $request->payment_method,
                'status'         => 'pago',
            ]);

            // 2. Registra os itens com o seller_id do vendedor
            foreach ($cartItems as $item) {
                
                $unitPrice = $item->product->has_active_coupon 
                    ? $item->product->final_price 
                    : $item->product->price;

                OrderItem::create([
                    'order_id'        => $order->id,
                    'product_id'      => $item->product_id,
                    'seller_id'       => $item->product->user_id, // <-- Vincula o Vendedor (Ajuste para seller_id se for este o nome na table products)
                    'quantity'        => $item->quantity,
                    'unit_price'      => $unitPrice,
                    'status_delivery' => 'processing',          // Status inicial da entrega
                ]);
            }

            // 3. Limpa o carrinho do usuário
            CartItem::where('user_id', Auth::id())->delete();
        });

        // Redireciona direto para a página de Meus Pedidos
        return redirect()->route('orders.index')->with('success', 'Pagamento confirmado! Seu pedido foi concluído com sucesso.');
    }

    public function updateStatus(Request $request, OrderItem $orderItem)
{
    if ($orderItem->seller_id !== auth()->id()) {
        abort(403);
    }

    $validated = $request->validate([
        'status' => 'required|in:processing,shipped,delivered,cancelled',
        'estimated_delivery_at' => 'nullable|date',
    ]);

    if ($validated['status'] === 'shipped' && !$orderItem->shipped_at) {
        $orderItem->shipped_at = now();
    }

    // 🔧 CORREÇÃO AQUI: troque $orderItem->status por $orderItem->status_delivery
    $orderItem->status_delivery = $validated['status'];

    if (isset($validated['estimated_delivery_at'])) {
        $orderItem->estimated_delivery_at = $validated['estimated_delivery_at'];
    }

    $orderItem->save();

    return back()->with('success', 'Status da entrega atualizado com sucesso!');
}
}