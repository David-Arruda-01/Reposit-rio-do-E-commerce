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
        // 1. Validação dos Dados
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:product,service',
            'price' => 'required|numeric|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'description' => 'nullable|string',
            'cupom_description' => 'nullable|string|max:50',
            'value_discount' => 'nullable|numeric|min:0',
        ]);

        // 2. Upload da imagem (se enviada)
        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        // 3. Atribuição das colunas adicionais
        $validated['user_id'] = Auth::id();
        $validated['is_featured'] = $request->has('is_featured');
        $validated['status_coupon'] = $request->has('has_coupon') ? 'Y' : 'N';

        // 4. Criação no banco
        Product::create($validated);

        return redirect()->route('seller.index')->with('success', 'Anúncio cadastrado com sucesso!');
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
            'cupom_description' => 'nullable|string|max:50',
            'value_discount' => 'nullable|numeric|min:0',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        $validated['is_featured'] = $request->has('is_featured');
        $validated['status_coupon'] = $request->has('has_coupon') ? 'Y' : 'N';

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
