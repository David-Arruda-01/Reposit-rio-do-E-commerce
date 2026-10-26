<?php

namespace App\Http\Controllers;

use App\Models\FeaturedAnnouncementPayment;
use App\Models\Product;
use App\Models\Service;
use App\Services\SellerService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FeaturedAnnouncementController extends Controller
{
    public function create(string $type, int $announcement, SellerService $sellerService)
    {
        $this->ensureLocalSimulation();

        $seller = $sellerService->getAuthenticatedSeller();
        $item = $this->ownedAnnouncement($type, $announcement, $seller->id);
        $activePayment = FeaturedAnnouncementPayment::query()
            ->active()
            ->where('announcement_type', $type)
            ->where('announcement_id', $item->id)
            ->orderByDesc('expires_at')
            ->first();

        return view('seller.featured.create', [
            'announcement' => $item,
            'announcementType' => $type,
            'plans' => config('featured.plans'),
            'activePayment' => $activePayment,
        ]);
    }

    public function store(Request $request, string $type, int $announcement, SellerService $sellerService)
    {
        $this->ensureLocalSimulation();

        $seller = $sellerService->getAuthenticatedSeller();
        $item = $this->ownedAnnouncement($type, $announcement, $seller->id);
        $validated = $request->validate([
            'plan' => ['required', 'string', Rule::in(array_keys(config('featured.plans')))],
        ]);
        $plan = config('featured.plans.'.$validated['plan']);

        $payment = FeaturedAnnouncementPayment::create([
            'seller_user_id' => Auth::id(),
            'announcement_type' => $type,
            'announcement_id' => $item->id,
            'plan' => $validated['plan'],
            'amount' => $plan['price'],
            'status' => 'pending',
        ]);

        return redirect()->route('seller.featured.checkout', $payment);
    }

    public function cancel(string $type, int $announcement, SellerService $sellerService)
    {
        $this->ensureLocalSimulation();

        $seller = $sellerService->getAuthenticatedSeller();
        $item = $this->ownedAnnouncement($type, $announcement, $seller->id);
        $cancelledCount = FeaturedAnnouncementPayment::query()
            ->where('seller_user_id', Auth::id())
            ->where('announcement_type', $type)
            ->where('announcement_id', $item->id)
            ->where('status', 'paid')
            ->where('expires_at', '>', now())
            ->update([
                'status' => 'cancelled',
                'expires_at' => now(),
                'updated_at' => now(),
            ]);

        if ($cancelledCount === 0) {
            return redirect()->route('seller.index')
                ->with('error', 'Este anúncio não tem uma promoção ativa para cancelar.');
        }

        return redirect()->route('seller.index')
            ->with('success', 'Promoção cancelada. O anúncio deixou de aparecer em destaque.');
    }

    public function checkout(FeaturedAnnouncementPayment $payment)
    {
        $this->ensureLocalSimulation();
        abort_unless($payment->seller_user_id === Auth::id(), 403);

        $announcement = $this->announcementForPayment($payment);

        return view('seller.featured.checkout', [
            'payment' => $payment,
            'announcement' => $announcement,
            'plan' => config('featured.plans.'.$payment->plan),
        ]);
    }

    public function simulate(Request $request, FeaturedAnnouncementPayment $payment)
    {
        $this->ensureLocalSimulation();
        abort_unless($payment->seller_user_id === Auth::id(), 403);

        $validated = $request->validate([
            'status_code' => ['required', 'string', 'in:APRO,OTHE,CONT,CALL,FUND,SECU,EXPI,FORM'],
        ]);

        $result = DB::transaction(function () use ($payment, $validated): string {
            $lockedPayment = FeaturedAnnouncementPayment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if ($lockedPayment->status !== 'pending') {
                return $lockedPayment->status;
            }

            if ($validated['status_code'] === 'APRO') {
                $currentExpiration = FeaturedAnnouncementPayment::query()
                    ->where('announcement_type', $lockedPayment->announcement_type)
                    ->where('announcement_id', $lockedPayment->announcement_id)
                    ->where('status', 'paid')
                    ->where('expires_at', '>', now())
                    ->max('expires_at');
                $startsAt = $currentExpiration ? Carbon::parse($currentExpiration) : now();
                $plan = config('featured.plans.'.$lockedPayment->plan);
                $expiresAt = match ($plan['interval']) {
                    'day' => $startsAt->copy()->addDay(),
                    'week' => $startsAt->copy()->addWeek(),
                    'month' => $startsAt->copy()->addMonthNoOverflow(),
                    'year' => $startsAt->copy()->addYearNoOverflow(),
                };

                $lockedPayment->update([
                    'status' => 'paid',
                    'payment_reference' => 'LOCAL-FEATURE-'.$lockedPayment->id,
                    'paid_at' => now(),
                    'starts_at' => $startsAt,
                    'expires_at' => $expiresAt,
                ]);

                return 'paid';
            }

            if ($validated['status_code'] !== 'CONT') {
                $lockedPayment->update(['status' => 'rejected']);

                return 'rejected';
            }

            return 'pending';
        });

        if ($result === 'paid') {
            return redirect()->route('seller.index')->with('success', 'Destaque ativado para este anúncio.');
        }

        if ($result === 'pending') {
            return redirect()->route('seller.featured.checkout', $payment)
                ->with('status', 'Pagamento pendente. O destaque será ativado somente após aprovação.');
        }

        return redirect()->route('seller.featured.checkout', $payment)
            ->with('error', 'Pagamento não aprovado. O anúncio não foi destacado.');
    }

    private function ownedAnnouncement(string $type, int $announcementId, int $sellerId): Product|Service
    {
        abort_unless(in_array($type, ['product', 'service'], true), 404);

        $model = $type === 'product' ? Product::class : Service::class;

        return $model::query()
            ->where('seller_id', $sellerId)
            ->findOrFail($announcementId);
    }

    private function announcementForPayment(FeaturedAnnouncementPayment $payment): Product|Service
    {
        $model = $payment->announcement_type === 'product' ? Product::class : Service::class;

        return $model::query()->findOrFail($payment->announcement_id);
    }

    private function ensureLocalSimulation(): void
    {
        abort_unless(app()->environment(['local', 'testing']), 404);
    }
}