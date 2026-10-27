<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-900">Perfil do usuário</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-6xl space-y-6 px-4 sm:px-6 lg:px-8">
            @include('admin.partials.navigation', ['active' => 'users'])

            <section class="rounded-md border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase text-gray-500">Usuário #{{ $user->id }}</p>
                        <h1 class="mt-1 text-2xl font-bold text-gray-900">{{ $user->name }}</h1>
                        <p class="mt-1 text-sm text-gray-600">{{ $user->email }}</p>
                        <p class="mt-2 text-xs text-gray-500">Cadastro: {{ $user->created_at->format('d/m/Y H:i') }}</p>
                    </div>
                    <div class="text-sm">
                        <span class="font-medium">{{ $user->is_admin ? 'Admin' : ($user->sellerProfile ? 'Seller' : 'Cliente') }}</span>
                        <span class="mx-2 text-gray-300">|</span>
                        @if ($user->suspended_at)
                        <span class="font-semibold text-red-700">Suspenso</span>
                        @else
                        <span class="font-semibold text-emerald-700">Ativo</span>
                        @endif
                    </div>
                </div>
                @if ($user->suspension_reason)
                <p class="mt-4 rounded-md bg-red-50 p-3 text-sm text-red-800">Motivo da suspensão: {{ $user->suspension_reason }}</p>
                @endif
            </section>

            <section class="rounded-md border border-gray-200 bg-white shadow-sm">
                <h3 class="border-b border-gray-200 px-5 py-4 font-semibold text-gray-900">Produtos ({{ $products->count() }})</h3>
                <ul class="divide-y divide-gray-100">
                    @forelse ($products as $product)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm">
                        <span class="font-medium text-gray-800">{{ $product->name }} <span class="font-normal text-gray-500">#{{ $product->id }}</span></span>
                        <span class="text-gray-500">{{ $product->status }} · R$ {{ number_format((float) $product->price, 2, ',', '.') }}</span>
                    </li>
                    @empty
                    <li class="px-5 py-5 text-sm text-gray-500">Nenhum produto cadastrado.</li>
                    @endforelse
                </ul>
            </section>

            <section class="rounded-md border border-gray-200 bg-white shadow-sm">
                <h3 class="border-b border-gray-200 px-5 py-4 font-semibold text-gray-900">Serviços ({{ $services->count() }})</h3>
                <ul class="divide-y divide-gray-100">
                    @forelse ($services as $service)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm">
                        <span class="font-medium text-gray-800">{{ $service->name }} <span class="font-normal text-gray-500">#{{ $service->id }}</span></span>
                        <span class="text-gray-500">R$ {{ number_format((float) $service->price, 2, ',', '.') }}</span>
                    </li>
                    @empty
                    <li class="px-5 py-5 text-sm text-gray-500">Nenhum serviço cadastrado.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
</x-app-layout>