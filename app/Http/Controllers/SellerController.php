<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SellerController extends Controller
{
    // Tela inicial do Vendedor (Lista seus próprios itens)
    public function index()
    {
        $myProducts = Product::where('user_id', Auth::id())
            ->latest()
            ->get();

        return view('seller.index', compact('myProducts'));
    }

    // Formulário de Cadastro de Produto/Serviço
    public function create()
    {
        return view('seller.create');
    }

    // Salvar novo anúncio no banco
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'type' => 'required|in:product,service',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'is_featured' => 'nullable|boolean',
        ]);

        // Upload da imagem (se enviada)
        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        $validated['user_id'] = Auth::id();
        $validated['is_featured'] = $request->has('is_featured');

        Product::create($validated);

        return redirect()->route('seller.index')->with('success', 'Produto/Serviço cadastrado com sucesso!');
    }
}