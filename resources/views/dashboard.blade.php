<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Vitrine de Produtos e Serviços') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                @forelse($products as $product)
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
                        <img src="{{ asset('storage/' . $product->image) }}" class="w-full h-48 object-cover">
                        @else
                        <div class="w-full h-48 bg-gray-100 flex items-center justify-center text-gray-400">Sem Foto</div>
                        @endif

                        <div class="p-4">
                            <span class="text-xs uppercase font-bold {{ $product instanceof \App\Models\Service ? 'text-purple-500' : 'text-indigo-500' }}">
                                {{ $product instanceof \App\Models\Service ? 'Serviço' : 'Produto' }}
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

                        <form action="{{ route('cart.add') }}" method="POST">
                            @csrf
                            <input type="hidden" name="type" value="{{ $product instanceof \App\Models\Service ? 'service' : 'product' }}">
                            <input type="hidden" name="item_id" value="{{ $product->id }}">
                            <button type="submit" class="px-3 py-2 bg-indigo-600 text-white text-xs font-bold rounded hover:bg-indigo-700 transition">
                                + Carrinho
                            </button>
                        </form>
                    </div>
                </div>
                @empty
                <div class="col-span-full bg-white p-6 text-center text-gray-500 rounded">
                    Nenhum produto ou serviço disponível no momento.
                </div>
                @endforelse
            </div>

            <div class="mt-6">
                {{ $products->links() }}
            </div>
        </div>
    </div>
</x-app-layout>