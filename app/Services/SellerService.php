<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Seller;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class SellerService
{
    /*
    |--------------------------------------------------------------------------
    | Obtém ou cria o vendedor do usuário autenticado
    |--------------------------------------------------------------------------
    */

    public function getAuthenticatedSeller(): Seller
    {
        return Seller::firstOrCreate(
            ['user_id' => Auth::id()],
            ['name' => Auth::user()->name]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Lista os produtos do vendedor
    |--------------------------------------------------------------------------
    */

    public function getProducts(Seller $seller): LengthAwarePaginator
    {
        $perPage = config('Seller.products_per_page', 24);

        return Product::where('seller_id', $seller->id)
            ->latest()
            ->paginate(
                $perPage,
                ['*'],
                'products_page'
            )
            ->withQueryString();
    }


    /*
    |--------------------------------------------------------------------------
    | Lista os serviços do vendedor
    |--------------------------------------------------------------------------
    */

    public function getServices(Seller $seller): LengthAwarePaginator
    {
        $perPage = config('Seller.services_per_page', 24);

        return Service::where('seller_id', $seller->id)
            ->latest()
            ->paginate(
                $perPage,
                ['*'],
                'services_page'
            )
            ->withQueryString();
    }


    /*
    |--------------------------------------------------------------------------
    | Cria Produto ou Serviço
    |--------------------------------------------------------------------------
    */

    public function createAnnouncement(
        array $validated,
        Request $request,
        Seller $seller
    ): void {

        if ($request->hasFile('image')) {
            $validated['image'] = $request
                ->file('image')
                ->store('products', 'public');
        }

        $validated['user_id'] = Auth::id();
        $validated['seller_id'] = $seller->id;
        $validated['is_featured'] = $request->has('is_featured');
        $validated['status_coupon'] =
            $request->has('has_coupon') ? 'Y' : 'N';

        $type = $validated['type'];

        unset($validated['type']);

        if ($type === 'service') {
            unset($validated['stock'], $validated['peso'], $validated['width'], $validated['height'], $validated['length']);
            Service::create($validated);
        } else {
            Product::create($validated);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Atualiza Produto
    |--------------------------------------------------------------------------
    */

    public function updateProduct(
        Product $product,
        array $validated,
        Request $request
    ): void {

        if ($request->hasFile('image')) {
            $validated['image'] = $request
                ->file('image')
                ->store('products', 'public');
        }

        $validated['is_featured'] =
            $request->has('is_featured');

        $validated['status_coupon'] =
            $request->has('has_coupon') ? 'Y' : 'N';

        $product->update($validated);
    }


    /*
    |--------------------------------------------------------------------------
    | Atualiza Serviço
    |--------------------------------------------------------------------------
    */

    public function updateService(
        Service $service,
        array $validated,
        Request $request
    ): void {

        if ($request->hasFile('image')) {
            $validated['image'] = $request
                ->file('image')
                ->store('products', 'public');
        }

        $validated['is_featured'] =
            $request->has('is_featured');

        $validated['status_coupon'] =
            $request->has('has_coupon') ? 'Y' : 'N';

        $service->update($validated);
    }


    /*
    |--------------------------------------------------------------------------
    | Verifica se o produto pertence ao vendedor autenticado
    |--------------------------------------------------------------------------
    */

    public function authorizeProduct(Product $product, Seller $seller): void
    {
        abort_if(
            $product->seller_id !== $seller->id,
            403
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Verifica se o serviço pertence ao vendedor autenticado
    |--------------------------------------------------------------------------
    */

    public function authorizeService(Service $service, Seller $seller): void
    {
        abort_if(
            $service->seller_id !== $seller->id,
            403
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Exclui Produto
    |--------------------------------------------------------------------------
    */

    public function deleteProduct(Product $product): void
    {
        $product->delete();
    }


    /*
    |--------------------------------------------------------------------------
    | Exclui Serviço
    |--------------------------------------------------------------------------
    */

    public function deleteService(Service $service): void
    {
        $service->delete();
    }
}
