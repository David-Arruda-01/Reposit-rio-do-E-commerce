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

            <div class="overflow-hidden rounded-md border border-gray-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-[1050px] w-full text-left text-sm">
                        <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                            <tr>
                                <th class="px-4 py-3">Anúncio</th>
                                <th class="px-4 py-3">Seller</th>
                                <th class="px-4 py-3">Tipo / Status</th>
                                <th class="px-4 py-3">Criado</th>
                                <th class="px-4 py-3 text-right">Moderação</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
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
                            <tr class="align-top">
                                <td class="max-w-lg px-4 py-4">
                                    <div class="flex min-w-0 items-start gap-3">
                                        @if ($imagePaths !== [])
                                            <div class="flex w-28 shrink-0 gap-1.5 overflow-x-auto pb-1">
                                                @foreach ($imagePaths as $imagePath)
                                                    <a href="{{ asset('storage/' . $imagePath) }}" target="_blank" rel="noopener noreferrer" aria-label="Abrir imagem do anúncio {{ $item->name }}">
                                                        <img
                                                            src="{{ asset('storage/' . $imagePath) }}"
                                                            alt="{{ $item->name }}"
                                                            loading="lazy"
                                                            class="h-14 w-10 rounded border border-gray-200 object-cover shadow-sm">
                                                    </a>
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="flex h-14 w-10 shrink-0 items-center justify-center rounded bg-gray-100 text-center text-[9px] leading-tight text-gray-400">Sem<br>foto</div>
                                        @endif
                                        <div class="min-w-0">
                                            <p class="break-words font-semibold text-gray-900">{{ $item->name }} <span class="font-normal text-gray-500">#{{ $item->id }}</span></p>
                                            <p class="mt-1 line-clamp-2 text-xs text-gray-500">{{ $item->description }}</p>
                                            <p class="mt-1 text-xs font-medium text-gray-700">R$ {{ number_format((float) $item->price, 2, ',', '.') }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <a href="{{ route('admin.users.show', $item->seller_user_id) }}" class="font-medium text-indigo-700 hover:underline">{{ $item->seller_name }}</a>
                                    <p class="mt-1 text-xs text-gray-500">{{ $item->seller_email }}</p>
                                </td>
                                <td class="px-4 py-4">
                                    <p>{{ $item->announcement_type === 'product' ? 'Produto' : 'Serviço' }}</p>
                                    @if ($item->admin_suspended_at)
                                    <span class="mt-1 inline-block text-xs font-semibold text-red-700">Suspenso</span>
                                    @else
                                    <span class="mt-1 inline-block text-xs text-gray-500">{{ $item->publication_status === 'ativo' ? 'Ativo' : 'Inativo' }}</span>
                                    @endif
                                    @if ($item->admin_suspension_reason)
                                    <p class="mt-1 max-w-xs break-words text-xs text-red-700">{{ $item->admin_suspension_reason }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-xs text-gray-500">{{ \Illuminate\Support\Carbon::parse($item->created_at)->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-4">
                                    <div class="flex flex-col items-end gap-2">
                                        @if ($item->admin_suspended_at)
                                        <form method="POST" action="{{ route('admin.announcements.restore', ['type' => $item->announcement_type, 'announcement' => $item->id]) }}">
                                            @csrf
                                            <button class="rounded-md border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">Restaurar</button>
                                        </form>
                                        @else
                                        <form method="POST" action="{{ route('admin.announcements.suspend', ['type' => $item->announcement_type, 'announcement' => $item->id]) }}" class="flex w-64 flex-col items-end gap-2">
                                            @csrf
                                            <label class="w-full">
                                                <span class="sr-only">Motivo da suspensão</span>
                                                <input name="reason" required maxlength="500" placeholder="Motivo da suspensão" class="w-full rounded-md border-gray-300 text-xs focus:border-red-500 focus:ring-red-500">
                                            </label>
                                            <button class="rounded-md border border-red-300 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">Suspender anúncio</button>
                                        </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-sm text-gray-500">Nenhum anúncio encontrado.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-gray-200 px-4 py-3">{{ $announcements->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>