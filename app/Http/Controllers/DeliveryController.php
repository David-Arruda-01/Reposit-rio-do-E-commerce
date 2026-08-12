<?php
namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\OrderItem;
use Illuminate\Http\Request;

class DeliveryController extends Controller
{
    public function index()
    {
        // Busca os itens de pedidos onde o usuário atual é o VENDEDOR
        $deliveries = OrderItem::with(['order.user', 'product'])
            ->where('seller_id', auth()->id())
            ->latest()
            ->paginate(10);

        return view('deliveries.index', compact('deliveries'));
    }

    public function updateStatus(Request $request, OrderItem $orderItem)
    {
        // Garante que apenas o vendedor do item possa atualizar
        if ($orderItem->seller_id !== auth()->id()) {
            abort(403);
        }

        $validated = $request->validate([
            'status_delivery' => 'required|in:processing,shipped,delivered,cancelled',
            'estimated_delivery_at' => 'nullable|date',
        ]);

        if ($validated['status_delivery'] === 'shipped' && !$orderItem->shipped_at) {
            $orderItem->shipped_at = Carbon::now();
        }

        $orderItem->status_delivery = $validated['status_delivery'];
        if (isset($validated['estimated_delivery_at'])) {
            $orderItem->estimated_delivery_at = $validated['estimated_delivery_at'];
        }
        $orderItem->save();

        return back()->with('success', 'Status da entrega atualizado com sucesso!');
    }
}