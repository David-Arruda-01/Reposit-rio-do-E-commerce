<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Seu Carrinho de Compras') }}
        </h2>
    </x-slot>

    <div class="py-12" x-data="{ openCheckoutModal: false, paymentMethod: 'pix' }">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if(session('success'))
            <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-md">
                {{ session('success') }}
            </div>
            @endif

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                @if($cartItems->isEmpty())
                <div class="text-center py-8 text-gray-500 dark:text-gray-400">
                    Seu carrinho está vazio no momento.
                    <div class="mt-4">
                        <a
                            href="{{ route('mercadopago.checkout', $order->id) }}"
                            class="px-6 py-3 bg-blue-600 text-white rounded-lg">

                            Pagar com Mercado Pago

                        </a>

                    </div>
                </div>
                @else
                <div class="space-y-6">
                    @foreach($cartItems as $item)
                    @php
                    $realItem = $item->itemable ?? $item->product;
                    @endphp
                    <div class="flex flex-col sm:flex-row items-center justify-between border-b border-gray-200 dark:border-gray-700 pb-4 gap-4">

                        <!-- Foto + Info -->
                        <div class="flex items-center gap-4 w-full sm:w-1/2">
                            @if($realItem->image)
                            <img src="{{ asset('storage/' . $realItem->image) }}" class="w-16 h-20 object-cover rounded shadow">
                            @else
                            <div class="w-16 h-20 bg-gray-200 dark:bg-gray-700 rounded flex items-center justify-center text-xs text-gray-400">Sem Foto</div>
                            @endif

                            <div>
                                <span class="text-[10px] uppercase font-bold px-1.5 py-0.5 rounded {{ $realItem instanceof \App\Models\Service ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800' }}">
                                    {{ $realItem instanceof \App\Models\Service ? 'Serviço' : 'Produto' }}
                                </span>
                                <h4 class="font-bold text-gray-800 dark:text-gray-100 text-base mt-1">{{ $realItem->name }}</h4>

                                <!-- Bloco de Informações do Vendedor (Telefone + Endereço) -->
                                @if($realItem->seller)
                                <div class="mt-2 text-xs text-gray-600 dark:text-gray-300 bg-gray-50 dark:bg-gray-700/50 p-2.5 rounded border border-gray-200 dark:border-gray-600 space-y-1">
                                    <div class="font-semibold text-xl text-gray-800 leading-tight">
                                        👤 Vendedor: {{ $realItem->seller->name }}
                                    </div>
                                    <div class="font-semibold text-xl text-gray-800 leading-tight">
                                        📧 gmail: {{ $realItem->seller->user->email ?? 'Não informado' }}
                                    </div>
                                    <div class="font-semibold text-xl text-gray-800 leading-tight">
                                        📞 telefone: {{ $realItem->seller->user->phone ?? $realItem->seller->user->telefone ?? 'Não informado' }}
                                    </div>
                                    <div class="font-semibold text-xl text-gray-800 leading-tight">
                                        📍 {{ $realItem->seller->user->address ?? $realItem->seller->user->endereco ?? 'Não informado' }}
                                    </div>
                                </div>
                                @endif
                            </div>
                        </div>

                        <!-- Controles e Preço -->
                        <div class="flex items-center justify-between w-full sm:w-1/2 gap-4">

                            <!-- Quantidade -->
                            <div>
                                @if(!($realItem instanceof \App\Models\Service))
                                <form action="{{ route('cart.update', $item) }}" method="POST" class="flex items-center gap-1">
                                    @csrf
                                    @method('PATCH')
                                    <input type="number" name="quantity" value="{{ $item->quantity }}" min="1" class="w-16 text-center border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md text-sm p-1">
                                    <button type="submit" class="text-xs text-indigo-600 hover:underline">OK</button>
                                </form>
                                @else
                                <span class="text-xs text-gray-400 font-semibold">Qtd: 1 (Ajustável no orçamento)</span>
                                @endif
                            </div>

                            <!-- Preço Unitário e Subtotal -->
                            <div class="text-right">
                                @php
                                $unitPrice = $realItem->has_active_coupon ? $realItem->final_price : $realItem->price;
                                @endphp
                                <div class="text-xs text-gray-400">R$ {{ number_format($unitPrice, 2, ',', '.') }} un.</div>
                                <div class="text-base font-bold text-green-600">
                                    R$ {{ number_format($unitPrice * $item->quantity, 2, ',', '.') }}
                                </div>
                            </div>

                            <!-- Remover -->
                            <form action="{{ route('cart.remove', $item) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-500 hover:text-red-700 text-sm font-bold p-1">
                                    🗑️
                                </button>
                            </form>
                        </div>

                    </div>
                    @endforeach

                    <!-- Rodapé com Total e Botão de Checkout -->
                    <div class="flex flex-col sm:flex-row justify-between items-center pt-6 bg-gray-50 dark:bg-gray-700/30 p-4 rounded-lg">
                        <div>
                            <span class="text-sm text-gray-500 dark:text-gray-400">Total do Pedido:</span>
                            <div class="text-2xl font-bold text-green-600">R$ {{ number_format($total, 2, ',', '.') }}</div>
                        </div>

                        <button @click="openCheckoutModal = true" class="mt-4 sm:mt-0 px-6 py-3 bg-green-600 text-black rounded-lg font-bold hover:bg-green-700 transition shadow-lg">
                            Finalizar Compra
                        </button>
                    </div>
                </div>
                @endif


                @include('modals.checkout')
            </div>
</x-app-layout>