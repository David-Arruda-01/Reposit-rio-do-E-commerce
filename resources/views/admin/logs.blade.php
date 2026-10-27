<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-900">Logs da aplicação</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @include('admin.partials.navigation', ['active' => 'logs'])

            <form method="GET" action="{{ route('admin.logs') }}" class="grid gap-3 rounded-md border border-gray-200 bg-white p-4 sm:grid-cols-[170px_180px_180px_auto]">
                <select name="level" aria-label="Severidade" class="rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Todos os níveis</option>
                    @foreach (['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY', 'WARNING', 'NOTICE', 'INFO', 'DEBUG'] as $level)
                    <option value="{{ $level }}" @selected(($filters['level'] ?? '' )===$level)>{{ $level }}</option>
                    @endforeach
                </select>
                <label class="text-xs text-gray-500">De
                    <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                </label>
                <label class="text-xs text-gray-500">Até
                    <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                </label>
                <button class="self-end rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-800">Filtrar</button>
            </form>

            <section class="overflow-hidden rounded-md border border-gray-200 bg-white shadow-sm">
                <ul class="divide-y divide-gray-100">
                    @forelse ($logs as $entry)
                    <li class="grid gap-2 px-5 py-4 sm:grid-cols-[180px_110px_minmax(0,1fr)] sm:items-start">
                        <time class="text-xs text-gray-500">{{ $entry['timestamp'] }}</time>
                        <span @class([ 'text-xs font-bold' , 'text-red-700'=> in_array($entry['level'], ['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'], true),
                            'text-amber-700' => $entry['level'] === 'WARNING',
                            'text-gray-600' => ! in_array($entry['level'], ['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY', 'WARNING'], true),
                            ])>{{ $entry['level'] }}</span>
                        <p class="break-words text-sm text-gray-800">{{ $entry['message'] }}</p>
                    </li>
                    @empty
                    <li class="px-5 py-10 text-center text-sm text-gray-500">Nenhum registro corresponde aos filtros.</li>
                    @endforelse
                </ul>
                <div class="border-t border-gray-200 px-4 py-3">{{ $logs->links() }}</div>
            </section>
        </div>
    </div>
</x-app-layout>