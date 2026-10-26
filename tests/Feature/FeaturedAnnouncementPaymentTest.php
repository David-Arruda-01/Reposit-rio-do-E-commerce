<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FeaturedAnnouncementPayment;
use App\Models\Product;
use App\Models\Seller;
use App\Models\Service;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FeaturedAnnouncementPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_seller_can_simulate_a_paid_daily_feature_for_their_product(): void
    {
        Carbon::setTestNow('2026-10-26 12:00:00');
        $seller = User::factory()->create();
        $product = $this->createProduct($seller);

        $this->actingAs($seller)
            ->post(route('seller.featured.store', ['type' => 'product', 'announcement' => $product->id]), [
                'plan' => 'daily',
            ])
            ->assertRedirect();

        $payment = FeaturedAnnouncementPayment::query()->firstOrFail();
        $this->assertSame('0.25', $payment->amount);
        $this->assertSame('pending', $payment->status);

        $this->actingAs($seller)
            ->post(route('seller.featured.simulate', $payment), ['status_code' => 'APRO'])
            ->assertRedirect(route('seller.index'));

        $payment->refresh();
        $this->assertSame('paid', $payment->status);
        $this->assertSame('LOCAL-FEATURE-' . $payment->id, $payment->payment_reference);
        $this->assertSame('2026-10-27 12:00:00', $payment->expires_at->format('Y-m-d H:i:s'));

        $this->actingAs($seller)->get(route('dashboard'))->assertOk();
        $this->actingAs($seller)->get(route('seller.index'))->assertOk();
        $this->assertDatabaseHas('featured_announcement_payments', [
            'announcement_type' => 'product',
            'announcement_id' => $product->id,
            'status' => 'paid',
        ]);
    }

    public function test_rejected_simulation_does_not_activate_a_service_feature(): void
    {
        $seller = User::factory()->create();
        $service = $this->createService($seller);

        $this->actingAs($seller)
            ->post(route('seller.featured.store', ['type' => 'service', 'announcement' => $service->id]), [
                'plan' => 'monthly',
            ])
            ->assertRedirect();

        $payment = FeaturedAnnouncementPayment::query()->firstOrFail();
        $this->assertSame('1.00', $payment->amount);

        $this->actingAs($seller)
            ->post(route('seller.featured.simulate', $payment), ['status_code' => 'OTHE'])
            ->assertRedirect(route('seller.featured.checkout', $payment));

        $payment->refresh();
        $this->assertSame('rejected', $payment->status);
        $this->assertNull($payment->starts_at);
        $this->assertNull($payment->expires_at);
    }

    public function test_seller_cannot_start_a_feature_payment_for_another_sellers_item(): void
    {
        $owner = User::factory()->create();
        $otherSeller = User::factory()->create();
        $product = $this->createProduct($owner);

        $this->actingAs($otherSeller)
            ->post(route('seller.featured.store', ['type' => 'product', 'announcement' => $product->id]), [
                'plan' => 'daily',
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('featured_announcement_payments', 0);
    }

    public function test_seller_can_cancel_an_active_feature_and_keep_its_payment_history(): void
    {
        Carbon::setTestNow('2026-10-26 12:00:00');
        $seller = User::factory()->create();
        $product = $this->createProduct($seller);
        $payments = collect([
            FeaturedAnnouncementPayment::create([
                'seller_user_id' => $seller->id,
                'announcement_type' => 'product',
                'announcement_id' => $product->id,
                'plan' => 'monthly',
                'amount' => 1.00,
                'status' => 'paid',
                'payment_reference' => 'LOCAL-FEATURE-CANCEL-TEST',
                'paid_at' => now(),
                'starts_at' => now(),
                'expires_at' => now()->addMonth(),
            ]),
            FeaturedAnnouncementPayment::create([
                'seller_user_id' => $seller->id,
                'announcement_type' => 'product',
                'announcement_id' => $product->id,
                'plan' => 'weekly',
                'amount' => 0.50,
                'status' => 'paid',
                'payment_reference' => 'LOCAL-FEATURE-FUTURE-CANCEL-TEST',
                'paid_at' => now(),
                'starts_at' => now()->addMonth(),
                'expires_at' => now()->addMonth()->addWeek(),
            ]),
        ]);

        $this->actingAs($seller)
            ->post(route('seller.featured.cancel', ['type' => 'product', 'announcement' => $product->id]))
            ->assertRedirect(route('seller.index'))
            ->assertSessionHas('success');

        foreach ($payments as $payment) {
            $payment->refresh();
            $this->assertSame('cancelled', $payment->status);
            $this->assertSame('2026-10-26 12:00:00', $payment->expires_at->format('Y-m-d H:i:s'));
        }
        $this->assertSame('LOCAL-FEATURE-CANCEL-TEST', $payments->first()->fresh()->payment_reference);

        $items = app(DashboardService::class)
            ->paginateProductsAndServices(Request::create('/dashboard', 'GET'))
            ->getCollection();
        $this->assertSame(0, (int) $items->firstWhere('id', $product->id)->is_featured);
    }

    public function test_seller_can_cancel_an_active_service_promotion(): void
    {
        $seller = User::factory()->create();
        $service = $this->createService($seller);
        $payment = FeaturedAnnouncementPayment::create([
            'seller_user_id' => $seller->id,
            'announcement_type' => 'service',
            'announcement_id' => $service->id,
            'plan' => 'weekly',
            'amount' => 0.50,
            'status' => 'paid',
            'paid_at' => now(),
            'starts_at' => now(),
            'expires_at' => now()->addWeek(),
        ]);

        $this->actingAs($seller)
            ->post(route('seller.featured.cancel', ['type' => 'service', 'announcement' => $service->id]))
            ->assertRedirect(route('seller.index'))
            ->assertSessionHas('success');

        $this->assertSame('cancelled', $payment->fresh()->status);
    }

    public function test_seller_cannot_cancel_another_sellers_feature(): void
    {
        $owner = User::factory()->create();
        $otherSeller = User::factory()->create();
        $product = $this->createProduct($owner);
        $payment = FeaturedAnnouncementPayment::create([
            'seller_user_id' => $owner->id,
            'announcement_type' => 'product',
            'announcement_id' => $product->id,
            'plan' => 'daily',
            'amount' => 0.25,
            'status' => 'paid',
            'paid_at' => now(),
            'starts_at' => now(),
            'expires_at' => now()->addDay(),
        ]);

        $this->actingAs($otherSeller)
            ->post(route('seller.featured.cancel', ['type' => 'product', 'announcement' => $product->id]))
            ->assertNotFound();

        $this->assertSame('paid', $payment->fresh()->status);
    }

    public function test_dashboard_features_only_paid_announcements_with_current_validity(): void
    {
        Carbon::setTestNow('2026-10-26 12:00:00');
        $seller = User::factory()->create();
        $activeProduct = $this->createProduct($seller);
        $expiredProduct = $this->createProduct($seller);
        $activeProduct->update(['name' => 'Produto em destaque', 'is_featured' => false]);
        $expiredProduct->update(['name' => 'Produto expirado', 'is_featured' => true]);

        FeaturedAnnouncementPayment::create([
            'seller_user_id' => $seller->id,
            'announcement_type' => 'product',
            'announcement_id' => $activeProduct->id,
            'plan' => 'daily',
            'amount' => 0.25,
            'status' => 'paid',
            'paid_at' => now(),
            'starts_at' => now(),
            'expires_at' => now()->addDay(),
        ]);
        FeaturedAnnouncementPayment::create([
            'seller_user_id' => $seller->id,
            'announcement_type' => 'product',
            'announcement_id' => $expiredProduct->id,
            'plan' => 'daily',
            'amount' => 0.25,
            'status' => 'paid',
            'paid_at' => now()->subDays(2),
            'starts_at' => now()->subDays(2),
            'expires_at' => now()->subSecond(),
        ]);

        $items = app(DashboardService::class)
            ->paginateProductsAndServices(Request::create('/dashboard', 'GET'))
            ->getCollection()
            ->keyBy('id');

        $this->assertSame(1, (int) $items[$activeProduct->id]->is_featured);
        $this->assertSame(0, (int) $items[$expiredProduct->id]->is_featured);
        $this->assertSame('Produto em destaque', $items->first()->name);
    }

    public function test_manual_renewals_extend_the_feature_using_each_plan_duration_and_price(): void
    {
        Carbon::setTestNow('2026-01-31 12:00:00');
        $seller = User::factory()->create();
        $product = $this->createProduct($seller);
        $plans = [
            'monthly' => ['amount' => '1.00', 'expires_at' => '2026-02-28 12:00:00'],
            'daily' => ['amount' => '0.25', 'expires_at' => '2026-03-01 12:00:00'],
            'weekly' => ['amount' => '0.50', 'expires_at' => '2026-03-08 12:00:00'],
            'yearly' => ['amount' => '10.00', 'expires_at' => '2027-03-08 12:00:00'],
        ];

        foreach ($plans as $plan => $expected) {
            $this->actingAs($seller)
                ->post(route('seller.featured.store', ['type' => 'product', 'announcement' => $product->id]), [
                    'plan' => $plan,
                ])
                ->assertRedirect();

            $payment = FeaturedAnnouncementPayment::query()->latest('id')->firstOrFail();
            $this->assertSame($expected['amount'], $payment->amount);

            $this->actingAs($seller)
                ->post(route('seller.featured.simulate', $payment), ['status_code' => 'APRO'])
                ->assertRedirect(route('seller.index'));

            $this->assertSame(
                $expected['expires_at'],
                $payment->fresh()->expires_at->format('Y-m-d H:i:s')
            );
        }
    }

    private function createProduct(User $user): Product
    {
        $seller = Seller::firstOrCreate(['user_id' => $user->id], ['name' => $user->name]);
        $category = Category::firstOrCreate(['nome' => 'Categoria ' . $user->id], ['type' => 'product']);

        return Product::create([
            'user_id' => $user->id,
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'stock' => 5,
            'name' => 'Produto teste',
            'description' => 'Descrição do produto',
            'price' => 50,
            'status' => 'ativo',
        ]);
    }

    private function createService(User $user): Service
    {
        $seller = Seller::firstOrCreate(['user_id' => $user->id], ['name' => $user->name]);
        $category = Category::firstOrCreate(['nome' => 'Serviço ' . $user->id], ['type' => 'service']);

        return Service::create([
            'user_id' => $user->id,
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name' => 'Serviço teste',
            'description' => 'Descrição do serviço',
            'price' => 50,
            'duration' => 60,
            'localAtendimento' => 'online',
        ]);
    }
}
