<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Seller;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SellerController extends Controller
{
    public function index()
    {
        $seller = Seller::firstOrCreate(
            ['user_id' => Auth::id()],
            ['name' => Auth::user()->name]
        );

        $myProducts = Product::where('seller_id', $seller->id)->latest()->get();
        $myServices = Service::where('seller_id', $seller->id)->latest()->get();

        return view('seller.index', compact('myProducts', 'myServices'));
    }

    public function create()
    {
        return view('seller.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:product,service',
            'price' => 'required|numeric|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'description' => 'nullable|string',
            'cupom_description' => 'nullable|string|max:50',
            'value_discount' => 'nullable|numeric|min:0',
        ]);

        $seller = Seller::firstOrCreate(
            ['user_id' => Auth::id()],
            ['name' => Auth::user()->name]
        );

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        $validated['user_id'] = Auth::id();
        $validated['seller_id'] = $seller->id;
        $validated['is_featured'] = $request->has('is_featured');
        $validated['status_coupon'] = $request->has('has_coupon') ? 'Y' : 'N';

        if ($validated['type'] === 'service') {
            unset($validated['type']);
            Service::create($validated);
        } else {
            unset($validated['type']);
            Product::create($validated);
        }

        return redirect()->route('seller.index')->with('success', 'Anúncio cadastrado com sucesso!');
    }

    public function editProduct(Product $product)
    {
        abort_if($product->seller_id !== Seller::where('user_id', Auth::id())->value('id'), 403);

        return view('seller.edit', compact('product'));
    }

    public function updateProduct(Request $request, Product $product)
    {
        abort_if($product->seller_id !== Seller::where('user_id', Auth::id())->value('id'), 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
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

        return redirect()->route('seller.index')->with('success', 'Produto atualizado com sucesso!');
    }

    public function destroyProduct(Product $product)
    {
        abort_if($product->seller_id !== Seller::where('user_id', Auth::id())->value('id'), 403);

        $product->delete();

        return redirect()->route('seller.index')->with('success', 'Produto excluído com sucesso!');
    }

    public function editService(Service $service)
    {
        abort_if($service->seller_id !== Seller::where('user_id', Auth::id())->value('id'), 403);

        return view('seller.edit', ['product' => $service]);
    }

    public function updateService(Request $request, Service $service)
    {
        abort_if($service->seller_id !== Seller::where('user_id', Auth::id())->value('id'), 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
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

        $service->update($validated);

        return redirect()->route('seller.index')->with('success', 'Serviço atualizado com sucesso!');
    }

    public function destroyService(Service $service)
    {
        abort_if($service->seller_id !== Seller::where('user_id', Auth::id())->value('id'), 403);

        $service->delete();

        return redirect()->route('seller.index')->with('success', 'Serviço excluído com sucesso!');
    }
}
