<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Minhas Entregas / Vendas') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="p-4 bg-green-100 border border-green-400 text-green-700 rounded-md text-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if($deliveries->isEmpty())
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-8 text-center text-gray-500 dark:text-gray-400">
                    Você ainda não possui pedidos para entregar.
                </div>
            @else
                <div class="space-y-6">
                    @foreach($deliveries as $delivery)
                        @php
                            $realItem = $delivery->itemable ?? $delivery->product;
                        @endphp
                        <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 border border-gray-200 dark:border-gray-700">
                            
                            <div class="flex flex-col lg:flex-row justify-between gap-6">
                                
                                <!-- Produto/Serviço Vendido -->
                                <div class="flex gap-4 w-full lg:w-1/3">
                                    @if($realItem && $realItem->image)
                                        <img src="{{ asset('storage/' . $realItem->image) }}" class="w-20 h-24 object-cover rounded shadow">
                                    @else
                                        <div class="w-20 h-24 bg-gray-200 dark:bg-gray-700 rounded flex items-center justify-center text-xs text-gray-400">Sem Foto</div>
                                    @endif

                                    <div>
                                        <span class="text-[10px] uppercase font-bold px-2 py-0.5 rounded {{ $realItem instanceof \App\Models\Service ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800' }}">
                                            {{ $realItem instanceof \App\Models\Service ? 'Serviço Solicitado' : 'Produto Vendido' }}
                                        </span>
                                        <h3 class="font-bold text-gray-800 dark:text-gray-100 mt-1">
                                            {{ $realItem->name ?? 'Item Desconhecido' }}
                                        </h3>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                            Qtd: {{ $delivery->quantity }} | Valor Un: R$ {{ number_format($delivery->unit_price, 2, ',', '.') }}
                                        </p>
                                        <p class="text-xs font-bold text-green-600 dark:text-green-400 mt-0.5">
                                            Total: R$ {{ number_format($delivery->quantity * $delivery->unit_price, 2, ',', '.') }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Dados do Cliente -->
                                <div class="w-full lg:w-1/3 bg-blue-50/50 dark:bg-gray-700/60 p-3.5 rounded-lg border border-blue-100 dark:border-gray-600 space-y-1 text-xs">
                                    <div class="font-semibold text-blue-900 dark:text-blue-300">👤 Dados do Cliente (Comprador):</div>
                                    <div class="text-gray-800 dark:text-gray-200 font-bold">
                                        {{ $delivery->order->user->name ?? 'Cliente Não Encontrado' }}
                                    </div>
                                    <div class="text-gray-600 dark:text-gray-300">
                                        📧 {{ $delivery->order->user->email ?? 'N/A' }}
                                    </div>
                                    <div class="text-gray-600 dark:text-gray-300">
                                        📞 {{ $delivery->order->user->phone ?? $delivery->order->user->telefone ?? 'N/A' }}
                                    </div>
                                    <div class="text-gray-600 dark:text-gray-300">
                                        📍 {{ $delivery->order->user->address ?? $delivery->order->user->endereco ?? 'N/A' }}
                                    </div>
                                </div>

                                <!-- Atualizar Status e Previsão de Entrega -->
                                <div class="w-full lg:w-1/3 bg-gray-50 dark:bg-gray-700/40 p-3.5 rounded-lg border border-gray-200 dark:border-gray-600 text-xs">
                                    <form action="{{ route('deliveries.updateStatus', $delivery) }}" method="POST" class="space-y-3">
                                        @csrf
                                        @method('PATCH')

                                        <div>
                                            <label class="block font-semibold text-gray-700 dark:text-gray-300 mb-1">Status do Despacho:</label>
                                            <select name="status_delivery" class="w-full border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 rounded text-xs p-1.5">
                                                <option value="processing" {{ $delivery->status_delivery === 'processing' ? 'selected' : '' }}>Em Preparação / Processando</option>
                                                <option value="shipped" {{ $delivery->status_delivery === 'shipped' ? 'selected' : '' }}>Despachado / Em Trânsito</option>
                                                <option value="delivered" {{ $delivery->status_delivery === 'delivered' ? 'selected' : '' }}>Entregue</option>
                                                <option value="cancelled" {{ $delivery->status_delivery === 'cancelled' ? 'selected' : '' }}>Cancelado</option>
                                            </select>
                                        </div>

                                        <div>
                                            <label class="block font-semibold text-gray-700 dark:text-gray-300 mb-1">Previsão de Entrega:</label>
                                            <input type="date" name="estimated_delivery_at" value="{{ optional($delivery->estimated_delivery_at)->format('Y-m-d') }}" class="w-full border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 rounded text-xs p-1.5">
                                        </div>

                                        <button type="submit" class="w-full py-2 bg-indigo-600 text-white rounded font-bold hover:bg-indigo-700 transition text-xs">
                                            Atualizar Entrega
                                        </button>
                                    </form>
                                </div>

                            </div>

                        </div>
                    @endforeach
                </div>

                <div class="mt-4">
                    {{ $deliveries->links() }}
                </div>
            @endif

        </div>
    </div>
</x-app-layout>