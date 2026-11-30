<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Seller;
use App\Models\Service;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class SellerService extends Model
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
        $perPage = config('seller.products_per_page', 24);

        return Product::where('seller_id', $seller->getAttribute('id'))
            ->withExists([
                'featuredPayments as has_active_feature' => fn($query) => $query
                    ->where('status', 'paid')
                    ->where('starts_at', '<=', now())
                    ->where('expires_at', '>', now()),
            ])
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
        $perPage = config('seller.services_per_page', 24);

        return Service::where('seller_id', $seller->getAttribute('id'))
            ->withExists([
                'featuredPayments as has_active_feature' => fn($query) => $query
                    ->where('status', 'paid')
                    ->where('starts_at', '<=', now())
                    ->where('expires_at', '>', now()),
            ])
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
    ): Product|Service {

        if ($request->hasFile('images')) {
            $maxImages = config('seller.validation.images_max', 10);
            $newImages = collect($request->file('images'))
                ->take($maxImages)
                ->map(fn($image) => $image->store('products', 'public'))
                ->values()
                ->all();
            $validated['images'] = $newImages;
            $validated['image'] = $validated['images'][0];
        }

        $validated['user_id'] = Auth::id();
        $validated['seller_id'] = $seller->getAttribute('id');
        $validated['is_featured'] = false;
        $validated['status_coupon'] =
            $request->has('has_coupon') ? 'Y' : 'N';

        $type = $validated['type'];

        unset($validated['type']);

        if ($type === 'service') {
            unset($validated['stock'], $validated['peso'], $validated['width'], $validated['height'], $validated['length']);
            return Service::create($validated);
        }

        return Product::create($validated);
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

        $existingImages = $this->retainedImages($product, $request);

        if ($request->hasFile('images')) {
            $maxImages = config('seller.validation.images_max', 10);
            $newImages = collect($request->file('images'))
                ->take(max(0, $maxImages - count($existingImages)))
                ->map(fn($image) => $image->store('products', 'public'))
                ->values()
                ->all();
            $validated['images'] = array_values(array_merge($existingImages, $newImages));
            $validated['image'] = $validated['images'][0];
        } else {
            $validated['images'] = $existingImages;
            $validated['image'] = $existingImages[0] ?? null;
        }

        $validated['is_featured'] = false;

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

        $existingImages = $this->retainedImages($service, $request);

        if ($request->hasFile('images')) {
            $maxImages = config('seller.validation.images_max', 10);
            $newImages = collect($request->file('images'))
                ->take(max(0, $maxImages - count($existingImages)))
                ->map(fn($image) => $image->store('products', 'public'))
                ->values()
                ->all();
            $validated['images'] = array_values(array_merge($existingImages, $newImages));
            $validated['image'] = $validated['images'][0];
        } else {
            $validated['images'] = $existingImages;
            $validated['image'] = $existingImages[0] ?? null;
        }

        $validated['is_featured'] = false;

        $validated['status_coupon'] =
            $request->has('has_coupon') ? 'Y' : 'N';

        $service->update($validated);
    }

    private function retainedImages(Product|Service $announcement, Request $request): array
    {
        $storedImages = $announcement->images ?: ($announcement->image ? [$announcement->image] : []);
        $retainedImages = $request->boolean('existing_images_submitted')
            ? array_values(array_intersect($storedImages, $request->input('existing_images', [])))
            : $storedImages;

        foreach (array_diff($storedImages, $retainedImages) as $image) {
            Storage::disk('public')->delete($image);
        }

        return $retainedImages;
    }


    /*
    |--------------------------------------------------------------------------
    | Verifica se o produto pertence ao vendedor autenticado
    |--------------------------------------------------------------------------
    */

    public function authorizeProduct(Product $product, Seller $seller): void
    {
        abort_if(
            $product->seller_id !== $seller->getAttribute('id'),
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
            $seller->getAttribute('id') !== $seller->getAttribute('id'),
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
