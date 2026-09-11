<x-app-layout>
    @php
        $publicUrl = rtrim(config('app.url'), '/');
        $brickConfig = [
            'publicKey' => $publicKey,
            'amount' => round((float) $order->total_amount, 2),
            'payerEmail' => $order->user->email,
            'paymentUrl' => route('mercadopago.brick.payment', $order),
            'successUrl' => $publicUrl . route('mercadopago.success', [], false),
            'pendingUrl' => $publicUrl . route('mercadopago.pending', [], false),
            'failureUrl' => $publicUrl . route('mercadopago.failure', [], false),
            'orderReference' => 'ORDER-' . $order->id,
        ];
    @endphp

    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="rounded-lg bg-white p-6 shadow sm:p-8">
            <h1 class="text-2xl font-bold text-gray-900">Pagamento do pedido #{{ $order->id }}</h1>
            <p class="mt-2 text-gray-600">Total: R$ {{ number_format((float) $order->total_amount, 2, ',', '.') }}</p>

            <div
                id="paymentBrick_container"
                class="mt-8"
                data-config="{{ json_encode($brickConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
            ></div>
            <p id="paymentBrick_error" class="mt-4 hidden text-sm text-red-600"></p>
        </div>
    </div>

    @vite('resources/js/mercadopago-brick.js')
</x-app-layout>
