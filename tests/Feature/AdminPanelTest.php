<?php

namespace Tests\Feature;

use App\Models\AdminActionLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\Seller;
use App\Models\Service;
use App\Models\User;
use App\Services\AdminLogReader;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_permission_is_only_granted_from_configured_email_seeder(): void
    {
        $this->post('/register', [
            'name' => 'Attempted Admin',
            'email' => 'public@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => 'on',
            'is_admin' => true,
        ])->assertRedirect(route('dashboard', absolute: false));

        $publicUser = User::query()->where('email', 'public@example.test')->firstOrFail();
        $this->assertFalse($publicUser->is_admin);

        $configuredAdmin = User::factory()->create(['email' => 'configured-admin@example.test']);
        config(['admin.emails' => ['configured-admin@example.test']]);
        $this->seed(AdminUserSeeder::class);

        $this->assertTrue($configuredAdmin->fresh()->is_admin);
    }

    public function test_only_admins_can_open_admin_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.users'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.logs'))->assertForbidden();

        $admin = $this->createAdmin();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.announcements'))->assertOk();
        $this->actingAs($admin)->get(route('admin.users'))->assertOk();
        $this->actingAs($admin)->get(route('admin.logs'))->assertOk();
    }

    public function test_admin_can_suspend_and_restore_an_announcement_with_audit_history(): void
    {
        $admin = $this->createAdmin();
        $owner = User::factory()->create();
        $product = $this->createProduct($owner);

        $this->actingAs($admin)
            ->post(route('admin.announcements.suspend', ['type' => 'product', 'announcement' => $product->id]), [
                'reason' => 'Conteúdo precisa de revisão.',
            ])
            ->assertRedirect();

        $product->refresh();
        $this->assertNotNull($product->admin_suspended_at);
        $this->assertSame($admin->id, $product->admin_suspended_by);
        $this->assertSame(1, AdminActionLog::query()->where('action', 'announcement.suspended')->count());

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Anúncio de teste');

        $this->actingAs($admin)
            ->post(route('admin.announcements.restore', ['type' => 'product', 'announcement' => $product->id]))
            ->assertRedirect();

        $this->assertNull($product->fresh()->admin_suspended_at);
        $this->assertSame(2, AdminActionLog::query()->where('subject_type', 'product')->count());
    }

    public function test_admin_announcement_status_filter_uses_service_status(): void
    {
        $admin = $this->createAdmin();
        $owner = User::factory()->create();
        $service = $this->createService($owner);
        $this->assertSame('ativo', $service->fresh()->status);
        $service->update(['status' => 'inativo']);

        $this->actingAs($admin)
            ->get(route('admin.announcements', ['type' => 'service', 'status' => 'inactive']))
            ->assertOk()
            ->assertSee('Serviço inativo')
            ->assertSee('Inativo');

        $this->actingAs($admin)
            ->get(route('admin.announcements', ['type' => 'service', 'status' => 'active']))
            ->assertOk()
            ->assertDontSee('Serviço inativo');
    }

    public function test_admin_can_suspend_a_user_and_the_next_request_ends_their_session(): void
    {
        $admin = $this->createAdmin();
        $user = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.suspend', $user), ['reason' => 'Atividade suspeita.'])
            ->assertRedirect();

        $this->assertNotNull($user->fresh()->suspended_at);
        $this->assertSame(1, AdminActionLog::query()->where('action', 'user.suspended')->count());

        $user->refresh();
        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('login'));

        $this->actingAs($admin)
            ->post(route('admin.users.restore', $user))
            ->assertRedirect();
        $this->assertNull($user->fresh()->suspended_at);
    }

    public function test_admin_cannot_suspend_another_admin_or_their_own_account(): void
    {
        $admin = $this->createAdmin();
        $otherAdmin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('admin.users.suspend', $admin), ['reason' => 'Self suspend'])
            ->assertForbidden();
        $this->actingAs($admin)
            ->post(route('admin.users.suspend', $otherAdmin), ['reason' => 'Admin suspend'])
            ->assertForbidden();
    }

    public function test_admin_log_reader_redacts_sensitive_values(): void
    {
        $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'admin-log-' . bin2hex(random_bytes(6));
        mkdir($directory);
        $path = $directory . DIRECTORY_SEPARATOR . 'laravel-test.log';
        file_put_contents(
            $path,
            '[2026-10-27 12:00:00] local.ERROR: Failure for private@example.test phone 11912345678 CPF 123.456.789-09 password=super-secret {"access_token":"secret-token"}' . PHP_EOL
        );

        try {
            $entries = (new AdminLogReader($directory))->paginate([
                'level' => 'ERROR',
                'from' => '2026-10-27',
                'to' => '2026-10-27',
            ]);
        } finally {
            @unlink($path);
            @rmdir($directory);
        }

        $this->assertCount(1, $entries);
        $message = $entries->items()[0]['message'];
        $this->assertStringNotContainsString('private@example.test', $message);
        $this->assertStringNotContainsString('11912345678', $message);
        $this->assertStringNotContainsString('123.456.789-09', $message);
        $this->assertStringNotContainsString('super-secret', $message);
        $this->assertStringNotContainsString('secret-token', $message);
    }

    public function test_admin_announcements_and_users_can_navigate_to_page_two(): void
    {
        $admin = $this->createAdmin();
        for ($index = 0; $index < 26; $index++) {
            $owner = User::factory()->create(['name' => sprintf('Announcement seller %02d', $index)]);
            $product = $this->createProduct($owner);
            $product->update(['name' => sprintf('Announcement page %02d', $index)]);
        }

        $this->actingAs($admin)
            ->get(route('admin.announcements', ['page' => 2]))
            ->assertOk()
            ->assertSee('Announcement page 19')
            ->assertSee('Announcement page 14')
            ->assertDontSee('Announcement page 13')
            ->assertDontSee('Announcement page 25')
            ->assertDontSee('Announcement page 00');

        $this->actingAs($admin)
            ->get(route('admin.users', ['page' => 2]))
            ->assertOk()
            ->assertSee('Announcement seller 25')
            ->assertDontSee('Announcement seller 00');
    }

    public function test_admin_logs_can_navigate_to_page_two(): void
    {
        $admin = $this->createAdmin();
        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'admin-pages-'.bin2hex(random_bytes(6));
        mkdir($directory);
        $path = $directory.DIRECTORY_SEPARATOR.'laravel-test.log';
        $lines = [];
        for ($index = 0; $index < 55; $index++) {
            $lines[] = sprintf('[2026-10-27 12:%02d:00] local.ERROR: pagination log %02d', $index % 60, $index);
        }
        file_put_contents($path, implode(PHP_EOL, $lines).PHP_EOL);
        app()->instance(AdminLogReader::class, new AdminLogReader($directory));

        try {
            $this->actingAs($admin)
                ->get(route('admin.logs', ['page' => 2, 'level' => 'ERROR']))
                ->assertOk()
                ->assertSee('pagination log 04')
                ->assertDontSee('pagination log 54');
        } finally {
            @unlink($path);
            @rmdir($directory);
        }
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    private function createProduct(User $owner): Product
    {
        $seller = Seller::create(['user_id' => $owner->id, 'name' => $owner->name]);
        $category = Category::create(['nome' => 'Admin test category ' . $owner->id, 'type' => 'product']);

        return Product::create([
            'user_id' => $owner->id,
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'stock' => 3,
            'name' => 'Anúncio de teste',
            'description' => 'Descrição de teste',
            'price' => 10,
            'status' => 'ativo',
        ]);
    }

    private function createService(User $owner): Service
    {
        $seller = Seller::create(['user_id' => $owner->id, 'name' => $owner->name]);
        $category = Category::create(['nome' => 'Admin service category ' . $owner->id, 'type' => 'service']);

        return Service::create([
            'user_id' => $owner->id,
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name' => 'Serviço inativo',
            'description' => 'Descrição de teste',
            'price' => 10,
            'duration' => 60,
            'localAtendimento' => 'online',
        ]);
    }
}
