<?php
namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index()
    {
        // Busca os pedidos efetuados pelo usuário logado com itens e vendedores
        $orders = Order::with(['items.product', 'items.itemable', 'items.seller'])
            ->where('user_id', auth()->id())
            ->latest()
            ->paginate(10);

        return view('orders.index', compact('orders'));
    }
}