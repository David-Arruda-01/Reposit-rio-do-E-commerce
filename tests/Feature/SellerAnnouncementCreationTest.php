<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SellerAnnouncementCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_creation_form_explains_local_feature_simulation(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('seller.create'))
            ->assertOk()
            ->assertSee('feature_after_create')
            ->assertSee('não há cobrança real');
    }

    public function test_seller_can_continue_to_feature_options_after_creating_an_announcement(): void
    {
        Storage::fake('public');
        $seller = User::factory()->create();

        $response = $this->actingAs($seller)->post(route('seller.store'), [
            'name' => 'Produto em destaque',
            'type' => 'product',
            'price' => 25,
            'category_name' => 'Acessórios',
            'stock' => 3,
            'images' => [UploadedFile::fake()->image('produto.jpg')],
            'description' => 'Descrição do produto',
            'feature_after_create' => '1',
        ]);

        $product = Product::query()->where('name', 'Produto em destaque')->firstOrFail();

        $response->assertRedirect(route('seller.featured.create', [
            'type' => 'product',
            'announcement' => (int) $product->getKey(),
        ]));
        $this->assertDatabaseHas('products', [
            'id' => (int) $product->getKey(),
            'seller_id' => (int) $product->getAttribute('seller_id'),
        ]);
    }

    public function test_seller_can_continue_to_feature_options_after_creating_a_service(): void
    {
        Storage::fake('public');
        $seller = User::factory()->create();

        $response = $this->actingAs($seller)->post(route('seller.store'), [
            'name' => 'Serviço em destaque',
            'type' => 'service',
            'price' => 25,
            'category_name' => 'Manutenção',
            'duration' => 60,
            'localAtendimento' => 'online',
            'images' => [UploadedFile::fake()->image('servico.jpg')],
            'description' => 'Descrição do serviço',
            'feature_after_create' => '1',
        ]);

        $service = Service::query()->where('name', 'Serviço em destaque')->firstOrFail();

        $response->assertRedirect(route('seller.featured.create', [
            'type' => 'service',
            'announcement' => (int) $service->getKey(),
        ]));
        $this->assertDatabaseHas('services', [
            'id' => (int) $service->getKey(),
            'seller_id' => (int) $service->getAttribute('seller_id'),
        ]);
    }
}
