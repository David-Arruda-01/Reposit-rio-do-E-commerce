<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Seller;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardDetailsVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_only_product_fields_are_not_sent_to_regular_users(): void
    {
        $owner = User::factory()->create();
        $product = $this->createProduct($owner);
        $viewer = User::factory()->create();

        $fields = $this->dashboardFieldsFor($viewer);

        $this->assertArrayNotHasKey('ID', $fields);
        $this->assertArrayNotHasKey('Usuário responsável', $fields);
        $this->assertArrayNotHasKey('Status', $fields);
        $this->assertArrayHasKey('Nome', $fields);
    }

    public function test_admin_can_see_admin_only_product_fields(): void
    {
        $owner = User::factory()->create();
        $product = $this->createProduct($owner);
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $fields = $this->dashboardFieldsFor($admin);

        $this->assertSame((int) $product->getKey(), (int) $fields['ID']);
        $this->assertSame((int) $owner->getKey(), (int) $fields['Usuário responsável']);
        $this->assertSame('ativo', $fields['Status']);
    }

    public function test_admin_modal_reads_service_status_from_the_service_record(): void
    {
        $owner = User::factory()->create();
        $service = $this->createService($owner, 'ativo');
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $fields = $this->dashboardFieldsFor($admin);

        $this->assertSame($service->fresh()->status, $fields['Status']);
    }

    public function test_inactive_service_is_not_shown_on_the_dashboard(): void
    {
        $owner = User::factory()->create();
        $this->createService($owner, 'inativo');
        $viewer = User::factory()->create();

        $this->actingAs($viewer)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Serviço de teste');
    }

    private function dashboardFieldsFor(User $viewer): array
    {
        $response = $this->actingAs($viewer)->get(route('dashboard'));
        $response->assertOk();

        $matches = [];
        $this->assertSame(1, preg_match('/data-details="([^"]+)"/', $response->getContent(), $matches));

        $decoded = base64_decode($matches[1], true);
        $this->assertNotFalse($decoded);

        $details = json_decode($decoded, true);
        $this->assertIsArray($details);

        return $details['fields'];
    }

    private function createProduct(User $owner): Product
    {
        $seller = Seller::firstOrCreate(['user_id' => $owner->id], ['name' => $owner->name]);
        $category = Category::firstOrCreate(['nome' => 'Category ' . $owner->id], ['type' => 'product']);

        return Product::create([
            'user_id' => $owner->id,
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'stock' => 3,
            'name' => 'Visibilidade teste',
            'description' => 'Produto de teste',
            'price' => 25,
            'status' => 'ativo',
        ]);
    }

    private function createService(User $owner, string $status): Service
    {
        $seller = Seller::firstOrCreate(['user_id' => $owner->id], ['name' => $owner->name]);
        $category = Category::firstOrCreate(['nome' => 'Service category ' . $owner->id], ['type' => 'service']);

        return Service::create([
            'user_id' => $owner->id,
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name' => 'Serviço de teste',
            'description' => 'Serviço para teste',
            'price' => 25,
            'duration' => 60,
            'localAtendimento' => 'online',
            'status' => $status,
        ]);
    }
}
