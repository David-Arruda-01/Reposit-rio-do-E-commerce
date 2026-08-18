<?php

namespace App\Http\Controllers;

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
        $products = $dashboardService
            ->paginateProductsAndServices($request);

        return view('dashboard', compact('products'));
    }
}
