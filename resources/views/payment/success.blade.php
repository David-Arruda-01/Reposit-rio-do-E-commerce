<x-guest-layout>
    <div class="w-full max-w-2xl px-4 py-10 sm:px-6">
        <div class="rounded-lg bg-white p-8 text-center shadow sm:p-10">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-3xl text-emerald-600">
                ✓
            </div>
            <h1 class="mt-6 text-2xl font-bold text-gray-900">Simulação concluída</h1>
            <p class="mt-3 text-gray-600">
                @if (str_starts_with((string) $order->payment_reference, 'LOCAL-SIM-'))
                    O pedido foi marcado como pago localmente. Nenhum pagamento real foi realizado.
                @else
                    O pagamento foi confirmado pelo Mercado Pago.
                @endif
            </p>

            <div class="mt-6 space-y-2 text-sm text-gray-500">
                <p>Pedido: <span class="font-semibold text-gray-800">#{{ $order->id }}</span></p>
                @if($order->payment_reference)
                    <p>ID do pagamento: <span class="font-semibold text-gray-800">{{ $order->payment_reference }}</span></p>
                @endif
            </div>

            <a href="{{ route('dashboard', absolute: false) }}" class="mt-8 inline-flex items-center justify-center rounded-md bg-indigo-600 px-6 py-3 text-sm font-semibold uppercase tracking-wide text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                Voltar à dashboard
            </a>
        </div>
    </div>
</x-guest-layout>
