<x-app-layout>

    <x-slot name="header">

        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Meus Pedidos') }}
        </h2>

    </x-slot>


    <div class="py-12">

        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">


            {{-- ========================================================= --}}
            {{-- NENHUM PEDIDO --}}
            {{-- ========================================================= --}}

            @if($orders->isEmpty())

                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-8 text-center text-gray-500 dark:text-gray-400 min-h-[350px] flex flex-col items-center justify-center">

                    <p class="text-base text-gray-600 dark:text-gray-300">
                        Você ainda não fez nenhum pedido.
                    </p>

                    <div class="mt-6">

                        <a
                            href="{{ route('dashboard') }}"
                            class="px-5 py-2.5 bg-indigo-600 text-white rounded-md text-xs font-bold uppercase hover:bg-indigo-700 transition duration-150 inline-block shadow"
                        >
                            Ir para a loja
                        </a>

                    </div>

                </div>


            {{-- ========================================================= --}}
            {{-- PEDIDOS --}}
            {{-- ========================================================= --}}

            @else

                @foreach($orders as $order)

                    <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 border border-gray-200 dark:border-gray-700">


                        {{-- ================================================= --}}
                        {{-- CABEÇALHO DO PEDIDO --}}
                        {{-- ================================================= --}}

                        <div class="flex flex-wrap justify-between items-center border-b border-gray-200 dark:border-gray-700 pb-4 mb-4 gap-2">

                            <div>

                                <span class="text-xs text-gray-500 dark:text-gray-400">
                                    @if($order->payment_reference)
                                        Referência do pagamento: {{ $order->payment_reference }}
                                    @else
                                        Pedido nº #{{ $order->id }}
                                    @endif
                                </span>

                                <div class="text-xs text-gray-400">

                                    Realizado em:
                                    {{ $order->created_at->format('d/m/Y \à\s H:i') }}

                                </div>

                            </div>


                            <div class="text-right">

                                <span class="text-xs text-gray-500 dark:text-gray-400">
                                    Total do Pedido:
                                </span>

                                <div class="text-lg font-bold text-green-600 dark:text-green-400">

                                    R$
                                    {{ number_format(
                                        $order->total_amount,
                                        2,
                                        ',',
                                        '.'
                                    ) }}

                                </div>

                            </div>

                        </div>


                        {{-- ================================================= --}}
                        {{-- ITENS DO PEDIDO --}}
                        {{-- ================================================= --}}

                        <div class="space-y-6">

                            @foreach($order->items as $item)

                                @php
                                    $realItem = $item->itemable ?? $item->product;
                                    $itemImages = $realItem
                                        ? array_values(array_filter($realItem->images ?: [$realItem->image]))
                                        : [];
                                    $paymentIsPaid = $order->payment_is_paid;
                                    $paymentIsUnpaid = $order->payment_is_unpaid;
                                @endphp


                                <div
                                    role="status"
                                    class="mb-3 rounded-lg border p-3 text-sm {{ $paymentIsPaid ? 'border-green-200 bg-green-50 text-green-800 dark:border-green-800 dark:bg-green-900/20 dark:text-green-200' : ($paymentIsUnpaid ? 'border-red-300 bg-red-50 text-red-900 dark:border-red-700 dark:bg-red-900/20 dark:text-red-200' : 'border-gray-200 bg-gray-50 text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300') }}"
                                >
                                    <span class="font-semibold">Pagamento do pedido #{{ $order->id }}:</span>
                                    <span class="font-bold">
                                        {{ $paymentIsPaid ? 'Pago' : ($paymentIsUnpaid ? 'Não pago' : 'Status desconhecido') }}
                                    </span>
                                    <span class="ml-1">
                                        {{ $paymentIsPaid ? 'O pagamento foi confirmado.' : ($paymentIsUnpaid ? 'O pagamento ainda não foi confirmado.' : '') }}
                                    </span>
                                </div>


                                <div class="flex flex-col lg:flex-row justify-between gap-6 border-b border-gray-100 dark:border-gray-700/50 pb-6 last:border-none last:pb-0">


                                    {{-- ===================================== --}}
                                    {{-- PRODUTO / SERVIÇO --}}
                                    {{-- ===================================== --}}

                                    <div class="flex items-center gap-3 w-full lg:w-1/3">

                                        @if($itemImages)
                                            <div class="flex w-24 shrink-0 gap-2 overflow-x-auto" aria-label="Imagens do item">
                                                @foreach($itemImages as $imagePath)
                                                    <img
                                                        src="{{ asset('storage/' . $imagePath) }}"
                                                        alt="{{ ($realItem->name ?? 'Item') . ' - imagem ' . $loop->iteration }}"
                                                        class="h-14 w-10 shrink-0 rounded object-cover shadow-sm"
                                                    >
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="flex h-14 w-10 shrink-0 items-center justify-center rounded bg-gray-200 text-center text-[10px] leading-tight text-gray-500 dark:bg-gray-600">
                                                Sem Foto
                                            </div>
                                        @endif

                                        <div class="min-w-0 overflow-hidden">

                                            <span
                                                class="text-[10px] uppercase font-bold px-2 py-0.5 rounded
                                                {{ $realItem instanceof \App\Models\Service
                                                    ? 'bg-purple-100 text-purple-800'
                                                    : 'bg-blue-100 text-blue-800' }}"
                                            >

                                                {{ $realItem instanceof \App\Models\Service
                                                    ? 'Serviço'
                                                    : 'Produto' }}

                                            </span>


                                            <h3 class="font-bold text-gray-800 dark:text-gray-100 mt-1">

                                                {{ $realItem->name ?? 'Produto não disponível' }}

                                            </h3>


                                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">

                                                Qtd:
                                                {{ $item->quantity }}

                                                x

                                                R$
                                                {{ number_format(
                                                    $item->unit_price,
                                                    2,
                                                    ',',
                                                    '.'
                                                ) }}

                                            </p>

                                        </div>

                                    </div>


                                    {{-- ===================================== --}}
                                    {{-- STATUS DO ENVIO --}}
                                    {{-- ===================================== --}}

                                    <div class="w-full lg:w-1/3 bg-gray-50 dark:bg-gray-700/40 p-3 rounded-lg border border-gray-200 dark:border-gray-600 space-y-1.5 text-xs">

                                        <div class="font-semibold text-gray-700 dark:text-gray-300">

                                            🚚 Status do Envio:

                                        </div>


                                        <div>

                                            <span class="font-bold text-gray-800 dark:text-gray-200">
                                                Despachado em:
                                            </span>

                                            <span class="text-gray-600 dark:text-gray-400">

                                                {{ $item->shipped_at
                                                    ? $item->shipped_at->format('d/m/Y \à\s H:i')
                                                    : 'Aguardando despacho' }}

                                            </span>

                                        </div>


                                        <div>

                                            <span class="font-bold text-gray-800 dark:text-gray-200">
                                                Previsão de Chegada:
                                            </span>

                                            <span class="text-indigo-600 dark:text-indigo-400 font-semibold">

                                                {{ $item->estimated_delivery_at
                                                    ? $item->estimated_delivery_at->format('d/m/Y')
                                                    : 'Em definição' }}

                                            </span>

                                        </div>

                                    </div>


                                    {{-- ===================================== --}}
                                    {{-- DADOS DO VENDEDOR --}}
                                    {{-- ===================================== --}}

                                    <div class="w-full lg:w-1/3 bg-indigo-50/50 dark:bg-gray-700/60 p-3 rounded-lg border border-indigo-100 dark:border-gray-600 space-y-1 text-xs">

                                        <div class="font-semibold text-indigo-900 dark:text-indigo-300">

                                            🏪 Dados do Vendedor:

                                        </div>


                                        <div class="text-gray-800 dark:text-gray-200 font-medium">

                                            👤
                                            {{ $item->seller->name ?? 'Vendedor não informado' }}

                                        </div>


                                        <div class="text-gray-600 dark:text-gray-300">

                                            📧
                                            {{ $item->seller->email ?? 'N/A' }}

                                        </div>


                                        <div class="text-gray-600 dark:text-gray-300">

                                            📞
                                            {{ $item->seller->phone
                                                ?? $item->seller->telefone
                                                ?? 'N/A' }}

                                        </div>


                                        <div class="text-gray-600 dark:text-gray-300">

                                            📍
                                            {{ $item->seller->address
                                                ?? $item->seller->endereco
                                                ?? 'N/A' }}

                                        </div>

                                        <x-whatsapp-chat-link
                                            :phone="$item->seller?->phone"
                                            :message="'Olá! Gostaria de conversar sobre o pedido #' . $order->id . '.'"
                                            label="Conversar com o vendedor"
                                        />

                                    </div>

                                </div>

                            @endforeach

                        </div>

                    </div>

                @endforeach


                {{-- ========================================================= --}}
                {{-- PAGINAÇÃO --}}
                {{-- ========================================================= --}}

                <div class="mt-6">

                    {{ $orders->appends(
                        request()->except('orders_page')
                    )->links() }}

                </div>

            @endif

        </div>

    </div>

</x-app-layout>
