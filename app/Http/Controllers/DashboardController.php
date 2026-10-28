<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\DashboardBanner;
use App\Services\DashboardService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Exibe a vitrine de produtos e serviços.
     */
    public function index(
        Request $request,
        DashboardService $dashboardService
    ) {
        $filters = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ]);
        $products = $dashboardService
            ->paginateProductsAndServices($request);
        $banners = DashboardBanner::query()
            ->with('category')
            ->where('is_active', true)
            ->get()
            ->keyBy('position');

        return view('dashboard', [
            'products' => $products,
            'banners' => $banners,
            'selectedCategory' => isset($filters['category_id'])
                ? Category::query()->findOrFail($filters['category_id'])
                : null,
        ]);
    }
}
