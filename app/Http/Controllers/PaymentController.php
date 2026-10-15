<?php

namespace App\Http\Controllers;

use App\Jobs\SendOrderPaidWhatsAppMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Services\MercadoPagoGateway;
use App\Services\MarketplaceCommissionService;
use App\Services\MercadoPagoOAuthService;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use RuntimeException;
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
            return redirect()->to(route('payment.success', $order, false));
        }

        $order->load(['user', 'items']);

        return view('payment.checkout', ['order' => $order]);
    }

    public function createMercadoPagoPayment(
        Request $request,
        Order $order,
        MercadoPagoGateway $gateway,
        MarketplaceCommissionService $commission,
        MercadoPagoOAuthService $oauth
    )
    {
        $this->ensureSandboxPaymentIsAvailable();
        abort_unless($order->user_id === Auth::id(), 403);

        if ($order->status === 'pago') {
            return response()->json([
                'status' => 'approved',
                'redirect' => route('payment.success', $order, false),
            ]);
        }

        $brickData = $request->validate([
            'token' => ['required', 'string', 'max:4096'],
            'payment_method_id' => ['required', 'string', 'max:50'],
            'installments' => ['required', 'integer', 'min:1', 'max:24'],
            'issuer_id' => ['nullable', 'string', 'max:50'],
            'payer.email' => ['required', 'email', 'max:255'],
            'payer.identification.type' => ['nullable', 'string', 'max:10'],
            'payer.identification.number' => ['nullable', 'string', 'max:30'],
        ]);

        if (!$order->items()->exists()) {
            throw ValidationException::withMessages([
                'payment' => 'Não é possível pagar um pedido sem itens.',
            ]);
        }
        $seller = $this->sellerForOrder($order);

        $idempotencyKey = $request->header('X-Idempotency-Key');
        if (!is_string($idempotencyKey) || !Str::isUuid($idempotencyKey)) {
            throw ValidationException::withMessages([
                'payment' => 'Chave de idempotência inválida. Atualize a página e tente novamente.',
            ]);
        }

        $applicationFee = $commission->calculateAndPersist($order);
        $webhookUrl = (string) config('services.mercado_pago.webhook_url');

        try {
            $accessToken = $oauth->accessTokenFor($seller);
            $payment = $gateway->createPayment(
                $order,
                $brickData,
                $webhookUrl,
                $idempotencyKey,
                $accessToken,
                $applicationFee
            );
            $paymentId = $payment['id'] ?? null;

            if (!is_scalar($paymentId)) {
                throw new RuntimeException('A API não retornou o ID do pagamento.');
            }

            $this->syncMercadoPagoPayment($payment);
            $order->refresh();

            return response()->json([
                'status' => $payment['status'] ?? 'pending',
                'status_detail' => $payment['status_detail'] ?? null,
                'redirect' => $order->status === 'pago'
                    ? route('payment.success', $order, false)
                    : route('payment.return', $order, false) . '?payment_id=' . urlencode((string) $paymentId)
                    . '&status=' . urlencode((string) ($payment['status'] ?? 'pending')),
            ]);
        } catch (RequestException | RuntimeException $exception) {
            $providerDiagnostics = $exception instanceof RequestException
                ? $this->mercadoPagoErrorDiagnostics($exception)
                : [];

            Log::error('Não foi possível criar pagamento pelo Payment Brick', [
                'order_id' => $order->id,
                'exception' => $exception::class,
                'http_status' => $exception instanceof RequestException ? $exception->response?->status() : null,
                ...$providerDiagnostics,
            ]);

            return response()->json([
                'message' => 'Não foi possível processar o pagamento. Confira seus dados e tente novamente.',
            ], 422);
        }
    }

    private function mercadoPagoErrorDiagnostics(RequestException $exception): array
    {
        $response = $exception->response;
        $body = $response?->json();

        if (!is_array($body)) {
            return [];
        }

        $diagnostics = [];
        foreach (['error', 'message'] as $field) {
            if (is_string($body[$field] ?? null) && $body[$field] !== '') {
                $diagnostics['provider_' . $field] = substr($body[$field], 0, 200);
            }
        }

        $causeCodes = collect($body['cause'] ?? [])
            ->filter(fn ($cause): bool => is_array($cause) && is_scalar($cause['code'] ?? null))
            ->map(fn (array $cause): string => substr((string) $cause['code'], 0, 50))
            ->values()
            ->all();

        if ($causeCodes !== []) {
            $diagnostics['provider_cause_codes'] = $causeCodes;
        }

        return $diagnostics;
    }

    public function mercadoPagoReturn(
        Request $request,
        Order $order,
        MercadoPagoGateway $gateway,
        MercadoPagoOAuthService $oauth
    )
    {
        $this->ensureSandboxPaymentIsAvailable();
        abort_unless($order->user_id === Auth::id(), 403);

        $paymentId = $request->query('payment_id') ?? $request->query('collection_id');
        $paymentLookupFailed = false;

        if (is_string($paymentId) && ctype_digit($paymentId)) {
            try {
                $seller = $this->sellerForOrder($order);
                $accessToken = $oauth->accessTokenFor($seller);
                $this->syncMercadoPagoPayment($gateway->getPayment($paymentId, $accessToken));
            } catch (RequestException | RuntimeException $exception) {
                $paymentLookupFailed = true;
                Log::warning('Não foi possível consultar o pagamento no retorno do Mercado Pago', [
                    'order_id' => $order->id,
                    'payment_id' => $paymentId,
                    'http_status' => $exception instanceof RequestException
                        ? $exception->response?->status()
                        : null,
                ]);
            }
        }

        $order->refresh();

        if ($order->status === 'pago') {
            return redirect()->to(route('payment.success', $order, false));
        }

        $paymentStatus = (string) ($request->query('status') ?? $request->query('collection_status'));
        $isRejected = in_array($paymentStatus, ['rejected', 'cancelled', 'refunded'], true);
        $isPending = $paymentLookupFailed || !$isRejected;
        $message = $paymentLookupFailed
            ? 'Não foi possível confirmar o pagamento agora. Aguarde alguns instantes e confira novamente.'
            : ($isPending
                ? 'O Mercado Pago ainda está processando este pagamento.'
                : 'O pagamento não foi aprovado pelo Mercado Pago.');

        return response()->view($isPending ? 'payment.pending' : 'payment.othe', [
            'order' => $order,
            'statusCode' => $isPending ? 'CONT' : 'OTHE',
            'message' => $message,
        ]);
    }

    public function mercadoPagoWebhook(
        Request $request,
        MercadoPagoGateway $gateway,
        MercadoPagoOAuthService $oauth
    )
    {
        $this->ensureSandboxPaymentIsAvailable();

        $eventType = $request->input('type') ?? $request->query('topic');
        $paymentId = $request->input('data.id')
            ?? $request->query('data.id')
            ?? $request->query('data_id');

        if ($eventType !== 'payment' || !is_scalar($paymentId) || (string) $paymentId === '') {
            return response()->json(['received' => true]);
        }

        if (!$this->hasValidMercadoPagoSignature($request, (string) $paymentId)) {
            Log::warning('Assinatura de webhook do Mercado Pago inválida');

            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        try {
            $order = Order::query()
                ->where('payment_reference', (string) $paymentId)
                ->first();

            if (!$order) {
                Log::warning('Webhook recebido antes de associar o pagamento ao pedido local', [
                    'payment_id' => (string) $paymentId,
                ]);

                return response()->json(['message' => 'Payment is not associated with an order yet.'], 503);
            }

            $seller = $this->sellerForOrder($order);
            $accessToken = $oauth->accessTokenFor($seller);
            $this->syncMercadoPagoPayment($gateway->getPayment((string) $paymentId, $accessToken));
        } catch (Throwable $exception) {
            Log::error('Falha ao processar webhook do Mercado Pago', [
                'payment_id' => (string) $paymentId,
                'exception' => $exception::class,
                'http_status' => $exception instanceof RequestException ? $exception->response?->status() : null,
            ]);

            return response()->json(['message' => 'Payment notification could not be processed.'], 500);
        }

        return response()->json(['received' => true]);
    }

    private function ensureSandboxPaymentIsAvailable(): void
    {
        abort_unless(app()->environment(['local', 'testing']), 404);
        abort_unless(config('services.mercado_pago.mode') === 'sandbox', 404);
    }

    private function hasValidMercadoPagoSignature(Request $request, string $paymentId): bool
    {
        $secret = (string) config('services.mercado_pago.webhook_secret');
        $signatureHeader = (string) $request->header('x-signature');
        $requestId = (string) $request->header('x-request-id');
        $signatureParts = [];

        foreach (explode(',', $signatureHeader) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, null);
            if ($value !== null) {
                $signatureParts[$key] = $value;
            }
        }

        if ($secret === '' || $requestId === '' || empty($signatureParts['ts']) || empty($signatureParts['v1'])) {
            return false;
        }

        $manifest = 'id:' . strtolower($paymentId)
            . ';request-id:' . $requestId
            . ';ts:' . $signatureParts['ts']
            . ';';
        $expectedSignature = hash_hmac('sha256', $manifest, $secret);

        return hash_equals($expectedSignature, $signatureParts['v1']);
    }

    private function syncMercadoPagoPayment(array $payment): ?Order
    {
        $orderId = $payment['external_reference'] ?? null;
        $paymentId = $payment['id'] ?? null;
        $amount = $payment['transaction_amount'] ?? null;

        if (!is_scalar($orderId) || !ctype_digit((string) $orderId) || !is_scalar($paymentId)) {
            return null;
        }

        $order = Order::query()->find((int) $orderId);

        if (
            !$order
            || ($payment['currency_id'] ?? null) !== 'BRL'
            || !is_numeric($amount)
            || abs((float) $amount - (float) $order->total_amount) > 0.01
        ) {
            Log::warning('Pagamento do Mercado Pago não corresponde ao pedido local', [
                'order_id' => (string) $orderId,
                'payment_id' => (string) $paymentId,
            ]);

            return null;
        }

        if (($payment['status'] ?? null) === 'refunded') {
            $order->update([
                'payment_reference' => (string) $paymentId,
                'refund_status' => 'refunded',
                'refunded_at' => now(),
            ]);

            return $order;
        }

        if (($payment['status'] ?? null) !== 'approved') {
            if ($order->status !== 'pago') {
                $order->update(['payment_reference' => (string) $paymentId]);
            }

            return $order;
        }

        $transitionedToPaid = false;

        $updatedOrder = DB::transaction(function () use ($order, $paymentId, &$transitionedToPaid): Order {
            $lockedOrder = Order::query()
                ->with('items')
                ->lockForUpdate()
                ->findOrFail($order->id);

            if ($lockedOrder->status === 'pago') {
                return $lockedOrder;
            }

            $transitionedToPaid = $lockedOrder->status === 'nao_pago';

            $quantitiesByProduct = $lockedOrder->items
                ->whereNotNull('product_id')
                ->groupBy('product_id')
                ->map(fn($items) => (int) $items->sum('quantity'));

            $products = Product::query()
                ->whereIn('id', $quantitiesByProduct->keys()->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $hasSufficientStock = true;
            foreach ($quantitiesByProduct as $productId => $quantity) {
                $product = $products->get((int) $productId);
                if (!$product || (int) $product->stock < $quantity) {
                    $hasSufficientStock = false;
                    break;
                }
            }

            if ($hasSufficientStock) {
                foreach ($quantitiesByProduct as $productId => $quantity) {
                    $products->get((int) $productId)->decrement('stock', $quantity);
                }
            } else {
                Log::critical('Pagamento aprovado sem estoque suficiente para separação', [
                    'order_id' => $lockedOrder->id,
                    'payment_id' => (string) $paymentId,
                ]);
            }

            $lockedOrder->update([
                'status' => 'pago',
                'payment_reference' => (string) $paymentId,
            ]);

            return $lockedOrder;
        });

        if ($transitionedToPaid) {
            $this->queueOrderPaidWhatsAppMessages($updatedOrder);
        }

        return $updatedOrder;
    }

    private function queueOrderPaidWhatsAppMessages(Order $order): void
    {
        $recipientIds = $order->items()
            ->whereNotNull('seller_id')
            ->pluck('seller_id')
            ->push($order->user_id)
            ->unique()
            ->values();

        foreach ($recipientIds as $recipientId) {
            SendOrderPaidWhatsAppMessage::dispatch($order->id, (int) $recipientId)
                ->afterCommit();
        }
    }

    private function sellerForOrder(Order $order): Seller
    {
        $sellerIds = $order->items()
            ->select('seller_id')
            ->distinct()
            ->pluck('seller_id');

        if ($sellerIds->count() !== 1 || !$sellerIds->first()) {
            throw ValidationException::withMessages([
                'payment' => 'O pedido deve pertencer a um único vendedor para processar o pagamento.',
            ]);
        }

        $seller = Seller::query()
            ->where('user_id', (int) $sellerIds->first())
            ->first();

        if (!$seller) {
            throw ValidationException::withMessages([
                'payment' => 'Não foi encontrada a conta de vendedor associada ao pedido.',
            ]);
        }

        return $seller;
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
            $transitionedToPaid = false;

            $result = DB::transaction(function () use ($order, $statusCode, $scenario, &$transitionedToPaid): array {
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
                        'redirect' => route('payment.success', $lockedOrder, false),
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
                        'redirect' => route('payment.result', [$lockedOrder, $statusCode], false),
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
                    ->map(fn($items) => (int) $items->sum('quantity'));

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

                $transitionedToPaid = $lockedOrder->status === 'nao_pago';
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
                    'redirect' => route('payment.success', $lockedOrder, false),
                ];
            });

            if ($transitionedToPaid) {
                $this->queueOrderPaidWhatsAppMessages($order->fresh());
            }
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

    public function simulationResult(Order $order, string $statusCode)
    {
        abort_unless(app()->environment(['local', 'testing']), 404);
        abort_unless($order->user_id === Auth::id(), 403);
        abort_unless(isset(self::TEST_PAYMENT_STATUSES[$statusCode]) && $statusCode !== 'APRO', 404);

        if ($order->status === 'pago') {
            return redirect()->to(route('payment.success', $order, false));
        }

        $scenario = self::TEST_PAYMENT_STATUSES[$statusCode];

        return view($statusCode === 'CONT' ? 'payment.pending' : 'payment.othe', [
            'order' => $order,
            'statusCode' => $statusCode,
            'message' => $scenario['message'],
        ]);
    }

    public function success(Order $order)
    {
        abort_unless(app()->environment(['local', 'testing']), 404);
        abort_unless($order->user_id === Auth::id(), 403);

        if ($order->status !== 'pago') {
            return redirect()->to(route('payment.checkout', $order, false))
                ->with('error', 'Confirme a simulação local para concluir este pedido.');
        }

        return view('payment.success', ['order' => $order]);
    }
}
