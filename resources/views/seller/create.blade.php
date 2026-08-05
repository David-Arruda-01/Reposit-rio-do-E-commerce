<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('Cadastrar Novo Anúncio') }}
            </h2>
            <a href="{{ route('seller.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded-md text-xs font-bold uppercase hover:bg-gray-700">
                Voltar
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-slate-100/80 dark:bg-slate-700/40 text-gray-700 dark:text-gray-100 uppercase text-xs">
                
                @if ($errors->any())
                    <div class="mb-4 p-4 bg-red-100 text-red-700 rounded-md">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>• {{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('seller.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                    @csrf

                    <!-- Nome do Produto / Serviço -->
                    <div>
                        <x-input-label for="name" value="Nome do Produto ou Serviço" />
                        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required placeholder="Ex: Camiseta Algodão / Formatação de PC" />
                    </div>

                    <!-- Tipo (Produto Físico x Serviço) -->
                    <div>
                        <x-input-label for="type" value="Tipo de Anúncio" />
                        <select id="type" name="type" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            <option value="product" {{ old('type') == 'product' ? 'selected' : '' }}>Produto Físico</option>
                            <option value="service" {{ old('type') == 'service' ? 'selected' : '' }}>Serviço Prestado</option>
                        </select>
                    </div>

                    <!-- Preço -->
                    <div>
                        <x-input-label for="price" value="Preço (R$)" />
                        <x-text-input id="price" name="price" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('price')" required placeholder="99.90" />
                    </div>

                    <!-- Descrição -->
                    <div>
                        <x-input-label for="description" value="Descrição Detalhada" />
                        <textarea id="description" name="description" rows="4" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" placeholder="Descreva os detalhes, especificações técnicas ou horário de atendimento...">{{ old('description') }}</textarea>
                    </div>

                    <!-- Imagem -->
                    <div>
                        <x-input-label for="image" value="Imagem do Anúncio (Opcional)" />
                        <input type="file" id="image" name="image" accept="image/*" class="mt-1 block w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100" />
                    </div>

                    <!-- Destaque Pago -->
                    <div class="flex items-center p-4 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-700 rounded-md">
                        <input id="is_featured" name="is_featured" value="1" type="checkbox" {{ old('is_featured') ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                        <label for="is_featured" class="ms-3 text-sm text-gray-700 dark:text-gray-300 font-semibold">
                            ★ Marcar como Destaque Pago (O anúncio aparecerá no topo da Dashboard para todos os clientes)
                        </label>
                    </div>

                    <!-- Botão de Enviar -->
                    <div class="flex justify-end pt-4">
                        <x-primary-button class="py-3 px-6">
                            {{ __('Publicar Anúncio') }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>