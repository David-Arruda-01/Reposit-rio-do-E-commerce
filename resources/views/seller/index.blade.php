<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Painel do Vendedor - Meus Produtos') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if (session('success'))
            <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-md">
                {{ session('success') }}
            </div>
            @endif

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">

                <!-- Cabeçalho com o botão fixo no canto superior direito -->
                <div class="flex justify-between items-center mb-6 pb-4 border-b border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-bold text-gray-800 dark:text-gray-200">Seus Anúncios</h3>
                    <a href="{{ route('seller.create') }}" class="px-4 py-2 bg-indigo-600 text-white rounded-md text-xs font-bold uppercase hover:bg-indigo-700 transition">
                        + Cadastrar Produto
                    </a>
                </div>

                <!-- Tabela de Produtos -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm table-fixed">
                        <thead class="bg-gray-100 dark:bg-gray-700/60 text-gray-700 dark:text-gray-200 uppercase text-xs">
                            <tr>
                                <th class="p-3 w-1/5">Item</th>
                                <th class="p-3 w-1/5">Tipo</th>
                                <th class="p-3 w-1/5">Preço</th>
                                <th class="p-3 w-1/5">Status / Cupom</th>
                                <th class="p-3 w-1/5">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700 text-gray-600 dark:text-gray-300">
                            @forelse ($myProducts as $item)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">

                                <!-- Coluna 1: Item (Imagem 3x4 + Texto) -->
                                <td class="p-3">
                                    <div class="flex items-center gap-3">
                                        @if ($item->image)
                                        <img src="{{ asset('storage/' . $item->image) }}" class="w-10 h-14 object-cover rounded shadow-sm shrink-0">
                                        @else
                                        <div class="w-10 h-14 bg-gray-200 dark:bg-gray-600 rounded flex items-center justify-center text-[10px] text-gray-500 shrink-0 text-center leading-tight">Sem Foto</div>
                                        @endif
                                        <div class="overflow-hidden">
                                            <div class="font-bold text-gray-900 dark:text-gray-100 truncate">{{ $item->name }}</div>
                                            <div class="text-xs text-gray-500 truncate">{{ $item->description }}</div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Coluna 2: Tipo -->
                                <td class="p-3 font-semibold">
                                    @if($item->type === 'product')
                                    <span class="px-2 py-1 bg-blue-100 text-blue-800 dark:bg-blue-900/50 dark:text-blue-300 rounded text-xs">Produto</span>
                                    @else
                                    <span class="px-2 py-1 bg-purple-100 text-purple-800 dark:bg-purple-900/50 dark:text-purple-300 rounded text-xs">Serviço</span>
                                    @endif
                                </td>

                                <!-- Coluna 3: Preço e Desconto -->
                                <td class="p-3 font-bold">
                                    @if ($item->status_coupon === 'Y' && $item->value_discount > 0)
                                    <div>
                                        <span class="text-xs text-gray-400 line-through block">R$ {{ number_format($item->price, 2, ',', '.') }}</span>
                                        <span class="text-green-600 dark:text-green-400">R$ {{ number_format($item->price - $item->value_discount, 2, ',', '.') }}</span>
                                    </div>
                                    @else
                                    <span class="text-green-600 dark:text-green-400">R$ {{ number_format($item->price, 2, ',', '.') }}</span>
                                    @endif
                                </td>

                                <!-- Coluna 4: Status e Cupom de Desconto -->
                                <td class="p-3 space-y-1">
                                    <!-- Status Destaque -->
                                    <div>
                                        @if ($item->is_featured)
                                        <span class="px-2 py-0.5 bg-yellow-400 text-gray-900 font-bold rounded text-[11px] inline-block">★ Destaque</span>
                                        @else
                                        <span class="text-xs text-gray-400">Padrão</span>
                                        @endif
                                    </div>

                                    <!-- Indicador de Cupom -->
                                    @if ($item->status_coupon === 'Y')
                                    <div class="pt-1">
                                        <span class="px-2 py-1 bg-indigo-100 text-indigo-800 dark:bg-indigo-900/60 dark:text-indigo-300 font-semibold rounded text-[11px] inline-flex flex-col items-start border border-indigo-300/40 leading-tight">
                                            <span>🏷️ {{ $item->cupom_description ?? 'CUPOM' }}</span>
                                            <span class="text-[10px] text-indigo-600 dark:text-indigo-400 font-bold">
                                                (-R$ {{ number_format($item->value_discount, 2, ',', '.') }})
                                            </span>
                                        </span>
                                    </div>
                                    @endif
                                </td>

                                <!-- Coluna 5: Ações -->
                                <td class="p-3 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('seller.edit', $item) }}"
                                            class="inline-flex items-center justify-center px-3 py-1.5 bg-blue-600 text-white rounded-md text-xs font-semibold uppercase hover:bg-blue-700 transition shrink-0">
                                            Editar
                                        </a>

                                        <form action="{{ route('seller.destroy', $item) }}" method="POST" class="inline-flex"
                                            onsubmit="return confirm('Tem certeza que deseja excluir este produto/serviço?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="inline-flex items-center justify-center px-3 py-1.5 bg-red-600 text-white rounded-md text-xs font-semibold uppercase hover:bg-red-700 transition shrink-0">
                                                Excluir
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="p-6 text-center text-gray-500">
                                    Você ainda não cadastrou nenhum produto ou serviço.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>
</x-app-layout>