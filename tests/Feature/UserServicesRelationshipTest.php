<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserServicesRelationshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_services_relationship_uses_user_id(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $category = Category::create(['nome' => 'Serviços']);
        $service = Service::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'name' => 'Serviço do usuário',
            'price' => 50,
        ]);
        Service::create([
            'user_id' => $otherUser->id,
            'category_id' => $category->id,
            'name' => 'Serviço de outro usuário',
            'price' => 75,
        ]);

        $this->assertSame([$service->id], $user->services()->pluck('id')->all());
    }
}
