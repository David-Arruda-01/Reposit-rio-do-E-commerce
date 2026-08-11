<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    public function index()
    {
        $cartItems = CartItem::with(['product.seller'])
            ->where('user_id', Auth::id())
            ->get();

        // Calcula total apenas para produtos (serviços entram com valor de referência)
        $total = $cartItems->sum(function ($item) {
            $price = $item->product->has_active_coupon 
                ? $item->product->final_price 
                : $item->product->price;
                
            return $price * $item->quantity;
        });

        return view('cart.index', compact('cartItems', 'total'));
    }

    public function store(Product $product)
    {
        $cartItem = CartItem::firstOrNew([
            'user_id' => Auth::id(),
            'product_id' => $product->id,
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