<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Seller;
use App\Services\MercadoPagoGateway;
use App\Services\MercadoPagoOAuthService;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class SellerRefundController extends Controller
{
    public function refund(
        Order $order,
        MercadoPagoGateway $gateway,
        MercadoPagoOAuthService $oauth
    ) {
        abort_unless(
            app()->environment(['local', 'testing'])
                && config('services.mercado_pago.mode') === 'sandbox',
            404
        );

        $sellerIds = $order->items()
            ->select('seller_id')
            ->distinct()
            ->pluck('seller_id');

        abort_unless(
            $sellerIds->count() === 1
                && (int) $sellerIds->first() === (int) Auth::id(),
            403
        );

        if ($order->status !== 'pago') {
            return back()->with('error', 'Só é possível estornar um pedido pago.');
        }

        if (!is_string($order->payment_reference) || !ctype_digit($order->payment_reference)) {
            return back()->with('error', 'Este pedido não possui um pagamento real do Mercado Pago para estornar.');
        }

        if ($order->refund_status === 'refunded') {
            return back()->with('error', 'Este pedido já foi estornado.');
        }

        $seller = Seller::query()->where('user_id', Auth::id())->first();

        if (!$seller) {
            return back()->with('error', 'Conecte sua conta Mercado Pago antes de solicitar um estorno.');
        }

        $idempotencyKey = DB::transaction(function () use ($order): string {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->refund_status === 'refunded') {
                return '';
            }

            $isPending = $lockedOrder->refund_status === 'pending';
            $key = $isPending
                ? $lockedOrder->refund_idempotency_key
                : null;

            if (!is_string($key) || $key === '') {
                $key = (string) Str::uuid();
            }

            $lockedOrder->update([
                'refund_status' => 'pending',
                'refund_idempotency_key' => $key,
                'refund_reference' => $isPending ? $lockedOrder->refund_reference : null,
                'refunded_at' => null,
            ]);

            return $key;
        });

        if ($idempotencyKey === '') {
            return back()->with('error', 'Este pedido já foi estornado.');
        }

        try {
            $accessToken = $oauth->accessTokenFor($seller);
        } catch (RequestException | RuntimeException $exception) {
            Log::error('Não foi possível renovar a autorização Mercado Pago do vendedor', [
                'seller_id' => Auth::id(),
                'exception' => $exception::class,
                'http_status' => $exception instanceof RequestException
                    ? $exception->response?->status()
                    : null,
            ]);

            return back()->with(
                'error',
                'Não foi possível autenticar no Mercado Pago. Reconecte sua conta e tente novamente.'
            );
        }

        try {
            $refund = $order->refund_status === 'pending' && $order->refund_reference
                ? $gateway->getRefund(
                    $order->payment_reference,
                    $order->refund_reference,
                    $accessToken
                )
                : $gateway->refundPayment(
                    $order->payment_reference,
                    $accessToken,
                    $idempotencyKey
                );

            if (
                !is_scalar($refund['id'] ?? null)
                || !in_array($refund['status'] ?? null, ['approved', 'refunded', 'pending', 'in_process', 'rejected'], true)
                || (isset($refund['payment_id']) && (string) $refund['payment_id'] !== $order->payment_reference)
            ) {
                throw new RuntimeException('A resposta de estorno do Mercado Pago não pôde ser validada.');
            }

            $refundStatus = match ($refund['status']) {
                'approved', 'refunded' => 'refunded',
                'in_process' => 'pending',
                default => $refund['status'],
            };

            $order->update([
                'refund_status' => $refundStatus,
                'refund_reference' => (string) $refund['id'],
                'refunded_at' => $refundStatus === 'refunded' ? now() : null,
            ]);

            Log::info('Resultado de estorno do Mercado Pago recebido', [
                'order_id' => $order->id,
                'seller_id' => Auth::id(),
                'refund_id' => (string) $refund['id'],
                'refund_status' => $refundStatus,
            ]);

            return back()->with(
                $refundStatus === 'refunded' ? 'success' : 'status',
                $refundStatus === 'refunded'
                    ? 'Estorno total confirmado pelo Mercado Pago.'
                    : ($refundStatus === 'pending'
                        ? 'O Mercado Pago está processando o estorno.'
                        : 'O Mercado Pago recusou o estorno. Você pode tentar novamente.')
            );
        } catch (RequestException | RuntimeException $exception) {
            $httpStatus = $exception instanceof RequestException
                ? $exception->response?->status()
                : null;

            if (in_array($httpStatus, [400, 401, 403, 404, 422], true)) {
                $order->update(['refund_status' => 'rejected']);
            }

            Log::error('Não foi possível confirmar o estorno no Mercado Pago', [
                'order_id' => $order->id,
                'seller_id' => Auth::id(),
                'exception' => $exception::class,
                'http_status' => $httpStatus,
            ]);

            return back()->with(
                'error',
                $httpStatus !== null && in_array($httpStatus, [400, 401, 403, 404, 422], true)
                    ? 'O Mercado Pago não aceitou o estorno. Verifique a conta e tente novamente.'
                    : 'Não foi possível confirmar o estorno. O pedido continuará pendente de confirmação; tente novamente para consultar o mesmo pedido de estorno.'
            );
        }
    }
}
