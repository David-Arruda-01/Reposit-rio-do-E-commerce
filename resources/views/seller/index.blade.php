<x-app-layout>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Painel do Vendedor - Meus Produtos e Serviços') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">

            {{-- Mensagem de sucesso --}}
            @if (session('success'))
                <div class="p-4 bg-green-100 border border-green-400 text-green-700 rounded-md">
                    {{ session('success') }}
                </div>
            @endif


            {{-- ========================================================= --}}
            {{-- CABEÇALHO --}}
            {{-- ========================================================= --}}

            <div class="flex justify-between items-center bg-white dark:bg-gray-800 p-6 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700">

                <div>
                    <h3 class="text-lg font-bold text-gray-800 dark:text-gray-200">
                        Seus Anúncios Cadastrados
                    </h3>

                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                        Gerencie seus produtos físicos e prestação de serviços separadamente.
                    </p>
                </div>

                <a
                    href="{{ route('seller.create') }}"
                    class="px-4 py-2 bg-indigo-600 text-white rounded-md text-xs font-bold uppercase hover:bg-indigo-700 transition shadow"
                >
                    + Cadastrar Novo Item
                </a>

            </div>


            {{-- ========================================================= --}}
            {{-- PRODUTOS --}}
            {{-- ========================================================= --}}

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 border border-gray-200 dark:border-gray-700">

                {{-- Título --}}
                <div class="flex items-center gap-2 mb-4 pb-3 border-b border-gray-200 dark:border-gray-700">

                    <h3 class="text-base font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider">
                        Meus Produtos:
                    </h3>

                    <span class="ml-2 px-2 py-0.5 bg-blue-100 text-blue-800 dark:bg-blue-900/50 dark:text-blue-300 rounded-full text-xs font-bold">
                        {{ $myProducts->total() }}
                    </span>

                </div>


                @if($myProducts->isEmpty())

                    <div class="p-6 text-center text-gray-500 dark:text-gray-400 text-sm">
                        Nenhum produto cadastrado.
                    </div>

                @else

                    <div class="overflow-x-auto">

                        <table class="w-full text-left text-sm table-fixed">

                            <thead class="bg-blue-50/50 dark:bg-gray-700/60 text-gray-700 dark:text-gray-200 uppercase text-xs">

                                <tr>

                                    <th class="p-3 w-1/4">
                                        Produto
                                    </th>

                                    <th class="p-3 w-1/5">
                                        Preço
                                    </th>

                                    <th class="p-3 w-1/4">
                                        Status / Cupom
                                    </th>

                                    <th class="p-3 w-1/4 text-right">
                                        Ações
                                    </th>

                                </tr>

                            </thead>


                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700 text-gray-600 dark:text-gray-300">

                                @foreach ($myProducts as $item)

                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">

                                        {{-- Produto --}}
                                        <td class="p-3">

                                            <div class="flex items-center gap-3">

                                                @if ($item->image)

                                                    <img
                                                        src="{{ asset('storage/' . $item->image) }}"
                                                        class="w-10 h-14 object-cover rounded shadow-sm shrink-0"
                                                    >

                                                @else

                                                    <div class="w-10 h-14 bg-gray-200 dark:bg-gray-600 rounded flex items-center justify-center text-[10px] text-gray-500 shrink-0 text-center leading-tight">
                                                        Sem Foto
                                                    </div>

                                                @endif


                                                <div class="overflow-hidden">

                                                    <div class="font-bold text-gray-900 dark:text-gray-100 truncate">
                                                        {{ $item->name }}
                                                    </div>

                                                    <div class="text-xs text-gray-500 truncate">
                                                        {{ $item->description }}
                                                    </div>

                                                </div>

                                            </div>

                                        </td>


                                        {{-- Preço --}}
                                        <td class="p-3 font-bold">

                                            @if ($item->status_coupon === 'Y' && $item->value_discount > 0)

                                                <div>

                                                    <span class="text-xs text-gray-400 line-through block">
                                                        R$ {{ number_format($item->price, 2, ',', '.') }}
                                                    </span>

                                                    <span class="text-green-600 dark:text-green-400">
                                                        R$ {{ number_format(
                                                            max(0, $item->price - $item->value_discount),
                                                            2,
                                                            ',',
                                                            '.'
                                                        ) }}
                                                    </span>

                                                </div>

                                            @else

                                                <span class="text-green-600 dark:text-green-400">
                                                    R$ {{ number_format($item->price, 2, ',', '.') }}
                                                </span>

                                            @endif

                                        </td>


                                        {{-- Status / Cupom --}}
                                        <td class="p-3 space-y-1">

                                            <div>

                                                @if ($item->is_featured)

                                                    <span class="px-2 py-0.5 bg-yellow-400 text-gray-900 font-bold rounded text-[11px] inline-block">
                                                        ★ Destaque
                                                    </span>

                                                @else

                                                    <span class="text-xs text-gray-400">
                                                        Padrão
                                                    </span>

                                                @endif

                                            </div>


                                            @if ($item->status_coupon === 'Y')

                                                <div class="pt-1">

                                                    <span class="px-2 py-1 bg-indigo-100 text-indigo-800 dark:bg-indigo-900/60 dark:text-indigo-300 font-semibold rounded text-[11px] inline-flex flex-col items-start border border-indigo-300/40 leading-tight">

                                                        <span>
                                                            🏷️ {{ $item->cupom_description ?? 'CUPOM' }}
                                                        </span>

                                                        @if ($item->value_discount > 0)

                                                            <span class="text-[10px] text-indigo-600 dark:text-indigo-400 font-bold">
                                                                (-R$ {{ number_format($item->value_discount, 2, ',', '.') }})
                                                            </span>

                                                        @endif

                                                    </span>

                                                </div>

                                            @endif

                                        </td>


                                        {{-- Ações --}}
                                        <td class="p-3 text-right">

                                            <div class="flex items-center justify-end gap-2">

                                                <a
                                                    href="{{ route('seller.product.edit', $item) }}"
                                                    class="inline-flex items-center justify-center px-3 py-1.5 bg-blue-600 text-white rounded-md text-xs font-semibold uppercase hover:bg-blue-700 transition shrink-0"
                                                >
                                                    Editar
                                                </a>


                                                <form
                                                    action="{{ route('seller.product.destroy', $item) }}"
                                                    method="POST"
                                                    class="inline-flex"
                                                    onsubmit="return confirm('Tem certeza que deseja excluir este produto?');"
                                                >

                                                    @csrf

                                                    @method('DELETE')

                                                    <button
                                                        type="submit"
                                                        class="inline-flex items-center justify-center px-3 py-1.5 bg-red-600 text-white rounded-md text-xs font-semibold uppercase hover:bg-red-700 transition shrink-0"
                                                    >
                                                        Excluir
                                                    </button>

                                                </form>

                                            </div>

                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>


                    {{-- ================================================= --}}
                    {{-- PAGINAÇÃO DOS PRODUTOS --}}
                    {{-- ================================================= --}}

                    <div class="mt-6">

                        {{ $myProducts->appends(
                            request()->except('products_page')
                        )->links() }}

                    </div>

                @endif

            </div>


            {{-- ========================================================= --}}
            {{-- SERVIÇOS --}}
            {{-- ========================================================= --}}

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 border border-purple-200 dark:border-purple-900/40">

                {{-- Título --}}
                <div class="flex items-center gap-2 mb-4 pb-3 border-b border-gray-200 dark:border-gray-700">

                    <h3 class="text-base font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider">
                        Meus Serviços:
                    </h3>

                    <span class="ml-2 px-2 py-0.5 bg-purple-100 text-purple-800 dark:bg-purple-900/50 dark:text-purple-300 rounded-full text-xs font-bold">
                        {{ $myServices->total() }}
                    </span>

                </div>


                @if($myServices->isEmpty())

                    <div class="p-6 text-center text-gray-500 dark:text-gray-400 text-sm">
                        Nenhum serviço cadastrado.
                    </div>

                @else

                    <div class="overflow-x-auto">

                        <table class="w-full text-left text-sm table-fixed">

                            <thead class="bg-purple-50/50 dark:bg-gray-700/60 text-gray-700 dark:text-gray-200 uppercase text-xs">

                                <tr>

                                    <th class="p-3 w-1/4">
                                        Serviço
                                    </th>

                                    <th class="p-3 w-1/5">
                                        Valor / Hora ou Taxa
                                    </th>

                                    <th class="p-3 w-1/4">
                                        Status / Cupom
                                    </th>

                                    <th class="p-3 w-1/4 text-right">
                                        Ações
                                    </th>

                                </tr>

                            </thead>


                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700 text-gray-600 dark:text-gray-300">

                                @foreach ($myServices as $item)

                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">

                                        {{-- Serviço --}}
                                        <td class="p-3">

                                            <div class="flex items-center gap-3">

                                                @if ($item->image)

                                                    <img
                                                        src="{{ asset('storage/' . $item->image) }}"
                                                        class="w-10 h-14 object-cover rounded shadow-sm shrink-0"
                                                    >

                                                @else

                                                    <div class="w-10 h-14 bg-gray-200 dark:bg-gray-600 rounded flex items-center justify-center text-[10px] text-gray-500 shrink-0 text-center leading-tight">
                                                        Sem Foto
                                                    </div>

                                                @endif


                                                <div class="overflow-hidden">

                                                    <div class="font-bold text-gray-900 dark:text-gray-100 truncate">
                                                        {{ $item->name }}
                                                    </div>

                                                    <div class="text-xs text-gray-500 truncate">
                                                        {{ $item->description }}
                                                    </div>

                                                </div>

                                            </div>

                                        </td>


                                        {{-- Preço --}}
                                        <td class="p-3 font-bold">

                                            @if ($item->status_coupon === 'Y' && $item->value_discount > 0)

                                                <div>

                                                    <span class="text-xs text-gray-400 line-through block">
                                                        R$ {{ number_format($item->price, 2, ',', '.') }}
                                                    </span>

                                                    <span class="text-green-600 dark:text-green-400">
                                                        R$ {{ number_format(
                                                            max(0, $item->price - $item->value_discount),
                                                            2,
                                                            ',',
                                                            '.'
                                                        ) }}
                                                    </span>

                                                </div>

                                            @else

                                                <span class="text-green-600 dark:text-green-400">
                                                    R$ {{ number_format($item->price, 2, ',', '.') }}
                                                </span>

                                            @endif

                                        </td>


                                        {{-- Status / Cupom --}}
                                        <td class="p-3 space-y-1">

                                            <div>

                                                @if ($item->is_featured)

                                                    <span class="px-2 py-0.5 bg-yellow-400 text-gray-900 font-bold rounded text-[11px] inline-block">
                                                        ★ Destaque
                                                    </span>

                                                @else

                                                    <span class="text-xs text-gray-400">
                                                        Padrão
                                                    </span>

                                                @endif

                                            </div>


                                            @if ($item->status_coupon === 'Y')

                                                <div class="pt-1">

                                                    <span class="px-2 py-1 bg-indigo-100 text-indigo-800 dark:bg-indigo-900/60 dark:text-indigo-300 font-semibold rounded text-[11px] inline-flex flex-col items-start border border-indigo-300/40 leading-tight">

                                                        <span>
                                                            🏷️ {{ $item->cupom_description ?? 'CUPOM' }}
                                                        </span>

                                                        @if ($item->value_discount > 0)

                                                            <span class="text-[10px] text-indigo-600 dark:text-indigo-400 font-bold">
                                                                (-R$ {{ number_format($item->value_discount, 2, ',', '.') }})
                                                            </span>

                                                        @endif

                                                    </span>

                                                </div>

                                            @endif

                                        </td>


                                        {{-- Ações --}}
                                        <td class="p-3 text-right">

                                            <div class="flex items-center justify-end gap-2">

                                                <a
                                                    href="{{ route('seller.service.edit', $item) }}"
                                                    class="inline-flex items-center justify-center px-3 py-1.5 bg-blue-600 text-white rounded-md text-xs font-semibold uppercase hover:bg-blue-700 transition shrink-0"
                                                >
                                                    Editar
                                                </a>


                                                <form
                                                    action="{{ route('seller.service.destroy', $item) }}"
                                                    method="POST"
                                                    class="inline-flex"
                                                    onsubmit="return confirm('Tem certeza que deseja excluir este serviço?');"
                                                >

                                                    @csrf

                                                    @method('DELETE')

                                                    <button
                                                        type="submit"
                                                        class="inline-flex items-center justify-center px-3 py-1.5 bg-red-600 text-white rounded-md text-xs font-semibold uppercase hover:bg-red-700 transition shrink-0"
                                                    >
                                                        Excluir
                                                    </button>

                                                </form>

                                            </div>

                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>


                    {{-- ================================================= --}}
                    {{-- PAGINAÇÃO DOS SERVIÇOS --}}
                    {{-- ================================================= --}}

                    <div class="mt-6">

                        {{ $myServices->appends(
                            request()->except('services_page')
                        )->links() }}

                    </div>

                @endif

            </div>


            {{-- ========================================================= --}}
            {{-- NENHUM ITEM --}}
            {{-- ========================================================= --}}

            @if($myProducts->total() === 0 && $myServices->total() === 0)

                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-8 text-center text-gray-500 dark:text-gray-400">

                    Você ainda não cadastrou nenhum produto ou serviço.

                </div>

            @endif

        </div>
    </div>

</x-app-layout>