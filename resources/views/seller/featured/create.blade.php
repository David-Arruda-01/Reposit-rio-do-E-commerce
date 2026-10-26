<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Destacar anúncio</h2>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-3xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                <p class="text-xs font-semibold uppercase text-yellow-700">{{ $announcementType === 'product' ? 'Produto' : 'Serviço' }}</p>
                <h1 class="mt-1 text-2xl font-bold text-gray-900">{{ $announcement->name }}</h1>
                <p class="mt-2 text-sm text-gray-600">O destaque será aplicado somente a este anúncio.</p>

                @if ($activePayment)
                    <p class="mt-4 rounded-md border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">
                        Destaque ativo até {{ $activePayment->expires_at->format('d/m/Y H:i') }}. Uma nova aprovação estenderá esse prazo.
                    </p>
                @endif

                <form method="POST" action="{{ route('seller.featured.store', ['type' => $announcementType, 'announcement' => $announcement->id]) }}" class="mt-6">
                    @csrf
                    <fieldset>
                        <legend class="text-sm font-semibold text-gray-800">Escolha o período</legend>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            @foreach ($plans as $key => $plan)
                                <label class="flex cursor-pointer items-center justify-between gap-3 rounded-md border border-gray-300 p-4 hover:border-yellow-500">
                                    <span class="flex items-center gap-3">
                                        <input type="radio" name="plan" value="{{ $key }}" @checked($loop->first) required class="border-gray-300 text-yellow-600 focus:ring-yellow-500">
                                        <span class="font-medium text-gray-900">{{ $plan['label'] }}</span>
                                    </span>
                                    <span class="font-bold text-gray-900">R$ {{ number_format($plan['price'], 2, ',', '.') }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('plan')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <div class="mt-6 flex justify-end gap-3 border-t border-gray-200 pt-5">
                        <a href="{{ route('seller.index') }}" class="rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Cancelar</a>
                        <button type="submit" class="rounded-md bg-yellow-500 px-4 py-2 text-sm font-semibold text-gray-950 hover:bg-yellow-400">Continuar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>