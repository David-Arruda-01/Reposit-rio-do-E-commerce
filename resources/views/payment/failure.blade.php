<x-guest-layout>

    <div class="max-w-3xl mx-auto py-12">

        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-8">

            <h1 class="text-2xl font-bold text-red-600">
                Pagamento não aprovado
            </h1>

            <p class="mt-4">
                O pagamento não foi concluído.
            </p>

            @if($orderId)
            <p class="mt-2">
                Pedido: #{{ $orderId }}
            </p>
            @endif

        </div>

    </div>

</x-guest-layout>