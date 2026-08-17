<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Service;

class DashboardController extends Controller
{
    public function index()
    {
        $products = Product::with('seller')
            ->get()
            ->merge(Service::with('seller')->get())
            ->sortByDesc(function ($item) {
                return [$item->is_featured ? 1 : 0, $item->status_coupon === 'Y' ? 1 : 0, $item->created_at];
            })
            ->values();

        $products = new \Illuminate\Pagination\LengthAwarePaginator(
            $products->forPage(1, 12),
            $products->count(),
            12,
            1,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return view('dashboard', compact('products'));
    }
}
