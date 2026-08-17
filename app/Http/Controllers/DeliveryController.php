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
        $deliveries = OrderItem::with(['order.user', 'product', 'itemable'])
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
            'status_delivery' => ['sometimes', 'required_without:status', 'nullable', 'in:processing,shipped,delivered,cancelled'],
            'status' => ['sometimes', 'required_without:status_delivery', 'nullable', 'in:processing,shipped,delivered,cancelled'],
            'estimated_delivery_at' => 'nullable|date',
        ]);

        $statusDelivery = $validated['status_delivery'] ?? $validated['status'] ?? $orderItem->status_delivery;

        if ($statusDelivery === 'shipped' && !$orderItem->shipped_at) {
            $orderItem->shipped_at = Carbon::now();
        }

        $orderItem->status_delivery = $statusDelivery;

        if ($request->has('estimated_delivery_at')) {
            $orderItem->estimated_delivery_at = $validated['estimated_delivery_at'] ?? null;
        }

        $orderItem->save();

        return back()->with('success', 'Status da entrega atualizado com sucesso!');
    }
}