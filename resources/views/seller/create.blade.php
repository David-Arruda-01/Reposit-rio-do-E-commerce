<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Painel do Vendedor - Cadastrar Produto ou Serviço') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">

            @if ($errors->any())
            <div class="mb-6 p-4 bg-red-100 border border-red-300 text-red-700 rounded-md">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">

                <!-- Cabeçalho -->
                <div class="flex justify-between items-center mb-6 pb-4 border-b border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-bold text-gray-800 dark:text-gray-200">
                        Novo Produto ou Serviço
                    </h3>

                    <a href="{{ route('seller.index') }}"
                        class="px-4 py-2 bg-gray-600 text-white rounded-md text-xs font-bold uppercase hover:bg-gray-700 transition inline-flex items-center justify-center">
                        Voltar
                    </a>
                </div>

                <form action="{{ route('seller.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <!-- Primeira linha -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                        <!-- Nome -->
                        <div>
                            <x-input-label for="name" value="Nome do Produto ou Serviço" class="font-bold mb-2" />

                            <x-text-input
                                id="name"
                                name="name"
                                type="text"
                                class="block w-full"
                                :value="old('name')"
                                required
                                placeholder="Ex: Notebook Dell, Manutenção de Computadores..." />
                        </div>

                        <!-- Tipo -->
                        <div>
                            <x-input-label for="type" value="Tipo de Anúncio" class="font-bold mb-2" />

                            <select
                                id="type"
                                name="type"
                                required
                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">

                                <option value="" {{ old('type') === null ? 'selected' : '' }} disabled>
                                    Selecione o tipo
                                </option>

                                <option value="product" {{ old('type') == 'product' ? 'selected' : '' }}>
                                    Produto
                                </option>

                                <option value="service" {{ old('type') == 'service' ? 'selected' : '' }}>
                                    Serviço
                                </option>

                            </select>
                        </div>

                        <!-- Preço -->
                        <div>
                            <x-input-label for="price" value="Preço (R$)" class="font-bold mb-2" />

                            <x-text-input
                                id="price"
                                name="price"
                                type="number"
                                step="0.01"
                                min="0"
                                class="block w-full"
                                :value="old('price')"
                                required
                                placeholder="0,00" />
                        </div>

                        <!-- Imagem -->
                        <div>
                            <x-input-label for="image" value="Imagem do Produto" class="font-bold mb-2" />

                            <input
                                type="file"
                                id="image"
                                name="image"
                                accept="image/*"
                                class="block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white
                                file:mr-4
                                file:rounded-md
                                file:border-0
                                file:bg-indigo-600
                                file:px-4
                                file:py-2
                                file:text-white
                                hover:file:bg-indigo-700">
                        </div>

                        <!-- Categoria -->
                        <div>
                            <x-input-label for="category_id" value="Categoria" class="font-bold mb-2" />
                            <select id="category_id" name="category_id" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                <option value="">Selecione a categoria</option>
                                @foreach ($categories as $category)
                                <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>{{ $category->nome }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Estoque -->
                        <div>
                            <x-input-label for="stock" value="Estoque" class="font-bold mb-2" />
                            <x-text-input id="stock" name="stock" type="number" min="0" class="block w-full" :value="old('stock', 0)" />
                        </div>

                    </div>

                    <!-- Dados do serviço -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                        <div>
                            <x-input-label for="duration" value="Duração (minutos)" class="font-bold mb-2" />
                            <x-text-input id="duration" name="duration" type="number" min="1" class="block w-full" :value="old('duration')" />
                        </div>
                        <div>
                            <x-input-label for="localAtendimento" value="Local de atendimento" class="font-bold mb-2" />
                            <select id="localAtendimento" name="localAtendimento" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                <option value="">Selecione onde o serviço é realizado</option>
                                @foreach (['presencial' => 'Presencial', 'online' => 'Online', 'ambos' => 'Presencial e online'] as $value => $label)
                                <option value="{{ $value }}" {{ old('localAtendimento') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Dimensões do produto -->
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mt-6">
                        @foreach (['peso' => 'Peso (kg)', 'width' => 'Largura (cm)', 'height' => 'Altura (cm)', 'length' => 'Comprimento (cm)'] as $field => $label)
                        <div>
                            <x-input-label for="{{ $field }}" value="{{ $label }}" class="font-bold mb-2" />
                            <x-text-input id="{{ $field }}" name="{{ $field }}" type="number" step="0.001" min="0" class="block w-full" :value="old('{{ $field }}')" />
                        </div>
                        @endforeach
                    </div>

                    <!-- Descrição -->
                    <div class="mt-6">

                        <x-input-label
                            for="description"
                            value="Descrição"
                            class="font-bold mb-2" />

                        <textarea
                            id="description"
                            name="description"
                            rows="5"
                            placeholder="Descreva seu produto ou serviço..."
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">{{ old('description') }}</textarea>

                    </div>

                    <!-- Destaque -->
                    <div class="mt-6">
                        <div class="rounded-lg border border-yellow-300 bg-yellow-100 dark:bg-yellow-900/30 p-5">
                            <label class="flex items-start gap-4 cursor-pointer">
                                <input
                                    type="checkbox"
                                    id="is_featured"
                                    name="is_featured"
                                    value="1"
                                    {{ old('is_featured') ? 'checked' : '' }}
                                    class="mt-1 rounded border-gray-300 text-yellow-500 shadow-sm focus:ring-yellow-500">

                                <div>
                                    <h4 class="font-bold text-yellow-700 dark:text-yellow-300">
                                        ★ Produto em Destaque
                                    </h4>
                                    <p class="mt-1 text-sm text-yellow-700 dark:text-yellow-200">
                                        Os anúncios destacados aparecem primeiro na Dashboard dos clientes, aumentando significativamente sua visibilidade.
                                    </p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Bloco de Cupom de Desconto (Dourado/Amarelo como o Destaque) -->
                    <div class="mt-6 rounded-lg border border-yellow-300 bg-yellow-100 dark:bg-yellow-900/30 p-5">
                        <label class="flex items-start gap-4 cursor-pointer">
                            <input
                                type="checkbox"
                                name="has_coupon"
                                id="has_coupon"
                                value="1"
                                onchange="toggleCouponFields(this.checked)"
                                class="mt-1 rounded border-gray-300 text-yellow-500 shadow-sm focus:ring-yellow-500">
                            <div>
                                <h4 class="font-bold text-yellow-700 dark:text-yellow-300">
                                    🏷️ Aplicar Cupom de Desconto neste Anúncio
                                </h4>
                                <p class="mt-1 text-sm text-yellow-700 dark:text-yellow-200">
                                    Ao marcar esta opção, o cupom e o valor do desconto serão exibidos na vitrine para os clientes.
                                </p>
                            </div>
                        </label>

                        <!-- Campos do Cupom (Nome e Valor) -->
                        <div id="coupon_inputs" class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4 hidden pt-3 border-t border-yellow-300/40">
                            <div>
                                <label class="block text-xs font-semibold text-yellow-800 dark:text-yellow-200 mb-1">Nome/Código do Cupom</label>
                                <input type="text" name="cupom_description" id="cupom_description" placeholder="Ex: DESCONTO10"
                                    class="w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-900 dark:text-white text-sm focus:border-yellow-500 focus:ring-yellow-500 uppercase">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-yellow-800 dark:text-yellow-200 mb-1">Valor do Desconto (R$)</label>
                                <input type="number" step="0.01" name="value_discount" id="value_discount" placeholder="Ex: 15.00"
                                    class="w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-900 dark:text-white text-sm focus:border-yellow-500 focus:ring-yellow-500">
                            </div>
                        </div>
                    </div>

                    <!-- Linha e Botões Centralizados nos seus próprios eixos no canto direito -->
                    <div class="flex justify-end gap-3 mt-8 pt-6 border-t border-gray-200 dark:border-gray-700">

                        <a href="{{ route('seller.index') }}"
                            class="px-6 py-3 bg-gray-600 text-white rounded-md font-semibold hover:bg-gray-700 transition inline-flex items-center justify-center text-center">
                            Cancelar
                        </a>

                        <button
                            type="submit"
                            class="px-6 py-3 bg-indigo-600 text-white rounded-md font-semibold hover:bg-indigo-700 transition inline-flex items-center justify-center text-center">
                            Publicar Anúncio
                        </button>

                    </div>

                </form>

            </div>

        </div>
    </div>
</x-app-layout>

<!-- Script para mostrar/ocultar e limpar os campos de cupom -->
<script>
    function toggleCouponFields(isChecked) {
        const couponInputs = document.getElementById('coupon_inputs');
        const descInput = document.getElementById('cupom_description');
        const valInput = document.getElementById('value_discount');

        if (isChecked) {
            couponInputs.classList.remove('hidden');
        } else {
            couponInputs.classList.add('hidden');
            descInput.value = '';
            valInput.value = '';
        }
    }
</script>