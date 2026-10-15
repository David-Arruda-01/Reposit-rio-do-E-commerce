<x-app-layout>

    <x-slot name="header">

        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Minhas Entregas / Vendas') }}
        </h2>

    </x-slot>


    <div class="py-12">

        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">


            {{-- ========================================================= --}}
            {{-- MENSAGEM DE SUCESSO --}}
            {{-- ========================================================= --}}

            @if(session('success'))

                <div class="p-4 bg-green-100 border border-green-400 text-green-700 rounded-md text-sm">

                    {{ session('success') }}

                </div>

            @endif
            @if(session('error'))
                <div class="rounded-md border border-red-400 bg-red-100 p-4 text-sm text-red-700">
                    {{ session('error') }}
                </div>
            @endif
            @if(session('status'))
                <div class="rounded-md border border-blue-300 bg-blue-50 p-4 text-sm text-blue-800">
                    {{ session('status') }}
                </div>
            @endif


            {{-- ========================================================= --}}
            {{-- CABEÇALHO / TOTAL DE VENDAS --}}
            {{-- ========================================================= --}}

            @if($deliveries->total() > 0)

                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg px-6 py-4 border border-gray-200 dark:border-gray-700">

                    <div class="flex flex-wrap justify-between items-center gap-3">

                        <div>

                            <h3 class="font-bold text-gray-800 dark:text-gray-200">
                                Vendas para Entrega
                            </h3>

                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                Gerencie os produtos e serviços vendidos.
                            </p>

                        </div>


                        <span class="px-3 py-1 bg-indigo-100 text-indigo-800 dark:bg-indigo-900/50 dark:text-indigo-300 rounded-full text-xs font-bold">

                            {{ $deliveries->total() }}

                            {{ $deliveries->total() === 1 ? 'venda' : 'vendas' }}

                        </span>

                    </div>

                </div>

            @endif


            {{-- ========================================================= --}}
            {{-- NENHUMA VENDA --}}
            {{-- ========================================================= --}}

            @if($deliveries->isEmpty())

                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-8 text-center text-gray-500 dark:text-gray-400">

                    <p class="text-base">
                        Você ainda não possui pedidos para entregar.
                    </p>

                </div>


            {{-- ========================================================= --}}
            {{-- LISTA DE ENTREGAS --}}
            {{-- ========================================================= --}}

            @else

                <div class="space-y-6">


                    @foreach($deliveries as $delivery)

                        @php

                            /*
                            |--------------------------------------------------------------------------
                            | Identifica se o item é Produto ou Serviço
                            |--------------------------------------------------------------------------
                            */

                            $realItem = $delivery->itemable ?? $delivery->product;
                            $itemImages = $realItem
                                ? array_values(array_filter($realItem->images ?: [$realItem->image]))
                                : [];
                            $paymentIsPaid = $delivery->payment_is_paid;
                            $paymentIsUnpaid = $delivery->payment_is_unpaid;
                            $firstOrderDelivery = $deliveries->getCollection()
                                ->where('order_id', $delivery->order_id)
                                ->first();

                        @endphp

                        {{-- ================================================= --}}
                        {{-- CARD DA VENDA --}}
                        {{-- ================================================= --}}

                        <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 border border-gray-200 dark:border-gray-700">


                            <div
                                role="status"
                                class="mb-4 rounded-lg border p-3 text-sm {{ $paymentIsPaid ? 'border-green-200 bg-green-50 text-green-800 dark:border-green-800 dark:bg-green-900/20 dark:text-green-200' : ($paymentIsUnpaid ? 'border-red-300 bg-red-50 text-red-900 dark:border-red-700 dark:bg-red-900/20 dark:text-red-200' : 'border-gray-200 bg-gray-50 text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300') }}"
                            >
                                <span class="font-semibold">Pagamento do pedido{{ $delivery->order ? ' #' . $delivery->order->id : '' }}:</span>
                                <span class="font-bold">
                                    {{ $paymentIsPaid ? 'Pago' : ($paymentIsUnpaid ? 'Não pago' : 'Status indisponível') }}
                                </span>
                                <span class="ml-1">
                                    {{ $paymentIsPaid ? 'O pagamento foi confirmado.' : ($paymentIsUnpaid ? 'O pagamento ainda não foi confirmado.' : '') }}
                                </span>
                            </div>

                            @if($paymentIsPaid && $delivery->order)
                                <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-md bg-gray-50 p-3 text-sm dark:bg-gray-700/40">
                                    <span class="text-gray-700 dark:text-gray-200">
                                        @if($delivery->order->refund_status === 'refunded')
                                            Estorno confirmado
                                            @if($delivery->order->refund_reference)
                                                ({{ $delivery->order->refund_reference }})
                                            @endif
                                        @elseif($delivery->order->refund_status === 'pending')
                                            Estorno pendente de confirmação
                                        @elseif($delivery->order->refund_status === 'rejected')
                                            Estorno recusado pelo Mercado Pago
                                        @else
                                            O pedido pode receber estorno integral.
                                        @endif
                                    </span>
                                    @if(
                                        $firstOrderDelivery?->id === $delivery->id
                                        &&
                                        $delivery->order->refund_status !== 'refunded'
                                        && is_string($delivery->order->payment_reference)
                                        && ctype_digit($delivery->order->payment_reference)
                                    )
                                        <form
                                            action="{{ route('seller.orders.refund', $delivery->order) }}"
                                            method="POST"
                                            onsubmit="return confirm('Confirma o estorno integral deste pedido pelo Mercado Pago?')"
                                        >
                                            @csrf
                                            <button
                                                type="submit"
                                                class="rounded-md bg-red-600 px-4 py-2 text-xs font-bold text-white transition hover:bg-red-700"
                                            >
                                                {{ $delivery->order->refund_status === 'pending' ? 'Consultar estorno' : 'Estornar pedido' }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endif


                            <div class="flex flex-col lg:flex-row justify-between gap-6">


                                {{-- ================================================= --}}
                                {{-- PRODUTO / SERVIÇO VENDIDO --}}
                                {{-- ================================================= --}}

                                <div class="flex items-center gap-3 w-full lg:w-1/3">


                                    {{-- Imagem --}}

                                    @if($itemImages)
                                        <div class="flex w-24 shrink-0 gap-2 overflow-x-auto" aria-label="Imagens do item vendido">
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


                                    {{-- Informações do item --}}

                                    <div class="min-w-0 overflow-hidden">

                                        {{-- Tipo do item --}}

                                        <span
                                            class="text-[10px] uppercase font-bold px-2 py-0.5 rounded
                                            {{ $realItem instanceof \App\Models\Service
                                                ? 'bg-purple-100 text-purple-800'
                                                : 'bg-blue-100 text-blue-800' }}"
                                        >

                                            {{ $realItem instanceof \App\Models\Service
                                                ? 'Serviço Solicitado'
                                                : 'Produto Vendido' }}

                                        </span>


                                        {{-- Nome --}}

                                        <h3 class="font-bold text-gray-800 dark:text-gray-100 mt-1">

                                            {{ $realItem->name ?? 'Item Desconhecido' }}

                                        </h3>


                                        {{-- Quantidade e valor unitário --}}

                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">

                                            Qtd:
                                            {{ $delivery->quantity }}

                                            |

                                            Valor Un:
                                            R$
                                            {{ number_format(
                                                $delivery->unit_price,
                                                2,
                                                ',',
                                                '.'
                                            ) }}

                                        </p>


                                        {{-- Valor total --}}

                                        <p class="text-xs font-bold text-green-600 dark:text-green-400 mt-0.5">

                                            Total:

                                            R$
                                            {{ number_format(
                                                $delivery->quantity * $delivery->unit_price,
                                                2,
                                                ',',
                                                '.'
                                            ) }}

                                        </p>


                                        {{-- Número do pedido --}}

                                        @if($delivery->order)

                                            <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-2">

                                                Pedido #{{ $delivery->order->id }}

                                            </p>

                                        @endif

                                    </div>

                                </div>


                                {{-- ================================================= --}}
                                {{-- DADOS DO CLIENTE --}}
                                {{-- ================================================= --}}

                                <div class="w-full lg:w-1/3 bg-blue-50/50 dark:bg-gray-700/60 p-3.5 rounded-lg border border-blue-100 dark:border-gray-600 space-y-1 text-xs">


                                    <div class="font-semibold text-blue-900 dark:text-blue-300">

                                        👤 Dados do Cliente (Comprador):

                                    </div>


                                    {{-- Nome --}}

                                    <div class="text-gray-800 dark:text-gray-200 font-bold">

                                        {{ $delivery->order->user->name ?? 'Cliente Não Encontrado' }}

                                    </div>


                                    {{-- E-mail --}}

                                    <div class="text-gray-600 dark:text-gray-300">

                                        📧

                                        {{ $delivery->order->user->email ?? 'N/A' }}

                                    </div>


                                    {{-- Telefone --}}

                                    <div class="text-gray-600 dark:text-gray-300">

                                        📞

                                        {{ $delivery->order->user->phone
                                            ?? $delivery->order->user->telefone
                                            ?? 'N/A' }}

                                    </div>


                                    {{-- Endereço --}}

                                    <div class="text-gray-600 dark:text-gray-300">

                                        📍

                                        {{ $delivery->order->user->address
                                            ?? $delivery->order->user->endereco
                                            ?? 'N/A' }}

                                    </div>

                                    @if($delivery->order)
                                        <x-whatsapp-chat-link
                                            :phone="$delivery->order->user?->phone"
                                            :message="'Olá! Estou entrando em contato sobre o pedido #' . $delivery->order->id . '.'"
                                            label="Conversar com o comprador"
                                        />
                                    @endif

                                </div>


                                {{-- ================================================= --}}
                                {{-- STATUS E PREVISÃO --}}
                                {{-- ================================================= --}}

                                <div class="w-full lg:w-1/3 bg-gray-50 dark:bg-gray-700/40 p-3.5 rounded-lg border border-gray-200 dark:border-gray-600 text-xs">


                                    <form
                                        action="{{ route('deliveries.updateStatus', $delivery) }}"
                                        method="POST"
                                        class="space-y-3"
                                    >

                                        @csrf

                                        @method('PATCH')


                                        {{-- ========================================= --}}
                                        {{-- STATUS --}}
                                        {{-- ========================================= --}}

                                        <div>

                                            <label
                                                class="block font-semibold text-gray-700 dark:text-gray-300 mb-1"
                                            >
                                                Status do Despacho:
                                            </label>


                                            <select
                                                name="status_delivery"
                                                class="w-full border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 rounded text-xs p-1.5"
                                            >

                                                <option
                                                    value="processing"
                                                    {{ $delivery->status_delivery === 'processing' ? 'selected' : '' }}
                                                >
                                                    Em Preparação / Processando
                                                </option>


                                                <option
                                                    value="shipped"
                                                    {{ $delivery->status_delivery === 'shipped' ? 'selected' : '' }}
                                                >
                                                    Despachado / Em Trânsito
                                                </option>


                                                <option
                                                    value="delivered"
                                                    {{ $delivery->status_delivery === 'delivered' ? 'selected' : '' }}
                                                >
                                                    Entregue
                                                </option>


                                                <option
                                                    value="cancelled"
                                                    {{ $delivery->status_delivery === 'cancelled' ? 'selected' : '' }}
                                                >
                                                    Cancelado
                                                </option>

                                            </select>

                                        </div>


                                        {{-- ========================================= --}}
                                        {{-- PREVISÃO DE ENTREGA --}}
                                        {{-- ========================================= --}}

                                        <div>

                                            <label
                                                class="block font-semibold text-gray-700 dark:text-gray-300 mb-1"
                                            >
                                                Previsão de Entrega:
                                            </label>


                                            <input
                                                type="date"
                                                name="estimated_delivery_at"
                                                value="{{ optional($delivery->estimated_delivery_at)->format('Y-m-d') }}"
                                                class="w-full border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 rounded text-xs p-1.5"
                                            >

                                        </div>


                                        {{-- ========================================= --}}
                                        {{-- BOTÃO --}}
                                        {{-- ========================================= --}}

                                        <button
                                            type="submit"
                                            class="w-full py-2 bg-indigo-600 text-white rounded font-bold hover:bg-indigo-700 transition text-xs"
                                        >

                                            Atualizar Entrega

                                        </button>


                                    </form>

                                </div>


                            </div>


                        </div>


                    @endforeach


                </div>


                {{-- ========================================================= --}}
                {{-- PAGINAÇÃO --}}
                {{-- ========================================================= --}}

                <div class="mt-6">

                    {{ $deliveries->appends(
                        request()->except('deliveries_page')
                    )->links() }}

                </div>


            @endif


        </div>

    </div>

</x-app-layout>
