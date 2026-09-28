<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class PaymentController extends Controller
{
    private const TEST_PAYMENT_STATUSES = [
        'APRO' => ['status' => 'approved', 'message' => 'Pagamento aprovado.'],
        'OTHE' => ['status' => 'rejected', 'message' => 'Recusado por erro geral.'],
        'CONT' => ['status' => 'pending', 'message' => 'Pagamento pendente.'],
        'CALL' => ['status' => 'rejected', 'message' => 'Recusado com validação para autorizar.'],
        'FUND' => ['status' => 'rejected', 'message' => 'Recusado por quantia insuficiente.'],
        'SECU' => ['status' => 'rejected', 'message' => 'Recusado por código de segurança inválido.'],
        'EXPI' => ['status' => 'rejected', 'message' => 'Recusado por problema com a data de vencimento.'],
        'FORM' => ['status' => 'rejected', 'message' => 'Recusado por erro no formulário.'],
    ];

    public function checkout(Order $order)
    {
        abort_unless(app()->environment(['local', 'testing']), 404);
        abort_unless($order->user_id === Auth::id(), 403);

        Log::info('Checkout de pagamento exibido', [
            'order_id' => $order->id,
            'user_id' => Auth::id(),
            'order_status' => $order->status,
        ]);

        if ($order->status === 'pago') {
            return redirect()->route('payment.success', $order);
        }

        $order->load(['user', 'items']);

        return view('payment.checkout', ['order' => $order]);
    }

    /**
     * Interpreta um status de cartão de teste sem chamar qualquer serviço externo.
     * Somente APRO confirma o pedido e baixa o estoque.
     */
    public function simulateLocalPayment(Request $request, Order $order)
    {
        abort_unless(app()->environment(['local', 'testing']), 404);
        abort_unless($order->user_id === Auth::id(), 403);

        try {
            $data = $request->validate([
                'status_code' => ['required', 'string', 'in:APRO,OTHE,CONT,CALL,FUND,SECU,EXPI,FORM'],
            ]);
        } catch (ValidationException $exception) {
            Log::warning('Validação da simulação local de pagamento falhou', [
                'order_id' => $order->id,
                'user_id' => Auth::id(),
                'validation_fields' => array_keys($exception->errors()),
            ]);

            throw $exception;
        }

        $statusCode = $data['status_code'];
        $scenario = self::TEST_PAYMENT_STATUSES[$statusCode];

        Log::info('Simulação local de pagamento iniciada', [
            'order_id' => $order->id,
            'user_id' => Auth::id(),
            'status_code' => $statusCode,
        ]);

        try {
            $result = DB::transaction(function () use ($order, $statusCode, $scenario): array {
                $lockedOrder = Order::query()
                    ->with('items')
                    ->lockForUpdate()
                    ->findOrFail($order->id);

                // Um pedido já pago permanece pago, mesmo se uma tentativa repetida enviar outro código.
                if ($lockedOrder->status === 'pago') {
                    return [
                        'id' => $lockedOrder->payment_reference ?: 'LOCAL-SIM-ORDER-' . $lockedOrder->id,
                        'status' => 'approved',
                        'status_code' => 'APRO',
                        'simulated' => true,
                        'paid' => true,
                        'already_paid' => true,
                        'message' => 'Este pedido já estava confirmado; nenhuma alteração foi feita.',
                        'redirect' => route('payment.success', $lockedOrder),
                    ];
                }

                // Todos os códigos diferentes de APRO deixam pedido e estoque inalterados.
                if ($statusCode !== 'APRO') {
                    return [
                        'status' => $scenario['status'],
                        'status_code' => $statusCode,
                        'simulated' => true,
                        'paid' => false,
                        'message' => $scenario['message'] . ' O pedido continua não pago.',
                    ];
                }

                if ($lockedOrder->items->isEmpty()) {
                    throw ValidationException::withMessages([
                        'order' => 'Não é possível aprovar um pedido sem itens.',
                    ]);
                }

                $quantitiesByProduct = $lockedOrder->items
                    ->whereNotNull('product_id')
                    ->groupBy('product_id')
                    ->map(fn ($items) => (int) $items->sum('quantity'));

                // Trava os produtos em ordem consistente para evitar corridas entre pedidos.
                $products = Product::query()
                    ->whereIn('id', $quantitiesByProduct->keys()->all())
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($quantitiesByProduct as $productId => $quantity) {
                    $product = $products->get((int) $productId);

                    if (!$product) {
                        throw ValidationException::withMessages([
                            'stock' => 'Um produto deste pedido não está mais disponível.',
                        ]);
                    }

                    if ((int) $product->stock < $quantity) {
                        throw ValidationException::withMessages([
                            'stock' => "Estoque insuficiente para o produto {$product->name}.",
                        ]);
                    }
                }

                foreach ($quantitiesByProduct as $productId => $quantity) {
                    $products->get((int) $productId)->decrement('stock', $quantity);
                }

                $paymentReference = 'LOCAL-SIM-ORDER-' . $lockedOrder->id;
                $lockedOrder->update([
                    'status' => 'pago',
                    'payment_reference' => $paymentReference,
                ]);

                return [
                    'id' => $paymentReference,
                    'status' => 'approved',
                    'status_code' => 'APRO',
                    'simulated' => true,
                    'paid' => true,
                    'message' => $scenario['message'],
                    'redirect' => route('payment.success', $lockedOrder),
                ];
            });
        } catch (ValidationException $exception) {
            Log::warning('Validação de negócio da simulação de pagamento falhou', [
                'order_id' => $order->id,
                'user_id' => Auth::id(),
                'status_code' => $statusCode,
                'validation_fields' => array_keys($exception->errors()),
            ]);

            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Falha inesperada na simulação local de pagamento', [
                'order_id' => $order->id,
                'user_id' => Auth::id(),
                'status_code' => $statusCode,
                'exception' => $exception::class,
                'message' => substr($exception->getMessage(), 0, 500),
                'file' => basename($exception->getFile()),
                'line' => $exception->getLine(),
            ]);

            throw $exception;
        }

        Log::info('Simulação local de pagamento concluída', [
            'order_id' => $order->id,
            'user_id' => Auth::id(),
            'status_code' => $statusCode,
            'result_status' => $result['status'] ?? null,
            'paid' => $result['paid'] ?? false,
            'already_paid' => $result['already_paid'] ?? false,
        ]);

        return response()->json($result);
    }

    public function success(Order $order)
    {
        abort_unless(app()->environment(['local', 'testing']), 404);
        abort_unless($order->user_id === Auth::id(), 403);

        if ($order->status !== 'pago') {
            return redirect()
                ->route('payment.checkout', $order)
                ->with('error', 'Confirme a simulação local para concluir este pedido.');
        }

        return view('payment.success', ['order' => $order]);
    }
}
