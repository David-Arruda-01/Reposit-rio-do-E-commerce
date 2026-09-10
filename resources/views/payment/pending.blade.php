<x-guest-layout>

    <div class="max-w-3xl mx-auto py-12">

        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-8">

            <h1 class="text-2xl font-bold">
                Pagamento pendente
            </h1>

            <p class="mt-4">
                O Mercado Pago ainda está processando seu pagamento.
            </p>

            @if($orderId)
            <p class="mt-2">
                Pedido: #{{ $orderId }}
            </p>
            @endif

        </div>

    </div>

</x-guest-layout>