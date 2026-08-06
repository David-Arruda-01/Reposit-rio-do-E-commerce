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

    // Exibir formulário de edição com os dados do produto/serviço
    public function edit(Product $product)
    {
        abort_if($product->user_id !== Auth::id(), 403);

        return view('seller.edit', compact('product'));
    }

    // Atualizar produto/serviço
    public function update(Request $request, Product $product)
    {
        abort_if($product->user_id !== Auth::id(), 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'type' => 'required|in:product,service',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'is_featured' => 'nullable|boolean',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        $validated['is_featured'] = $request->has('is_featured');

        $product->update($validated);

        return redirect()->route('seller.index')->with('success', 'Produto/Serviço atualizado com sucesso!');
    }

    // Excluir produto/serviço
    public function destroy(Product $product)
    {
        abort_if($product->user_id !== Auth::id(), 403);

        $product->delete();

        return redirect()->route('seller.index')->with('success', 'Produto/Serviço excluído com sucesso!');
    }
}
