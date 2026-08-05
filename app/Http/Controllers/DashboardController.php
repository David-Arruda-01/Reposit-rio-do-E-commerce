<?php

namespace App\Http\Controllers;

use App\Models\Product;

class DashboardController extends Controller
{
    public function index()
    {
        // Busca TODOS os produtos/serviços, ordenando os destacados primeiro
        $products = Product::with('seller')
            ->orderBy('is_featured', 'desc')
            ->latest()
            ->paginate(12);

        return view('dashboard', compact('products'));
    }
}