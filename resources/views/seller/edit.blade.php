<x-app-layout>

    @php($isProduct = $product instanceof \App\Models\Product)
    @php($existingImagePaths = $product->images ?: ($product->image ? [$product->image] : []))

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Painel do Vendedor - Editar Produto/Serviço') }}
        </h2>
    </x-slot>

    <div class="py-12">

        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">

            {{-- Mensagens de erro --}}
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

                {{-- CABEÇALHO --}}
                <div class="flex justify-between items-center mb-6 pb-4 border-b border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-bold text-gray-800 dark:text-gray-200">
                        Editar Produto ou Serviço
                    </h3>

                    <a href="{{ route('seller.index') }}"
                        class="px-4 py-2 bg-gray-600 text-white rounded-md text-xs font-bold uppercase hover:bg-gray-700 transition inline-flex items-center justify-center">
                        Voltar
                    </a>
                </div>

                {{-- FORMULÁRIO --}}
                <form action="{{ $isProduct ? route('seller.product.update', $product) : route('seller.service.update', $product) }}"
                    method="POST"
                    enctype="multipart/form-data">

                    @csrf
                    @method('PUT')
                    <input type="hidden" name="existing_images_submitted" value="1">

                    {{-- NOME E PREÇO --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                        {{-- Nome --}}
                        <div>
                            <x-input-label for="name" value="Nome do Produto ou Serviço" class="font-bold mb-2" />

                            <x-text-input
                                id="name"
                                name="name"
                                type="text"
                                class="block w-full"
                                :value="old('name', $product->name)"
                                required
                                placeholder="Ex: Notebook Dell, Manutenção de Computadores..." />
                        </div>

                        {{-- Preço --}}
                        <div>
                            <x-input-label for="price" value="Preço (R$)" class="font-bold mb-2" />

                            <x-text-input
                                id="price"
                                name="price"
                                type="number"
                                step="0.01"
                                min="0"
                                class="block w-full"
                                :value="old('price', $product->price)"
                                required
                                placeholder="0,00" />
                        </div>

                    </div>

                    {{-- CAMPOS ESPECÍFICOS DO PRODUTO --}}
                    @if ($isProduct)

                    {{-- Categoria e Estoque --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">

                        {{-- Categoria --}}
                        <div>
                            <x-input-label for="category_id" value="Categoria" class="font-bold mb-2" />

                            <select
                                id="category_id"
                                name="category_id"
                                required
                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">

                                <option value="">
                                    Selecione a categoria
                                </option>

                                @foreach ($categories as $category)
                                <option value="{{ $category->id }}" {{ old('category_id', $product->category_id) == $category->id ? 'selected' : '' }}>
                                    {{ $category->nome }}
                                </option>
                                @endforeach

                            </select>
                        </div>

                        {{-- Estoque --}}
                        <div>
                            <x-input-label for="stock" value="Estoque" class="font-bold mb-2" />

                            <x-text-input
                                id="stock"
                                name="stock"
                                type="number"
                                min="0"
                                required
                                class="block w-full"
                                :value="old('stock', $product->stock)" />
                        </div>

                    </div>

                    {{-- Dimensões do produto --}}
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mt-6">

                        @foreach ([
                        'peso' => 'Peso (kg)',
                        'width' => 'Largura (cm)',
                        'height' => 'Altura (cm)',
                        'length' => 'Comprimento (cm)'
                        ] as $field => $label)

                        <div>
                            <x-input-label for="{{ $field }}" value="{{ $label }}" class="font-bold mb-2" />

                            <x-text-input
                                id="{{ $field }}"
                                name="{{ $field }}"
                                type="number"
                                step="0.001"
                                min="0"
                                class="block w-full"
                                :value="old($field, $product->{$field})" />
                        </div>

                        @endforeach

                    </div>

                    @else

                    {{-- CAMPOS ESPECÍFICOS DO SERVIÇO --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">

                        {{-- Categoria --}}
                        <div>
                            <x-input-label for="category_id" value="Categoria" class="font-bold mb-2" />

                            <select
                                id="category_id"
                                name="category_id"
                                required
                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">

                                <option value="">
                                    Selecione a categoria
                                </option>

                                @foreach ($categories as $category)
                                <option value="{{ $category->id }}" {{ old('category_id', $product->category_id) == $category->id ? 'selected' : '' }}>
                                    {{ $category->nome }}
                                </option>
                                @endforeach

                            </select>
                        </div>

                        {{-- Duração --}}
                        <div>
                            <x-input-label for="duration" value="Duração (minutos)" class="font-bold mb-2" />

                            <x-text-input
                                id="duration"
                                name="duration"
                                type="number"
                                min="1"
                                class="block w-full"
                                :value="old('duration', $product->duration)" />
                        </div>

                    </div>

                    {{-- Local de Atendimento --}}
                    <div class="mt-6">
                        <x-input-label for="localAtendimento" value="Local de atendimento" class="font-bold mb-2" />

                        <select
                            id="localAtendimento"
                            name="localAtendimento"
                            required
                            class="block w-full md:w-1/2 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">

                            @foreach ([
                            'presencial' => 'Presencial',
                            'online' => 'Online',
                            'ambos' => 'Presencial e online'
                            ] as $value => $label)

                            <option value="{{ $value }}" {{ old('localAtendimento', $product->localAtendimento) === $value ? 'selected' : '' }}>
                                {{ $label }}
                            </option>

                            @endforeach

                        </select>
                    </div>

                    @endif

                    {{-- IMAGENS COM TRAVA DE 10 UNIDADES --}}
                    <div class="mt-6">

                        <x-input-label for="images" value="Imagens do Anúncio (Máximo: 10 imagens)" class="font-bold mb-2" />

                        {{-- Input para novas imagens --}}
                        <input
                            type="file"
                            id="images"
                            name="images[]"
                            accept="image/*"
                            multiple
                            class="block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm
                            dark:bg-gray-700 dark:border-gray-600 dark:text-white
                            file:mr-4
                            file:rounded-md
                            file:border-0
                            file:bg-indigo-600
                            file:px-4
                            file:py-2
                            file:text-white
                            hover:file:bg-indigo-700">

                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            Você pode selecionar até 10 imagens no total, incluindo as já salvas.
                        </p>

                        {{-- PREVIEW DAS IMAGENS SELECIONADAS --}}
                        <div class="mt-4">
                            <span id="images-title" class="text-xs font-semibold text-gray-500 uppercase tracking-wider hidden">Imagens Selecionadas:</span>
                            <div
                                id="image-preview"
                                data-existing-images='@json(array_values($existingImagePaths))'
                                class="mt-2 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4"></div>
                        </div>

                    </div>

                    {{-- DESCRIÇÃO --}}
                    <div class="mt-6">
                        <x-input-label for="description" value="Descrição" class="font-bold mb-2" />

                        <textarea
                            id="description"
                            name="description"
                            rows="5"
                            placeholder="Descreva seu produto ou serviço..."
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">{{ old('description', $product->description) }}</textarea>
                    </div>

                    {{-- PRODUTO EM DESTAQUE --}}
                    <div class="mt-6">
                        <div class="rounded-lg border border-yellow-300 bg-yellow-100 dark:bg-yellow-900/30 p-5">
                            <label class="flex items-start gap-4 cursor-pointer">
                                <input
                                    type="checkbox"
                                    id="is_featured"
                                    name="is_featured"
                                    value="1"
                                    {{ old('is_featured', $product->is_featured) ? 'checked' : '' }}
                                    class="mt-1 rounded border-gray-300 text-yellow-500 shadow-sm focus:ring-yellow-500">

                                <div>
                                    <h4 class="font-bold text-yellow-700 dark:text-yellow-300">
                                        ★ Produto em Destaque
                                    </h4>

                                    <p class="mt-1 text-sm text-yellow-700 dark:text-yellow-200">
                                        Os anúncios destacados aparecem primeiro na Dashboard dos clientes,
                                        aumentando significativamente sua visibilidade.
                                    </p>
                                </div>
                            </label>
                        </div>
                    </div>

                    {{-- CUPOM --}}
                    @php($hasCoupon = old(
                    'has_coupon',
                    !empty($product->cupom_description) ||
                    !empty($product->value_discount)
                    ))

                    <div class="mt-6 rounded-lg border border-yellow-300 bg-yellow-100 dark:bg-yellow-900/30 p-5">

                        <label class="flex items-start gap-4 cursor-pointer">
                            <input
                                type="checkbox"
                                name="has_coupon"
                                id="has_coupon"
                                value="1"
                                {{ $hasCoupon ? 'checked' : '' }}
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

                        {{-- Campos do cupom --}}
                        <div id="coupon_inputs" class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4 {{ $hasCoupon ? '' : 'hidden' }} pt-3 border-t border-yellow-300/40">

                            <div>
                                <label class="block text-xs font-semibold text-yellow-800 dark:text-yellow-200 mb-1">
                                    Nome/Código do Cupom
                                </label>

                                <input
                                    type="text"
                                    name="cupom_description"
                                    id="cupom_description"
                                    placeholder="Ex: DESCONTO10"
                                    value="{{ old('cupom_description', $product->cupom_description) }}"
                                    class="w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-900 dark:text-white text-sm focus:border-yellow-500 focus:ring-yellow-500 uppercase">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-yellow-800 dark:text-yellow-200 mb-1">
                                    Valor do Desconto (R$)
                                </label>

                                <input
                                    type="number"
                                    step="0.01"
                                    name="value_discount"
                                    id="value_discount"
                                    placeholder="Ex: 15.00"
                                    value="{{ old('value_discount', $product->value_discount) }}"
                                    class="w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-900 dark:text-white text-sm focus:border-yellow-500 focus:ring-yellow-500">
                            </div>

                        </div>

                    </div>

                    {{-- BOTÕES DE AÇÃO --}}
                    <div class="flex justify-end gap-3 mt-8 pt-6 border-t border-gray-200 dark:border-gray-700">

                        <a href="{{ route('seller.index') }}"
                            class="px-6 py-3 bg-gray-600 text-white rounded-md font-semibold hover:bg-gray-700 transition inline-flex items-center justify-center text-center">
                            Cancelar
                        </a>

                        <button type="submit"
                            class="px-6 py-3 bg-indigo-600 text-white rounded-md font-semibold hover:bg-indigo-700 transition inline-flex items-center justify-center text-center">
                            Atualizar Anúncio
                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

</x-app-layout>

{{-- SCRIPT DO CUPOM --}}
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

{{-- SCRIPT DE IMAGENS (MÁX. 10 IMAGENS) --}}
<script>
    const inputImages = document.getElementById('images');
    const previewContainer = document.getElementById('image-preview');
    const titleImages = document.getElementById('images-title');
    const existingImages = JSON.parse(previewContainer.dataset.existingImages || '[]');
    const MAX_IMAGES = 10;

    const selectedFiles = new DataTransfer();

    inputImages?.addEventListener('change', function() {
        const newFiles = Array.from(this.files);

        for (const file of newFiles) {
            if (existingImages.length + selectedFiles.items.length < MAX_IMAGES) {
                selectedFiles.items.add(file);
            } else {
                alert(`Você pode enviar no máximo ${MAX_IMAGES} imagens!`);
                break;
            }
        }

        this.files = selectedFiles.files;
        renderPreview();
    });

    function renderPreview() {
        previewContainer.replaceChildren();

        if (existingImages.length + selectedFiles.files.length > 0) {
            titleImages?.classList.remove('hidden');
        } else {
            titleImages?.classList.add('hidden');
        }

        existingImages.forEach((path, index) => {
            const card = createImageCard(
                `{{ asset('storage') }}/${path}`,
                path,
                () => removeExistingImage(index)
            );
            previewContainer.appendChild(card);
        });

        Array.from(selectedFiles.files).forEach((file, index) => {
            const card = createImageCard(
                URL.createObjectURL(file),
                file.name,
                () => removeImage(index)
            );
            card.querySelector('img').addEventListener('load', (event) => URL.revokeObjectURL(event.target.src));
            previewContainer.appendChild(card);
        });

        updateRetainedImages();
    }

    function createImageCard(src, alt, onRemove) {
        const card = document.createElement('div');
        card.className = 'relative aspect-square w-full rounded-lg overflow-hidden border border-indigo-200 dark:border-indigo-700 bg-gray-100 dark:bg-gray-900 shadow-sm group';

        const image = document.createElement('img');
        image.src = src;
        image.alt = alt;
        image.className = 'w-full h-full object-cover';

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.title = 'Remover imagem';
        removeBtn.className = 'absolute top-2 right-2 bg-red-600 hover:bg-red-700 text-white p-1 rounded-full text-xs transition shadow-md focus:outline-none';
        removeBtn.innerHTML = `
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        `;
        removeBtn.addEventListener('click', (event) => {
            event.stopPropagation();
            onRemove();
        });

        card.appendChild(image);
        card.appendChild(removeBtn);
        return card;
    }

    function removeExistingImage(index) {
        existingImages.splice(index, 1);
        renderPreview();
    }

    function updateRetainedImages() {
        document.querySelectorAll('input[name="existing_images[]"]').forEach((input) => input.remove());

        existingImages.forEach((path) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'existing_images[]';
            input.value = path;
            inputImages.form.appendChild(input);
        });
    }

    function removeImage(index) {
        selectedFiles.items.remove(index);
        inputImages.files = selectedFiles.files;
        renderPreview();
    }

    renderPreview();
</script>