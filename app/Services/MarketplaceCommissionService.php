<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Validation\ValidationException;

class MarketplaceCommissionService
{
    private const RATE_PERCENT = 2;

    public function calculateAndPersist(Order $order): float
    {
        $subtotalInCents = $order->items()
            ->get()
            ->sum(fn ($item): int => (int) round((float) $item->unit_price * 100) * (int) $item->quantity);
        $orderTotalInCents = (int) round((float) $order->total_amount * 100);

        if ($subtotalInCents <= 0 || $subtotalInCents > $orderTotalInCents) {
            throw ValidationException::withMessages([
                'payment' => 'O subtotal dos itens do pedido é inválido para calcular a comissão.',
            ]);
        }

        $feeInCents = intdiv($subtotalInCents * self::RATE_PERCENT + 50, 100);

        if ($feeInCents >= $orderTotalInCents) {
            throw ValidationException::withMessages([
                'payment' => 'A comissão calculada é inválida para o valor deste pedido.',
            ]);
        }

        $fee = number_format($feeInCents / 100, 2, '.', '');

        if ((string) $order->marketplace_fee !== $fee) {
            $order->forceFill(['marketplace_fee' => $fee])->save();
        }

        return (float) $fee;
    }
}
