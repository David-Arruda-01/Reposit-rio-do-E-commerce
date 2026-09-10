<x-guest-layout>

    <div class="max-w-3xl mx-auto py-12">

        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-8">

            <h1 class="text-2xl font-bold text-green-600">
                Pagamento aprovado!
            </h1>

            <p class="mt-4">
                Seu pagamento foi recebido pelo Mercado Pago.
            </p>

            @if($orderId)
            <p class="mt-2">
                Pedido: #{{ $orderId }}
            </p>
            @endif

            @if($paymentId)
            <p class="mt-2">
                ID do pagamento:
                {{ $paymentId }}
            </p>
            @endif

        </div>

    </div>

</x-guest-layout>