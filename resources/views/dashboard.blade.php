<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Vitrine de Produtos e Serviços') }}
            </h2>

            <form method="GET" action="{{ route('dashboard') }}" class="flex w-full min-w-0 items-center gap-2 sm:w-80">
                <label for="dashboard-search" class="sr-only">Buscar produtos e serviços</label>
                @if(request()->filled('category_id'))
                    <input type="hidden" name="category_id" value="{{ request('category_id') }}">
                @endif
                <div class="relative min-w-0 flex-1">
                    <input
                        id="dashboard-search"
                        type="search"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Buscar produtos e serviços"
                        autocomplete="off"
                        class="w-full rounded-md border-gray-300 py-2 pl-10 pr-3 text-sm text-gray-700 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m1.35-5.4a6.75 6.75 0 1 1-13.5 0 6.75 6.75 0 0 1 13.5 0Z" />
                    </svg>
                </div>
                @if(request()->filled('search'))
                    <a href="{{ route('dashboard', request()->only('category_id')) }}" class="shrink-0 text-xs font-medium text-gray-500 hover:text-gray-700" aria-label="Limpar busca">Limpar</a>
                @endif
            </form>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto w-full max-w-none px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-4 xl:grid-cols-[clamp(180px,17vw,260px)_minmax(0,1fr)_clamp(180px,17vw,260px)]">
                <aside class="hidden flex-col gap-3 xl:flex" aria-label="Banners à esquerda">
                    @foreach (['left-top', 'left-middle', 'left-bottom'] as $position)
                    @php $banner = $banners->get($position); @endphp
                    @include('dashboard.partials.banner-slot', ['banner' => $banner])
                    @endforeach
                </aside>

                <main class="min-w-0">
                    @if($selectedCategory)
                    <div class="mb-5 flex flex-wrap items-center justify-between gap-2 rounded-md border border-indigo-100 bg-indigo-50 px-4 py-3">
                        <p class="text-sm text-indigo-900">Exibindo produtos e serviços da categoria <strong>{{ $selectedCategory->nome }}</strong>.</p>
                        <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-indigo-700 hover:underline">Ver todas as categorias</a>
                    </div>
                    @endif

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @forelse($products as $product)
                @php
                $isService = $product instanceof \App\Models\Service;
                $isAdmin = (bool) auth()->user()->is_admin;
                $imagePaths = $product->images ?: ($product->image ? [$product->image] : []);
                $imageUrls = collect($imagePaths)->map(fn ($path) => asset('storage/' . $path))->values()->all();
                $details = [
                'Tipo' => $isService ? 'Serviço' : 'Produto',
                ];

                if ($isAdmin) {
                    $details['ID'] = $product->id;
                    $details['Usuário responsável'] = $product->user_id;
                }

                $details += [
                'Categoria' => $product->category_id,
                'Nome' => $product->name,
                'Descrição' => $product->description,
                'Preço' => 'R$ ' . number_format($product->price, 2, ',', '.'),
                ];

                if ($isAdmin) {
                    $details['Status'] = $product->status;
                }

                $details += [
                'Destaque' => $product->is_featured ? 'Sim' : 'Não',
                'Cupom' => $product->cupom_description ?: 'Não informado',
                'Desconto' => $product->value_discount !== null
                ? 'R$ ' . number_format($product->value_discount, 2, ',', '.')
                : 'Não informado',
                'Cupom ativo' => $product->status_coupon === 'Y' ? 'Sim' : 'Não',
                'Criado em' => optional($product->created_at)->format('d/m/Y H:i'),
                'Atualizado em' => optional($product->updated_at)->format('d/m/Y H:i'),
                ];

                if ($isService) {
                $details['Duração'] = $product->duration
                ? $product->duration . ' minutos'
                : 'Não informada';
                $details['Local de atendimento'] = $product->localAtendimento;
                } else {
                $details['Estoque'] = $product->stock;
                $peso = $product->getRawOriginal('peso');
                $pesoFormatado = $peso !== null
                ? rtrim(rtrim(number_format((float) $peso, 3, ',', '.'), '0'), ',')
                : null;
                $details['Peso'] = $pesoFormatado !== null ? $pesoFormatado . ' kg' : 'Não informado';
                $details['Largura'] = $product->width !== null ? $product->width . ' cm' : 'Não informada';
                $details['Altura'] = $product->height !== null ? $product->height . ' cm' : 'Não informada';
                $details['Comprimento'] = $product->length !== null ? $product->length . ' cm' : 'Não informado';
                }
                @endphp
                <div class="bg-white rounded-lg shadow overflow-hidden relative flex flex-col justify-between">

                    <!-- Container das Tags no Canto Superior Direito -->
                    <div class="absolute top-2 right-2 flex items-center gap-1.5 z-10">

                        <!-- Tag do Cupom Formatada -->
                        @if($product->has_active_coupon)
                        <span class="bg-emerald-600 text-white text-xs font-bold px-2 py-1 rounded shadow-md flex items-center gap-1"
                            title="Cupom: {{ $product->cupom_description }}">
                            🏷️ {{ $product->cupom_description }}
                            @if($product->value_discount > 0)
                            <span class="bg-emerald-700 text-emerald-100 text-[10px] px-1.5 py-0.5 rounded font-normal ml-0.5">
                                -R$ {{ number_format($product->value_discount, 2, ',', '.') }}
                            </span>
                            @endif
                        </span>
                        @endif

                        <!-- Tag de Destaque -->
                        @if($product->is_featured)
                        <span class="bg-yellow-400 text-gray-900 text-xs font-bold px-2 py-1 rounded shadow-md flex items-center gap-1">
                            ★ Destaque
                        </span>
                        @endif

                    </div>

                    <div>
                        @if($product->image)
                        <img src="{{ asset('storage/' . $product->image) }}" class="w-full h-40 object-cover">
                        @else
                        <div class="w-full h-40 bg-gray-100 flex items-center justify-center text-gray-400">Sem Foto</div>
                        @endif

                        <div class="p-4">
                            <span class="text-xs uppercase font-bold {{ $isService ? 'text-purple-500' : 'text-indigo-500' }}">
                                {{ $isService ? 'Serviço' : 'Produto' }}
                            </span>
                            <h3 class="font-bold text-lg text-gray-900 truncate">{{ $product->name }}</h3>
                            <p class="text-xs text-gray-500 mb-2">Anunciado por: {{ $product->seller->name ?? 'Vendedor' }}</p>
                            <p class="text-gray-600 text-sm line-clamp-2">{{ $product->description }}</p>
                        </div>
                    </div>

                    <div class="p-4 border-t flex justify-between items-center bg-gray-50">
                        <div>
                            @if($product->has_active_coupon && $product->value_discount > 0)
                            <!-- Preço anterior riscado -->
                            <span class="text-xs text-gray-400 line-through block font-medium">
                                R$ {{ number_format($product->price, 2, ',', '.') }}
                            </span>
                            <!-- Preço final com desconto -->
                            <span class="text-lg font-bold text-emerald-600">
                                R$ {{ number_format($product->final_price, 2, ',', '.') }}
                            </span>
                            @else
                            <span class="text-lg font-bold text-gray-800">
                                R$ {{ number_format($product->price, 2, ',', '.') }}
                            </span>
                            @endif
                        </div>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                class="js-details-button px-3 py-2 border border-gray-300 text-gray-700 text-xs font-bold rounded hover:bg-gray-100 transition"
                                data-details="{{ base64_encode(json_encode(['type' => $isService ? 'Serviço' : 'Produto', 'images' => $imageUrls, 'fields' => $details])) }}">
                                Ver detalhes
                            </button>

                            <form action="{{ route('cart.add') }}" method="POST">
                                @csrf
                                <input type="hidden" name="type" value="{{ $isService ? 'service' : 'product' }}">
                                <input type="hidden" name="item_id" value="{{ $product->id }}">
                                <button type="submit" class="px-3 py-2 bg-indigo-600 text-white text-xs font-bold rounded hover:bg-indigo-700 transition">
                                    + Carrinho
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                @empty
                <div class="col-span-full bg-white p-6 text-center text-gray-500 rounded">
                    @if($selectedCategory && request()->filled('search'))
                        Nenhum produto ou serviço encontrado para “{{ request('search') }}” na categoria {{ $selectedCategory->nome }}.
                    @elseif($selectedCategory)
                        Nenhum produto ou serviço encontrado na categoria {{ $selectedCategory->nome }}.
                    @elseif(request()->filled('search'))
                        Nenhum produto ou serviço encontrado para “{{ request('search') }}”.
                    @else
                        Nenhum produto ou serviço disponível no momento.
                    @endif
                </div>
                @endforelse
            </div>

            @include('modals.dashboard-details')

            <div class="mt-6">
                {{ $products->links() }}
            </div>
                </main>

                <aside class="hidden flex-col gap-3 xl:flex" aria-label="Banners à direita">
                    @foreach (['right-top', 'right-middle', 'right-bottom'] as $position)
                    @php $banner = $banners->get($position); @endphp
                    @include('dashboard.partials.banner-slot', ['banner' => $banner])
                    @endforeach
                </aside>
            </div>
        </div>
    </div>
</x-app-layout>
