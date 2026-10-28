<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-900">Banners da vitrine</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @include('admin.partials.navigation', ['active' => 'banners'])

            @if (session('status'))
            <p class="rounded-md border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
            @endif

            @if ($errors->any())
            <div class="rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">
                <p class="font-semibold">Não foi possível salvar o banner:</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            <div class="rounded-md border border-indigo-100 bg-indigo-50 p-4 text-sm text-indigo-900">
                Os banners aparecem nas laterais da vitrine em telas grandes. Use imagens em proporção 4:3; no layout de referência, cada espaço fica em torno de 230 × 173 px. Em telas menores, as laterais ficam ocultas.
            </div>

            <div class="grid gap-5 lg:grid-cols-2">
                @foreach (\App\Models\DashboardBanner::POSITIONS as $position => $label)
                @php $banner = $banners->get($position); @endphp
                <section class="rounded-md border border-gray-200 bg-white p-5 shadow-sm">
                    <div class="mb-4 flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-semibold text-gray-900">{{ $label }}</h3>
                            <p class="mt-1 text-xs text-gray-500">Espaço fixo da vitrine</p>
                        </div>
                        @if ($banner)
                        <span @class(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-100 text-emerald-800' => $banner->is_active, 'bg-gray-100 text-gray-600' => ! $banner->is_active])>
                            {{ $banner->is_active ? 'Ativo' : 'Inativo' }}
                        </span>
                        @endif
                    </div>

                    @if ($banner)
                    <img src="{{ asset('storage/' . $banner->image_path) }}" alt="{{ $banner->description }}" class="mb-4 aspect-[4/3] w-full rounded-md border border-gray-200 object-cover">
                    @endif

                    <form method="POST" action="{{ route('admin.banners.save', $position) }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        @method('PUT')

                        <div>
                            <label for="image-{{ $position }}" class="mb-1 block text-sm font-medium text-gray-700">Imagem {{ $banner ? '(opcional para manter a atual)' : '' }}</label>
                            <input id="image-{{ $position }}" type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-semibold hover:file:bg-gray-200">
                            <p class="mt-1 text-xs text-gray-500">JPG, PNG ou WEBP; até 5 MB.</p>
                        </div>

                        <div>
                            <label for="description-{{ $position }}" class="mb-1 block text-sm font-medium text-gray-700">Descrição</label>
                            <input id="description-{{ $position }}" name="description" value="{{ $banner?->description }}" required maxlength="255" class="w-full rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label for="category-{{ $position }}" class="mb-1 block text-sm font-medium text-gray-700">Categoria do banner</label>
                            <select id="category-{{ $position }}" name="category_id" required class="w-full rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Selecione uma categoria</option>
                                @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((int) $banner?->category_id === (int) $category->id)>{{ $category->nome }} ({{ $category->type === 'service' ? 'serviços' : 'produtos' }})</option>
                                @endforeach
                            </select>
                        </div>

                        <label class="flex items-center gap-2 text-sm text-gray-700">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" @checked($banner?->is_active ?? true) class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                            Exibir este banner na vitrine
                        </label>

                        <button class="w-full rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            {{ $banner ? 'Salvar alterações' : 'Cadastrar banner' }}
                        </button>
                    </form>

                    @if ($banner)
                    <form method="POST" action="{{ route('admin.banners.destroy', $position) }}" class="mt-3" onsubmit="return confirm('Remover o banner deste espaço?')">
                        @csrf
                        @method('DELETE')
                        <button class="w-full rounded-md border border-red-200 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">Remover banner</button>
                    </form>
                    @endif
                </section>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
