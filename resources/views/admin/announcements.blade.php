<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-900">Moderação de anúncios</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @include('admin.partials.navigation', ['active' => 'announcements'])

            @if (session('status'))
            <p class="rounded-md border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
            @endif

            <form method="GET" action="{{ route('admin.announcements') }}" class="grid gap-3 rounded-md border border-gray-200 bg-white p-4 sm:grid-cols-[minmax(0,1fr)_170px_170px_auto]">
                <label class="sr-only" for="announcement-query">Buscar anúncio ou seller</label>
                <input id="announcement-query" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Anúncio, seller ou email" class="rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                <select name="type" aria-label="Tipo de anúncio" class="rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Todos os tipos</option>
                    <option value="product" @selected(($filters['type'] ?? '' )==='product' )>Produtos</option>
                    <option value="service" @selected(($filters['type'] ?? '' )==='service' )>Serviços</option>
                </select>
                <select name="status" aria-label="Status do anúncio" class="rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Todos os status</option>
                    <option value="active" @selected(($filters['status'] ?? '' )==='active' )>Ativos</option>
                    <option value="inactive" @selected(($filters['status'] ?? '' )==='inactive' )>Inativos</option>
                    <option value="suspended" @selected(($filters['status'] ?? '' )==='suspended' )>Suspensos</option>
                </select>
                <button class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-800">Filtrar</button>
            </form>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            @forelse ($announcements as $item)
                            @php
                                $imagePaths = is_array($item->images)
                                    ? $item->images
                                    : json_decode($item->images ?: '[]', true);
                                $imagePaths = is_array($imagePaths) ? array_values(array_filter($imagePaths)) : [];
                                if ($imagePaths === [] && $item->image) {
                                    $imagePaths = [$item->image];
                                }
                            @endphp
                            <article class="flex min-w-0 flex-col overflow-hidden rounded-md border border-gray-200 bg-white shadow-sm">
                                @if ($imagePaths !== [])
                                <div class="flex h-40 gap-1 overflow-x-auto bg-gray-100 p-1">
                                    @foreach ($imagePaths as $imagePath)
                                    <a href="{{ asset('storage/' . $imagePath) }}" target="_blank" rel="noopener noreferrer" aria-label="Abrir imagem do anúncio {{ $item->name }}" class="h-full shrink-0">
                                        <img
                                            src="{{ asset('storage/' . $imagePath) }}"
                                            alt="{{ $item->name }}"
                                            loading="lazy"
                                            class="h-full max-w-[240px] rounded object-cover">
                                    </a>
                                    @endforeach
                                </div>
                                @else
                                <div class="flex h-40 items-center justify-center bg-gray-100 text-sm text-gray-400">Sem imagem</div>
                                @endif

                                <div class="flex flex-1 flex-col gap-3 p-4">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <h3 class="break-words font-semibold text-gray-900">{{ $item->name }} <span class="font-normal text-gray-500">#{{ $item->id }}</span></h3>
                                            <p class="mt-1 text-xs text-gray-500">{{ $item->announcement_type === 'product' ? 'Produto' : 'Serviço' }} · {{ \Illuminate\Support\Carbon::parse($item->created_at)->format('d/m/Y H:i') }}</p>
                                        </div>
                                        @if ($item->admin_suspended_at)
                                        <span class="shrink-0 rounded-full bg-red-100 px-2 py-1 text-xs font-semibold text-red-700">Suspenso</span>
                                        @else
                                        <span @class(['shrink-0 rounded-full px-2 py-1 text-xs font-semibold', 'bg-emerald-100 text-emerald-700' => $item->publication_status === 'ativo', 'bg-gray-100 text-gray-600' => $item->publication_status !== 'ativo'])>
                                            {{ $item->publication_status === 'ativo' ? 'Ativo' : 'Inativo' }}
                                        </span>
                                        @endif
                                    </div>

                                    <p class="line-clamp-3 min-h-[3.75rem] text-sm text-gray-600">{{ $item->description ?: 'Sem descrição.' }}</p>
                                    <p class="text-sm font-semibold text-gray-900">R$ {{ number_format((float) $item->price, 2, ',', '.') }}</p>

                                    <div class="border-t border-gray-100 pt-3">
                                        <a href="{{ route('admin.users.show', $item->seller_user_id) }}" class="font-medium text-indigo-700 hover:underline">{{ $item->seller_name }}</a>
                                        <p class="break-all text-xs text-gray-500">{{ $item->seller_email }}</p>
                                    </div>

                                    @if ($item->admin_suspension_reason)
                                    <p class="break-words rounded bg-red-50 p-2 text-xs text-red-700">{{ $item->admin_suspension_reason }}</p>
                                    @endif

                                    <div class="mt-auto border-t border-gray-100 pt-3">
                                        @if ($item->admin_suspended_at)
                                        <form method="POST" action="{{ route('admin.announcements.restore', ['type' => $item->announcement_type, 'announcement' => $item->id]) }}">
                                            @csrf
                                            <button class="w-full rounded-md border border-gray-300 px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50">Restaurar anúncio</button>
                                        </form>
                                        @else
                                        <form method="POST" action="{{ route('admin.announcements.suspend', ['type' => $item->announcement_type, 'announcement' => $item->id]) }}" class="space-y-2">
                                            @csrf
                                            <label class="block">
                                                <span class="sr-only">Motivo da suspensão</span>
                                                <input name="reason" required maxlength="500" placeholder="Motivo da suspensão" class="w-full rounded-md border-gray-300 text-xs focus:border-red-500 focus:ring-red-500">
                                            </label>
                                            <button class="w-full rounded-md border border-red-300 px-3 py-2 text-xs font-semibold text-red-700 hover:bg-red-50">Suspender anúncio</button>
                                        </form>
                                        @endif
                                    </div>
                                </div>
                            </article>
                            @empty
                            <p class="col-span-full rounded-md border border-gray-200 bg-white px-4 py-10 text-center text-sm text-gray-500">Nenhum anúncio encontrado.</p>
                            @endforelse
            </div>
            <div class="rounded-md border border-gray-200 bg-white px-4 py-3">{{ $announcements->links() }}</div>
        </div>
    </div>
</x-app-layout>