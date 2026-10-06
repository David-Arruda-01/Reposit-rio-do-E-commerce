<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * Retorna produtos e serviços paginados para a vitrine.
     */
    public function paginateProductsAndServices(
        Request $request
    ): LengthAwarePaginator {

        /*
        |--------------------------------------------------------------------------
        | Quantidade de itens por página
        |--------------------------------------------------------------------------
        */

        $perPage = config('dashboard.per_page', 12);

        $search = trim((string) $request->input('search', ''));


        /*
        |--------------------------------------------------------------------------
        | Consulta de Produtos
        |--------------------------------------------------------------------------
        */

        $productsQuery = DB::table('products')
            ->join(
                'sellers',
                'products.seller_id',
                '=',
                'sellers.id'
            )
            ->where('products.stock', '>', 0)
            ->select([
                'products.id',
                'products.user_id',
                'products.seller_id',
                'products.name',
                'products.description',
                'products.price',
                'products.image',
                'products.images',
                'products.is_featured',
                'products.cupom_description',
                'products.value_discount',
                'products.status_coupon',
                'products.created_at',
                'products.updated_at',

                DB::raw("'product' as item_type"),
            ]);

        if ($search !== '') {
            $productsQuery->where(function ($query) use ($search) {
                $query->where('products.name', 'like', "%{$search}%")
                    ->orWhere('products.description', 'like', "%{$search}%")
                    ->orWhere('sellers.name', 'like', "%{$search}%");
            });
        }


        /*
        |--------------------------------------------------------------------------
        | Consulta de Serviços
        |--------------------------------------------------------------------------
        */

        $servicesQuery = DB::table('services')
            ->join(
                'sellers',
                'services.seller_id',
                '=',
                'sellers.id'
            )
            ->select([
                'services.id',
                'services.user_id',
                'services.seller_id',
                'services.name',
                'services.description',
                'services.price',
                'services.image',
                'services.images',
                'services.is_featured',
                'services.cupom_description',
                'services.value_discount',
                'services.status_coupon',
                'services.created_at',
                'services.updated_at',

                DB::raw("'service' as item_type"),
            ]);

        if ($search !== '') {
            $servicesQuery->where(function ($query) use ($search) {
                $query->where('services.name', 'like', "%{$search}%")
                    ->orWhere('services.description', 'like', "%{$search}%")
                    ->orWhere('sellers.name', 'like', "%{$search}%");
            });
        }


        /*
        |--------------------------------------------------------------------------
        | Junta Produtos + Serviços
        |--------------------------------------------------------------------------
        */

        $itemsQuery = $productsQuery->unionAll($servicesQuery);


        /*
        |--------------------------------------------------------------------------
        | Ordenação da Vitrine
        |--------------------------------------------------------------------------
        |
        | 1. Produtos/serviços em destaque primeiro
        | 2. Produtos/serviços com cupom ativo
        | 3. Mais recentes primeiro
        | 4. ID como critério final de desempate
        |
        */

        $itemsQuery = DB::query()
            ->fromSub($itemsQuery, 'items')
            ->select('items.*')

            ->orderByDesc('items.is_featured')

            ->orderByDesc(
                DB::raw(
                    "CASE
                        WHEN items.status_coupon = 'Y' THEN 1
                        ELSE 0
                    END"
                )
            )

            ->orderByDesc('items.created_at')

            ->orderByDesc('items.id');


        /*
        |--------------------------------------------------------------------------
        | Paginação feita diretamente pelo banco
        |--------------------------------------------------------------------------
        */

        $paginator = $itemsQuery->paginate(
            $perPage,
            ['*'],
            'page',
            $request->input('page', 1)
        )->appends($request->only('search'));


        /*
        |--------------------------------------------------------------------------
        | Identifica os IDs de produtos e serviços da página atual
        |--------------------------------------------------------------------------
        */

        $productIds = $paginator
            ->getCollection()
            ->where('item_type', 'product')
            ->pluck('id')
            ->values();

        $serviceIds = $paginator
            ->getCollection()
            ->where('item_type', 'service')
            ->pluck('id')
            ->values();


        /*
        |--------------------------------------------------------------------------
        | Carrega os Models reais dos Produtos
        |--------------------------------------------------------------------------
        */

        $products = Product::with('seller')
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');


        /*
        |--------------------------------------------------------------------------
        | Carrega os Models reais dos Serviços
        |--------------------------------------------------------------------------
        */

        $services = Service::with('seller')
            ->whereIn('id', $serviceIds)
            ->get()
            ->keyBy('id');


        /*
        |--------------------------------------------------------------------------
        | Reconstrói a coleção mantendo a ordem da consulta
        |--------------------------------------------------------------------------
        */

        $items = $paginator
            ->getCollection()
            ->map(function ($item) use ($products, $services) {

                if ($item->item_type === 'product') {
                    return $products->get($item->id);
                }

                return $services->get($item->id);
            })
            ->filter()
            ->values();


        /*
        |--------------------------------------------------------------------------
        | Substitui a coleção do paginator
        |--------------------------------------------------------------------------
        */

        $paginator->setCollection($items);


        return $paginator;
    }
}
