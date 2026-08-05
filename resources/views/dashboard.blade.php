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
                        @if($product->is_featured)
                            <span class="absolute top-2 right-2 bg-yellow-400 text-gray-900 text-xs font-bold px-2 py-1 rounded shadow">
                                ★ Destaque
                            </span>
                        @endif

                        <div>
                            @if($product->image)
                                <img src="{{ asset('storage/' . $product->image) }}" class="w-full h-48 object-cover">
                            @else
                                <div class="w-full h-48 bg-gray-100 flex items-center justify-center text-gray-400">Sem Foto</div>
                            @endif

                            <div class="p-4">
                                <span class="text-xs uppercase font-bold text-indigo-500">{{ $product->type }}</span>
                                <h3 class="font-bold text-lg text-gray-900 truncate">{{ $product->name }}</h3>
                                <p class="text-xs text-gray-500 mb-2">Vendido por: {{ $product->seller->name ?? 'Vendedor' }}</p>
                                <p class="text-gray-600 text-sm line-clamp-2">{{ $product->description }}</p>
                            </div>
                        </div>

                        <div class="p-4 border-t flex justify-between items-center bg-gray-50">
                            <span class="text-lg font-bold text-green-600">R$ {{ number_format($product->price, 2, ',', '.') }}</span>
                            <button class="px-3 py-1 bg-indigo-600 text-white text-xs font-bold rounded hover:bg-indigo-700">
                                + Carrinho
                            </button>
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