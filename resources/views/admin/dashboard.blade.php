<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-900">Administração</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @include('admin.partials.navigation', ['active' => 'dashboard'])

            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Resumo do sistema">
                @foreach ([
                ['label' => 'Usuários', 'value' => $usersCount],
                ['label' => 'Usuários suspensos', 'value' => $suspendedUsersCount],
                ['label' => 'Anúncios ativos', 'value' => $activeAnnouncementsCount],
                ['label' => 'Destaques vigentes', 'value' => $featuredCount],
                ] as $stat)
                <div class="rounded-md border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">{{ $stat['label'] }}</p>
                    <p class="mt-2 text-3xl font-semibold text-gray-900">{{ number_format($stat['value']) }}</p>
                </div>
                @endforeach
            </section>

            <section class="rounded-md border border-gray-200 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
                    <div>
                        <h3 class="font-semibold text-gray-900">Erros recentes</h3>
                        <p class="mt-1 text-sm text-gray-500">Mensagens redigidas do log da aplicação.</p>
                    </div>
                    <a href="{{ route('admin.logs', ['level' => 'ERROR']) }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">Ver logs</a>
                </div>
                @if (count($recentErrors))
                <ul class="divide-y divide-gray-100">
                    @foreach ($recentErrors as $entry)
                    <li class="grid gap-1 px-5 py-3 sm:grid-cols-[180px_100px_minmax(0,1fr)] sm:items-start">
                        <time class="text-xs text-gray-500">{{ $entry['timestamp'] }}</time>
                        <span class="text-xs font-bold text-red-700">{{ $entry['level'] }}</span>
                        <p class="break-words text-sm text-gray-800">{{ $entry['message'] }}</p>
                    </li>
                    @endforeach
                </ul>
                @else
                <p class="px-5 py-8 text-center text-sm text-gray-500">Nenhum erro encontrado nos logs recentes.</p>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>