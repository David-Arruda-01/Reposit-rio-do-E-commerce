<?php

namespace App\Http\Controllers;

use App\Models\Product;

class DashboardController extends Controller
{
    public function index()
    {
        // Busca produtos/serviços selecionando os campos necessários
        // Ordena primeiro por Destaque (is_featured = true) e Cupons Ativos (status_coupon = 'Y')
        $products = Product::with('seller')
            ->orderBy('is_featured', 'desc')
            ->orderByRaw("CASE WHEN UPPER(status_coupon) = 'Y' THEN 1 ELSE 0 END DESC")
            ->latest()
            ->paginate(12);

        return view('dashboard', compact('products'));
    }
}
