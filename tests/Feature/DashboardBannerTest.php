<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\DashboardBanner;
use App\Models\Product;
use App\Models\Seller;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DashboardBannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_a_banner_and_users_can_filter_both_catalog_types_by_its_category(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $owner = User::factory()->create();
        $seller = Seller::create(['user_id' => $owner->id, 'name' => $owner->name]);
        $category = Category::create(['nome' => 'Categoria do banner', 'type' => 'product']);
        $otherCategory = Category::create(['nome' => 'Outra categoria', 'type' => 'service']);

        Product::create([
            'user_id' => $owner->id,
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'stock' => 3,
            'name' => 'Produto da categoria',
            'description' => 'Descrição do produto',
            'price' => 10,
            'status' => 'ativo',
        ]);
        Product::create([
            'user_id' => $owner->id,
            'seller_id' => $seller->id,
            'category_id' => $otherCategory->id,
            'stock' => 3,
            'name' => 'Produto de outra categoria',
            'description' => 'Descrição do produto',
            'price' => 10,
            'status' => 'ativo',
        ]);
        Service::create([
            'user_id' => $owner->id,
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name' => 'Serviço da categoria',
            'description' => 'Descrição do serviço',
            'price' => 20,
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.banners'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('admin.banners.save', 'left-top'), [
                'image' => UploadedFile::fake()->image('banner.jpg', 920, 690),
                'description' => 'Conheça esta categoria',
                'category_id' => $category->id,
                'is_active' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $banner = DashboardBanner::query()->where('position', 'left-top')->firstOrFail();
        $this->assertSame($category->id, $banner->category_id);
        Storage::disk('public')->assertExists($banner->image_path);

        $this->actingAs($admin)
            ->get(route('admin.banners'))
            ->assertOk()
            ->assertSee('Categoria do banner')
            ->assertSee('Conheça esta categoria');

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Banners à esquerda')
            ->assertSee('Banners à direita')
            ->assertSee('Conheça esta categoria')
            ->assertSee(route('dashboard', ['category_id' => $category->id]), false);

        $this->get(route('dashboard', ['category_id' => $category->id]))
            ->assertOk()
            ->assertSee('Produto da categoria')
            ->assertSee('Serviço da categoria')
            ->assertDontSee('Produto de outra categoria');
    }

    public function test_banner_slots_can_be_disabled_and_removed(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $category = Category::create(['nome' => 'Categoria para banner', 'type' => 'product']);

        $this->actingAs($admin)
            ->put(route('admin.banners.save', 'right-bottom'), [
                'image' => UploadedFile::fake()->image('banner.png', 920, 690),
                'description' => 'Banner desativado',
                'category_id' => $category->id,
                'is_active' => '0',
            ])
            ->assertRedirect();

        $banner = DashboardBanner::query()->where('position', 'right-bottom')->firstOrFail();
        $this->assertFalse($banner->is_active);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Banner desativado');

        $this->delete(route('admin.banners.destroy', 'right-bottom'))
            ->assertRedirect();

        $this->assertDatabaseMissing('dashboard_banners', ['position' => 'right-bottom']);
        Storage::disk('public')->assertMissing($banner->image_path);
    }
}
