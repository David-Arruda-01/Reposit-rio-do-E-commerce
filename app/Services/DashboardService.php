<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Service;
use Illuminate\Database\Eloquent\Model;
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
        $categoryId = $request->input('category_id');

        /*
        |--------------------------------------------------------------------------
        | Consulta de Produtos
        |--------------------------------------------------------------------------
        */

        $activeProductFeatures = DB::table('featured_announcement_payments')
            ->select('announcement_id')
            ->where('announcement_type', 'product')
            ->where('status', 'paid')
            ->where('starts_at', '<=', now())
            ->where('expires_at', '>', now())
            ->distinct();

        $productsQuery = DB::table('products')
            ->join(
                'sellers',
                'products.seller_id',
                '=',
                'sellers.id'
            )
            ->join('users as product_owner', 'product_owner.id', '=', 'products.user_id')
            ->whereNull('product_owner.suspended_at')
            ->where('products.status', 'ativo')
            ->where('products.stock', '>', 0)
            ->whereNull('products.admin_suspended_at')
            ->select([
                'products.id',
                'products.user_id',
                'products.seller_id',
                'products.name',
                'products.description',
                'products.price',
                'products.image',
                'products.images',
                DB::raw('CASE WHEN active_product_features.announcement_id IS NULL THEN 0 ELSE 1 END as is_featured'),
                'products.cupom_description',
                'products.value_discount',
                'products.status_coupon',
                'products.created_at',
                'products.updated_at',

                DB::raw("'product' as item_type"),
            ])
            ->leftJoinSub($activeProductFeatures, 'active_product_features', function ($join) {
                $join->on('active_product_features.announcement_id', '=', 'products.id');
            });

        if ($search !== '') {
            $productsQuery->where(function ($query) use ($search) {
                $query->where('products.name', 'like', "%{$search}%")
                    ->orWhere('products.description', 'like', "%{$search}%")
                    ->orWhere('sellers.name', 'like', "%{$search}%");
            });
        }
        if ($categoryId !== null) {
            $productsQuery->where('products.category_id', $categoryId);
        }

        /*
        |--------------------------------------------------------------------------
        | Consulta de Serviços
        |--------------------------------------------------------------------------
        */

        $activeServiceFeatures = DB::table('featured_announcement_payments')
            ->select('announcement_id')
            ->where('announcement_type', 'service')
            ->where('status', 'paid')
            ->where('starts_at', '<=', now())
            ->where('expires_at', '>', now())
            ->distinct();

        $servicesQuery = DB::table('services')
            ->join(
                'sellers',
                'services.seller_id',
                '=',
                'sellers.id'
            )
            ->join('users as service_owner', 'service_owner.id', '=', 'services.user_id')
            ->whereNull('service_owner.suspended_at')
            ->where('services.status', 'ativo')
            ->whereNull('services.admin_suspended_at')
            ->select([
                'services.id',
                'services.user_id',
                'services.seller_id',
                'services.name',
                'services.description',
                'services.price',
                'services.image',
                'services.images',
                DB::raw('CASE WHEN active_service_features.announcement_id IS NULL THEN 0 ELSE 1 END as is_featured'),
                'services.cupom_description',
                'services.value_discount',
                'services.status_coupon',
                'services.created_at',
                'services.updated_at',

                DB::raw("'service' as item_type"),
            ])
            ->leftJoinSub($activeServiceFeatures, 'active_service_features', function ($join) {
                $join->on('active_service_features.announcement_id', '=', 'services.id');
            });

        if ($search !== '') {
            $servicesQuery->where(function ($query) use ($search) {
                $query->where('services.name', 'like', "%{$search}%")
                    ->orWhere('services.description', 'like', "%{$search}%")
                    ->orWhere('sellers.name', 'like', "%{$search}%");
            });
        }
        if ($categoryId !== null) {
            $servicesQuery->where('services.category_id', $categoryId);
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
        )->appends($request->only('search', 'category_id'));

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
                    $announcement = $products->get($item->id);
                } else {
                    $announcement = $services->get($item->id);
                }

                if ($announcement instanceof Model) {
                    $announcement->setAttribute('is_featured', (bool) $item->is_featured);
                }

                return $announcement;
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
