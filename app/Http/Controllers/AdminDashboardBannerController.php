<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\DashboardBanner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class AdminDashboardBannerController extends Controller
{
    public function index()
    {
        return view('admin.banners', [
            'banners' => DashboardBanner::query()->with('category')->get()->keyBy('position'),
            'categories' => Category::query()->orderBy('nome')->get(),
        ]);
    }

    public function save(Request $request, string $position)
    {
        abort_unless(array_key_exists($position, DashboardBanner::POSITIONS), 404);

        $banner = DashboardBanner::query()->where('position', $position)->first();
        $validated = $request->validate([
            'image' => [
                $banner ? 'nullable' : 'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'description' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'is_active' => ['required', 'boolean'],
        ]);

        $imagePath = $banner?->image_path;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('banners', 'public');
            if ($imagePath === false) {
                throw new RuntimeException('Não foi possível armazenar a imagem do banner.');
            }
        }

        $previousImagePath = $banner?->image_path;
        DashboardBanner::query()->updateOrCreate(
            ['position' => $position],
            [
                'category_id' => $validated['category_id'],
                'image_path' => $imagePath,
                'description' => $validated['description'],
                'is_active' => $validated['is_active'],
            ],
        );

        if ($previousImagePath && $imagePath !== $previousImagePath) {
            if (! Storage::disk('public')->delete($previousImagePath)) {
                throw new RuntimeException('O banner foi atualizado, mas não foi possível remover a imagem anterior.');
            }
        }

        return back()->with('status', 'Banner salvo com sucesso.');
    }

    public function destroy(string $position)
    {
        abort_unless(array_key_exists($position, DashboardBanner::POSITIONS), 404);

        $banner = DashboardBanner::query()->where('position', $position)->firstOrFail();
        $imagePath = $banner->image_path;
        $banner->delete();
        if (! Storage::disk('public')->delete($imagePath)) {
            throw new RuntimeException('O banner foi removido, mas não foi possível remover o arquivo de imagem.');
        }

        return back()->with('status', 'Banner removido.');
    }
}
