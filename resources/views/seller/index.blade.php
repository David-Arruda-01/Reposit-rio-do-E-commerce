<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Painel do Vendedor - Meus Anúncios') }}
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

                <!-- Tabela com colunas com larguras perfeitamente iguais (25% cada) -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm table-fixed">
                        <thead class="bg-gray-100 dark:bg-gray-700/60 text-gray-700 dark:text-gray-200 uppercase text-xs">
                            <tr>
                                <th class="p-3 w-1/4">Item</th>
                                <th class="p-3 w-1/4">Tipo</th>
                                <th class="p-3 w-1/4">Preço</th>
                                <th class="p-3 w-1/4">Status</th>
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

                                    <!-- Coluna 3: Preço -->
                                    <td class="p-3 font-bold text-green-600 dark:text-green-400">
                                        R$ {{ number_format($item->price, 2, ',', '.') }}
                                    </td>

                                    <!-- Coluna 4: Status -->
                                    <td class="p-3">
                                        @if ($item->is_featured)
                                            <span class="px-2 py-1 bg-yellow-400 text-gray-900 font-bold rounded text-xs">★ Destaque</span>
                                        @else
                                            <span class="text-xs text-gray-400">Padrão</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="p-6 text-center text-gray-500">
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