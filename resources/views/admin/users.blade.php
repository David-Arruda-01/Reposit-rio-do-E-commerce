<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-900">Usuários</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @include('admin.partials.navigation', ['active' => 'users'])

            @if (session('status'))
            <p class="rounded-md border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
            @endif

            <form method="GET" action="{{ route('admin.users') }}" class="grid gap-3 rounded-md border border-gray-200 bg-white p-4 sm:grid-cols-[minmax(0,1fr)_170px_170px_auto]">
                <label class="sr-only" for="user-query">Buscar usuário</label>
                <input id="user-query" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nome ou email" class="rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                <select name="type" aria-label="Tipo de usuário" class="rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="all">Todos os tipos</option>
                    <option value="seller" @selected(($filters['type'] ?? '' )==='seller' )>Sellers</option>
                    <option value="customer" @selected(($filters['type'] ?? '' )==='customer' )>Clientes</option>
                    <option value="admin" @selected(($filters['type'] ?? '' )==='admin' )>Admins</option>
                </select>
                <select name="status" aria-label="Status da conta" class="rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Todos os status</option>
                    <option value="active" @selected(($filters['status'] ?? '' )==='active' )>Ativos</option>
                    <option value="suspended" @selected(($filters['status'] ?? '' )==='suspended' )>Suspensos</option>
                </select>
                <button class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-800">Filtrar</button>
            </form>

            <div class="overflow-x-auto rounded-md border border-gray-200 bg-white shadow-sm">
                <table class="min-w-[850px] w-full text-left text-sm">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Usuário</th>
                            <th class="px-4 py-3">Tipo</th>
                            <th class="px-4 py-3">Anúncios</th>
                            <th class="px-4 py-3">Conta</th>
                            <th class="px-4 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($users as $user)
                        <tr>
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.users.show', $user) }}" class="font-semibold text-indigo-700 hover:underline">{{ $user->name }}</a>
                                <p class="mt-1 text-xs text-gray-500">{{ $user->email }}</p>
                            </td>
                            <td class="px-4 py-3 text-gray-700">{{ $user->is_admin ? 'Admin' : ($user->sellerProfile ? 'Seller' : 'Cliente') }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $user->products_count + $user->services_count }}</td>
                            <td class="px-4 py-3">
                                @if ($user->suspended_at)
                                <span class="font-semibold text-red-700">Suspensa</span>
                                @else
                                <span class="text-emerald-700">Ativa</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                @if (! $user->is_admin && $user->id !== auth()->id())
                                @if ($user->suspended_at)
                                <form method="POST" action="{{ route('admin.users.restore', $user) }}">
                                    @csrf
                                    <button class="rounded-md border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">Reativar</button>
                                </form>
                                @else
                                <form method="POST" action="{{ route('admin.users.suspend', $user) }}" class="ml-auto flex max-w-xs flex-col items-end gap-2">
                                    @csrf
                                    <input name="reason" required maxlength="500" placeholder="Motivo" aria-label="Motivo da suspensão" class="w-full rounded-md border-gray-300 text-xs focus:border-red-500 focus:ring-red-500">
                                    <button class="rounded-md border border-red-300 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">Suspender</button>
                                </form>
                                @endif
                                @else
                                <span class="text-xs text-gray-400">Protegido</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-gray-500">Nenhum usuário encontrado.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="border-t border-gray-200 px-4 py-3">{{ $users->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>