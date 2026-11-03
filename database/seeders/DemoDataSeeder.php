<?php

namespace Database\Seeders;

use App\Models\AdminActionLog;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\DashboardBanner;
use App\Models\FeaturedAnnouncementPayment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class DemoDataSeeder extends Seeder
{
    private const TARGET_ROWS = 50;

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->ensureUsers();
            $this->ensureSellers();
            $this->ensureCategories();
            $this->ensureProducts();
            $this->ensureServices();
            $this->ensureCartItems();
            $newOrders = $this->ensureOrders();
            $this->ensureOrderItems($newOrders);
            $this->ensureFeaturedPayments();
            $this->ensureDashboardBanners();
            $this->ensureAdminActionLogs();
        });
    }

    private function ensureUsers(): void
    {
        $faker = fake();

        for ($index = 0, $missing = $this->missing('users'); $index < $missing; $index++) {
            $number = $index + 1;
            $email = "demo.user.{$number}@example.test";

            while (User::query()->where('email', $email)->exists()) {
                $number++;
                $email = "demo.user.{$number}@example.test";
            }

            User::factory()->create([
                'name' => $faker->name(),
                'email' => $email,
                'password' => Str::random(40),
            ]);
        }
    }

    private function ensureSellers(): void
    {
        $missing = $this->missing('sellers');
        $users = User::query()
            ->doesntHave('sellerProfile')
            ->limit($missing)
            ->get();

        if ($users->count() < $missing) {
            throw new RuntimeException('Not enough users to create the requested demo sellers.');
        }

        foreach ($users as $user) {
            Seller::query()->create([
                'user_id' => $user->id,
                'name' => $user->name,
            ]);
        }
    }

    private function ensureCategories(): void
    {
        for ($index = 1, $missing = $this->missing('categories'); $index <= $missing; $index++) {
            Category::query()->create([
                'nome' => "Categoria de demonstração {$index}",
                'type' => $index % 2 === 0 ? 'service' : 'product',
            ]);
        }
    }

    private function ensureProducts(): void
    {
        $categories = Category::query()->where('type', 'product')->pluck('id');
        $sellers = Seller::query()->get();

        if ($categories->isEmpty() || $sellers->isEmpty()) {
            throw new RuntimeException('Products require at least one product category and one seller.');
        }

        $faker = fake();

        for ($index = 1, $missing = $this->missing('products'); $index <= $missing; $index++) {
            $seller = $sellers->random();
            $price = $faker->randomFloat(2, 20, 2000);
            $hasCoupon = $index % 7 === 0;

            Product::query()->create([
                'category_id' => $categories->random(),
                'stock' => $faker->numberBetween(0, 100),
                'peso' => $faker->randomFloat(3, 0.1, 25),
                'width' => $faker->randomFloat(2, 5, 120),
                'height' => $faker->randomFloat(2, 5, 120),
                'length' => $faker->randomFloat(2, 5, 120),
                'status' => 'ativo',
                'user_id' => $seller->user_id,
                'seller_id' => $seller->id,
                'name' => "Produto demonstrativo {$index}",
                'price' => $price,
                'description' => $faker->sentence(),
                'is_featured' => false,
                'cupom_description' => $hasCoupon ? 'Desconto demonstrativo' : null,
                'value_discount' => $hasCoupon ? round($price * 0.1, 2) : null,
                'status_coupon' => $hasCoupon ? 'Y' : 'N',
            ]);
        }
    }

    private function ensureServices(): void
    {
        $categories = Category::query()->where('type', 'service')->pluck('id');
        $sellers = Seller::query()->get();

        if ($categories->isEmpty() || $sellers->isEmpty()) {
            throw new RuntimeException('Services require at least one service category and one seller.');
        }

        $faker = fake();

        for ($index = 1, $missing = $this->missing('services'); $index <= $missing; $index++) {
            $seller = $sellers->random();
            $price = $faker->randomFloat(2, 30, 1500);
            $hasCoupon = $index % 7 === 0;

            Service::query()->create([
                'category_id' => $categories->random(),
                'duration' => $faker->randomElement([30, 60, 90, 120]),
                'localAtendimento' => $faker->randomElement(['presencial', 'online', 'ambos']),
                'user_id' => $seller->user_id,
                'seller_id' => $seller->id,
                'name' => "Serviço demonstrativo {$index}",
                'description' => $faker->sentence(),
                'price' => $price,
                'is_featured' => false,
                'cupom_description' => $hasCoupon ? 'Desconto demonstrativo' : null,
                'value_discount' => $hasCoupon ? round($price * 0.1, 2) : null,
                'status_coupon' => $hasCoupon ? 'Y' : 'N',
            ]);
        }
    }

    private function ensureCartItems(): void
    {
        $buyers = User::query()->get();
        $products = Product::query()->get();
        $services = Service::query()->get();

        if ($buyers->isEmpty() || ($products->isEmpty() && $services->isEmpty())) {
            throw new RuntimeException('Cart items require at least one user and one catalog item.');
        }

        for ($index = 0, $missing = $this->missing('cart_items'); $index < $missing; $index++) {
            $isService = $products->isEmpty()
                || (! $services->isEmpty() && fake()->boolean());

            $item = $isService ? $services->random() : $products->random();

            CartItem::query()->create([
                'user_id' => $buyers->random()->id,
                'product_id' => $isService ? null : $item->id,
                'quantity' => fake()->numberBetween(1, 4),
                'itemable_type' => $isService ? Service::class : null,
                'itemable_id' => $isService ? $item->id : null,
            ]);
        }
    }

    private function ensureOrders(): Collection
    {
        $buyers = User::query()->get();

        if ($buyers->isEmpty()) {
            throw new RuntimeException('Orders require at least one user.');
        }

        $orders = collect();

        for ($index = 0, $missing = $this->missing('orders'); $index < $missing; $index++) {
            $orders->push(Order::query()->create([
                'user_id' => $buyers->random()->id,
                'total_amount' => 0,
                'marketplace_fee' => 0,
                'payment_method' => fake()->randomElement(['pix', 'credit_card', 'debit_card']),
                'status' => 'pago',
            ]));
        }

        return $orders;
    }

    private function ensureOrderItems(Collection $newOrders): void
    {
        $products = Product::query()->get();
        $services = Service::query()->get();

        if ($products->isEmpty() || $services->isEmpty()) {
            throw new RuntimeException('Order items require products and services.');
        }

        $missing = max($this->missing('order_items'), $newOrders->count());
        $availableOrders = Order::query()->get();

        if ($availableOrders->isEmpty()) {
            throw new RuntimeException('Order items require at least one order.');
        }

        for ($index = 0; $index < $missing; $index++) {
            $isService = fake()->boolean();
            $item = $isService ? $services->random() : $products->random();
            $order = $newOrders->get($index) ?? $availableOrders->random();
            $quantity = fake()->numberBetween(1, 3);
            $unitPrice = (float) $item->price;
            $deliveryStatus = fake()->randomElement(['processing', 'shipped', 'delivered']);
            $shippedAt = in_array($deliveryStatus, ['shipped', 'delivered'], true)
                ? now()->subDays(fake()->numberBetween(1, 10))
                : null;
            $estimatedDeliveryAt = $deliveryStatus === 'delivered'
                ? now()->subDays(fake()->numberBetween(1, 3))->toDateString()
                : now()->addDays(fake()->numberBetween(1, 7))->toDateString();

            OrderItem::query()->create([
                'order_id' => $order->id,
                'product_id' => $isService ? null : $item->id,
                'service_id' => $isService ? $item->id : null,
                'seller_id' => $item->seller?->user_id ?? $item->user_id,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'itemable_type' => $isService ? 'Service' : 'Product',
                'itemable_id' => $item->id,
                'status_delivery' => $deliveryStatus,
                'shipped_at' => $shippedAt,
                'estimated_delivery_at' => $estimatedDeliveryAt,
            ]);

            if ($newOrders->has($index)) {
                $order->update([
                    'total_amount' => round($unitPrice * $quantity, 2),
                    'marketplace_fee' => round($unitPrice * $quantity * 0.1, 2),
                ]);
            }
        }
    }

    private function ensureFeaturedPayments(): void
    {
        $products = Product::query()->with('seller')->get();
        $services = Service::query()->with('seller')->get();
        $plans = config('featured.plans');

        if (($products->isEmpty() && $services->isEmpty()) || empty($plans)) {
            throw new RuntimeException('Featured payments require catalog items and configured plans.');
        }

        $planKeys = array_keys($plans);

        for ($index = 0, $missing = $this->missing('featured_announcement_payments'); $index < $missing; $index++) {
            $isService = $products->isEmpty()
                || (! $services->isEmpty() && fake()->boolean());
            $announcement = $isService ? $services->random() : $products->random();
            $seller = $announcement->seller;

            if (! $seller) {
                throw new RuntimeException('Featured announcements require a seller profile.');
            }

            $planKey = $planKeys[$index % count($planKeys)];
            $plan = $plans[$planKey];
            $isPaid = $index % 3 !== 0;
            $startsAt = now()->subMinutes(fake()->numberBetween(1, 30));
            $expiresAt = match ($plan['interval']) {
                'day' => $startsAt->copy()->addDay(),
                'week' => $startsAt->copy()->addWeek(),
                'month' => $startsAt->copy()->addMonthNoOverflow(),
                'year' => $startsAt->copy()->addYearNoOverflow(),
                default => throw new RuntimeException("Unsupported featured plan interval: {$plan['interval']}"),
            };

            FeaturedAnnouncementPayment::query()->create([
                'seller_user_id' => $seller->user_id,
                'announcement_type' => $isService ? 'service' : 'product',
                'announcement_id' => $announcement->id,
                'plan' => $planKey,
                'amount' => $plan['price'],
                'status' => $isPaid ? 'paid' : 'pending',
                'payment_reference' => (string) Str::uuid(),
                'paid_at' => $isPaid ? now()->subMinutes(fake()->numberBetween(1, 30)) : null,
                'starts_at' => $isPaid ? $startsAt : null,
                'expires_at' => $isPaid ? $expiresAt : null,
            ]);

            if ($isPaid) {
                $announcement->forceFill(['is_featured' => true])->save();
            }
        }
    }

    private function ensureDashboardBanners(): void
    {
        $categories = Category::query()->pluck('id');
        $imagePath = DashboardBanner::query()->value('image_path') ?? 'banners/demo-placeholder.jpg';
        $existingPositions = DashboardBanner::query()->pluck('position')->all();

        if ($categories->isEmpty()) {
            throw new RuntimeException('Dashboard banners require at least one category.');
        }

        foreach (array_diff(array_keys(DashboardBanner::POSITIONS), $existingPositions) as $position) {
            DashboardBanner::query()->create([
                'position' => $position,
                'category_id' => $categories->random(),
                'image_path' => $imagePath,
                'description' => 'Banner demonstrativo',
                'is_active' => true,
            ]);
        }
    }

    private function ensureAdminActionLogs(): void
    {
        $missing = $this->missing('admin_action_logs');
        $admin = User::query()->where('is_admin', true)->first();

        if ($missing > 0 && ! $admin) {
            throw new RuntimeException('Demo audit entries require an existing administrator account.');
        }

        for ($index = 0; $index < $missing; $index++) {
            AdminActionLog::query()->create([
                'admin_id' => $admin->id,
                'action' => 'demo.record_created',
                'subject_type' => 'demo',
                'subject_id' => $index + 1,
                'details' => [
                    'synthetic' => true,
                    'description' => 'Registro de demonstração para visualização do sistema.',
                ],
            ]);
        }
    }

    private function missing(string $table): int
    {
        return max(0, self::TARGET_ROWS - DB::table($table)->count());
    }
}
