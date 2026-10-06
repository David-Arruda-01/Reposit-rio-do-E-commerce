<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    public function index()
    {
        $cartItems = CartItem::with(['product.seller.user', 'itemable.seller.user'])
            ->where('user_id', Auth::id())
            ->get()
            ->filter(fn ($item) => $item->itemable ?? $item->product);

        $sellerGroups = $cartItems
            ->groupBy(function ($item) {
                $realItem = $item->itemable ?? $item->product;

                return $realItem->seller->user_id
                    ?? $realItem->user_id
                    ?? Auth::id();
            })
            ->map(function ($items, $sellerUserId) {
                $firstItem = $items->first()->itemable ?? $items->first()->product;
                $seller = $firstItem->seller;

                $total = $items->sum(function ($item) {
                    $realItem = $item->itemable ?? $item->product;
                    $price = $realItem->has_active_coupon
                        ? $realItem->final_price
                        : $realItem->price;

                    return $price * $item->quantity;
                });

                return [
                    'seller_id' => (int) $sellerUserId,
                    'seller_name' => $seller->name ?? $firstItem->user->name ?? 'Vendedor',
                    'items' => $items,
                    'total' => $total,
                ];
            })
            ->values();

        return view('cart.index', compact('sellerGroups'));
    }

    public function store(Request $request)
    {
        // Aceita tanto produto quanto serviço via request
        $type = $request->input('type', 'product'); // Tipo do item (product ou service)
        $itemId = $request->input('item_id');

        if (!$itemId) {
            return redirect()->back()->with('error', 'Item não encontrado.');
        }

        // Busca o item (produto ou serviço)
        if ($type === 'service') {
            $item = Service::find($itemId);
        } else {
            $item = Product::find($itemId);
        }

        if (!$item) {
            return redirect()->back()->with('error', 'Item não encontrado.');
        }

        // Para compatibilidade com itens legados (só product_id)
        $cartItem = CartItem::firstOrNew([
            'user_id' => Auth::id(),
            'product_id' => $type === 'product' ? $itemId : null,
            'itemable_type' => $type === 'service' ? Service::class : null,
            'itemable_id' => $type === 'service' ? $itemId : null,
        ]);

        $cartItem->quantity = $cartItem->exists ? $cartItem->quantity + 1 : 1;
        $cartItem->save();

        return redirect()->back()->with('success', 'Item adicionado ao carrinho!');
    }

    public function update(Request $request, CartItem $cartItem)
    {
        $request->validate(['quantity' => 'required|integer|min:1']);
        
        if ($cartItem->user_id === Auth::id()) {
            $cartItem->update(['quantity' => $request->quantity]);
        }

        return redirect()->back()->with('success', 'Quantidade atualizada!');
    }

    public function destroy(CartItem $cartItem)
    {
        if ($cartItem->user_id === Auth::id()) {
            $cartItem->delete();
        }

        return redirect()->back()->with('success', 'Item removido do carrinho!');
    }
}