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
            @if (session('error'))
            <div class="p-4 bg-red-100 border border-red-400 text-red-700 rounded-md">
                {{ session('error') }}
            </div>
            @endif
            @if (session('status'))
            <div class="p-4 bg-green-100 border border-green-400 text-green-700 rounded-md" role="status">
                {{ session('status') }}
            </div>
            @endif

            <section class="flex flex-col gap-4 rounded-lg border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="font-bold text-gray-800 dark:text-gray-200">Conta Mercado Pago</h3>
                    <p class="{{ $seller->mercado_pago_user_id ? 'text-green-600 dark:text-green-400' : 'text-gray-600 dark:text-gray-400' }}"
                       role="status">
                        {{ $seller->mercado_pago_user_id ? 'Conta Conectada' : 'Conta Desconectada' }}
                    </p>
                </div>
                <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                    <button
                        type="button"
                        @click="open = !open"
                        :aria-expanded="open.toString()"
                        aria-haspopup="true"
                        class="inline-flex items-center gap-2 rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                        Gerenciar conta
                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 0 1 1.06 0L10 10.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                        </svg>
                    </button>

                    <div
                        x-cloak
                        x-show="open"
                        x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="transform opacity-0 scale-95"
                        x-transition:enter-end="transform opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-75"
                        x-transition:leave-start="transform opacity-100 scale-100"
                        x-transition:leave-end="transform opacity-0 scale-95"
                        class="absolute end-0 z-50 mt-2 w-56 origin-top-right rounded-md bg-white py-1 shadow-lg ring-1 ring-black ring-opacity-5 dark:bg-gray-700"
                        role="menu"
                        aria-label="Gerenciar conta Mercado Pago">
                        <a
                            href="{{ route('seller.mercado-pago.connect') }}"
                            class="block w-full px-4 py-2 text-start text-sm text-gray-700 transition hover:bg-gray-100 focus:bg-gray-100 focus:outline-none dark:text-gray-200 dark:hover:bg-gray-600 dark:focus:bg-gray-600"
                            role="menuitem">
                            {{ $seller->mercado_pago_user_id ? 'Reconectar conta' : 'Conectar conta' }}
                        </a>
                        <form method="POST" action="{{ route('seller.mercado-pago.disconnect') }}">
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                @disabled(!$seller->mercado_pago_user_id)
                                class="block w-full px-4 py-2 text-start text-sm text-red-700 transition hover:bg-gray-100 focus:bg-gray-100 focus:outline-none disabled:cursor-not-allowed disabled:opacity-50 dark:text-red-300 dark:hover:bg-gray-600 dark:focus:bg-gray-600"
                                role="menuitem">
                                Desconectar conta
                            </button>
                        </form>
                    </div>
                </div>
            </section>

            <aside class="rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900 dark:border-blue-800 dark:bg-blue-900/20 dark:text-blue-100">
                As orientações estão nos <a href="{{ route('terms') }}" class="font-semibold underline hover:text-blue-700 dark:hover:text-blue-200">termos de uso</a>.
            </aside>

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
                    class="px-4 py-2 bg-indigo-600 text-white rounded-md text-xs font-bold uppercase hover:bg-indigo-700 transition shadow">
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

                    <table class="min-w-[960px] w-full text-left text-sm table-fixed">
                        <colgroup>
                            <col class="w-[27%]">
                            <col class="w-[13%]">
                            <col class="w-[12%]">
                            <col class="w-[20%]">
                            <col class="w-[28%]">
                        </colgroup>

                        <thead class="bg-blue-50/50 dark:bg-gray-700/60 text-gray-700 dark:text-gray-200 uppercase text-xs">

                            <tr>

                                <th class="p-3">
                                    Produto
                                </th>

                                <th class="p-3">
                                    Preço
                                </th>

                                <th class="p-3">
                                    Estoque
                                </th>

                                <th class="p-3">
                                    Status / Cupom
                                </th>

                                <th class="p-3 text-right">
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

                                        <div class="flex w-24 shrink-0 gap-2 overflow-x-auto">
                                            @foreach (($item->images ?: [$item->image]) as $imagePath)
                                            <img
                                                src="{{ asset('storage/' . $imagePath) }}"
                                                class="h-14 w-10 shrink-0 rounded object-cover shadow-sm">
                                            @endforeach
                                        </div>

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


                                {{-- Estoque --}}
                                <td class="p-3 font-bold">

                                    @if ($item->stock <= 0)

                                        <span class="text-red-600 dark:text-red-400">
                                        0 unidades
                                        </span>

                                        @else

                                        <span class="text-gray-700 dark:text-gray-200">
                                            {{ $item->stock }} {{ $item->stock === 1 ? 'unidade' : 'unidades' }}
                                        </span>

                                        @endif
                                        @if ($item->stock <= 0)

                                            <div class="pt-1">
                                            <span class="font-bold text-red-600 dark:text-red-400 text-xs">
                                                Produto esgotado (renovar estoque)
                                            </span>
                </div>

                @endif

                </td>



                {{-- Status / Cupom --}}
                <td class="p-3 space-y-1">

                    <div>

                        @if ($item->has_active_feature)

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

                    <div class="flex max-w-full flex-wrap items-center justify-end gap-2">

                        @if (app()->environment(['local', 'testing']))
                        <a
                            href="{{ route('seller.featured.create', ['type' => 'product', 'announcement' => $item->id]) }}"
                            class="inline-flex items-center justify-center px-3 py-1.5 bg-yellow-500 text-gray-950 rounded-md text-xs font-semibold uppercase hover:bg-yellow-400 transition shrink-0">
                            {{ $item->has_active_feature ? 'Renovar destaque' : 'Destacar' }}
                        </a>
                        @if ($item->has_active_feature)
                        <form
                            action="{{ route('seller.featured.cancel', ['type' => 'product', 'announcement' => $item->id]) }}"
                            method="POST"
                            onsubmit="return confirm('Cancelar a promoção agora? O destaque será encerrado imediatamente e não haverá reembolso.');">
                            @csrf
                            <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap px-3 py-1.5 border border-red-300 text-red-700 rounded-md text-xs font-semibold uppercase hover:bg-red-50 transition shrink-0">
                                Cancelar promoção
                            </button>
                        </form>
                        @endif
                        @endif

                        <a
                            href="{{ route('seller.product.edit', $item) }}"
                            class="inline-flex items-center justify-center px-3 py-1.5 bg-blue-600 text-white rounded-md text-xs font-semibold uppercase hover:bg-blue-700 transition shrink-0">
                            Editar
                        </a>


                        <form
                            action="{{ route('seller.product.destroy', $item) }}"
                            method="POST"
                            class="inline-flex"
                            onsubmit="return confirm('Tem certeza que deseja excluir este produto?');">

                            @csrf

                            @method('DELETE')

                            <button
                                type="submit"
                                class="inline-flex items-center justify-center px-3 py-1.5 bg-red-600 text-white rounded-md text-xs font-semibold uppercase hover:bg-red-700 transition shrink-0">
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

                                    <table class="min-w-[820px] w-full text-left text-sm table-fixed">
                                        <colgroup>
                                            <col class="w-[32%]">
                                            <col class="w-[20%]">
                                            <col class="w-[20%]">
                                            <col class="w-[28%]">
                                        </colgroup>

                    <thead class="bg-purple-50/50 dark:bg-gray-700/60 text-gray-700 dark:text-gray-200 uppercase text-xs">

                        <tr>

                                            <th class="p-3">
                                Serviço
                            </th>

                                            <th class="p-3">
                                Valor / Hora ou Taxa
                            </th>

                                            <th class="p-3">
                                Status / Cupom
                            </th>

                                            <th class="p-3 text-right">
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

                                    <div class="flex w-24 shrink-0 gap-2 overflow-x-auto">
                                        @foreach (($item->images ?: [$item->image]) as $imagePath)
                                        <img
                                            src="{{ asset('storage/' . $imagePath) }}"
                                            alt="{{ $item->name }}"
                                            class="h-14 w-10 shrink-0 rounded object-cover shadow-sm">
                                        @endforeach
                                    </div>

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

                                    @if ($item->has_active_feature)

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

                                <div class="flex max-w-full flex-wrap items-center justify-end gap-2">

                                    @if (app()->environment(['local', 'testing']))
                                    <a
                                        href="{{ route('seller.featured.create', ['type' => 'service', 'announcement' => $item->id]) }}"
                                        class="inline-flex items-center justify-center px-3 py-1.5 bg-yellow-500 text-gray-950 rounded-md text-xs font-semibold uppercase hover:bg-yellow-400 transition shrink-0">
                                        {{ $item->has_active_feature ? 'Renovar destaque' : 'Destacar' }}
                                    </a>
                                    @if ($item->has_active_feature)
                                    <form
                                        action="{{ route('seller.featured.cancel', ['type' => 'service', 'announcement' => $item->id]) }}"
                                        method="POST"
                                        onsubmit="return confirm('Cancelar a promoção agora? O destaque será encerrado imediatamente e não haverá reembolso.');">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap px-3 py-1.5 border border-red-300 text-red-700 rounded-md text-xs font-semibold uppercase hover:bg-red-50 transition shrink-0">
                                            Cancelar promoção
                                        </button>
                                    </form>
                                    @endif
                                    @endif

                                    <a
                                        href="{{ route('seller.service.edit', $item) }}"
                                        class="inline-flex items-center justify-center px-3 py-1.5 bg-blue-600 text-white rounded-md text-xs font-semibold uppercase hover:bg-blue-700 transition shrink-0">
                                        Editar
                                    </a>


                                    <form
                                        action="{{ route('seller.service.destroy', $item) }}"
                                        method="POST"
                                        class="inline-flex"
                                        onsubmit="return confirm('Tem certeza que deseja excluir este serviço?');">

                                        @csrf

                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            class="inline-flex items-center justify-center px-3 py-1.5 bg-red-600 text-white rounded-md text-xs font-semibold uppercase hover:bg-red-700 transition shrink-0">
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