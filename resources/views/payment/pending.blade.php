<x-guest-layout>
    <div class="w-full max-w-2xl px-4 py-10 sm:px-6">
        <div class="rounded-lg bg-white p-8 text-center shadow sm:p-10">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-amber-100 text-3xl font-bold text-amber-700">
                …
            </div>
            <h1 class="mt-6 text-2xl font-bold text-gray-900">Pagamento pendente</h1>
            <p class="mt-3 text-gray-600">{{ $message }}</p>

            <div class="mt-6 space-y-2 text-sm text-gray-500">
                <p>Código do resultado: <span class="font-semibold text-gray-800">{{ $statusCode }}</span></p>
                <p>Pedido: <span class="font-semibold text-gray-800">#{{ $order->id }}</span></p>
                <p>O pedido continua não pago.</p>
            </div>

            <a href="{{ route('payment.checkout', ['order' => $order], false) }}" class="mt-8 inline-flex items-center justify-center rounded-md bg-indigo-600 px-6 py-3 text-sm font-semibold uppercase tracking-wide text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                Voltar ao pedido
            </a>
        </div>
    </div>
</x-guest-layout>