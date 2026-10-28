<nav class="overflow-x-auto border-b border-gray-200" aria-label="Navegação administrativa">
    <div class="flex min-w-max gap-6">
        @foreach ([
        'dashboard' => ['label' => 'Visão geral', 'route' => 'admin.dashboard'],
        'announcements' => ['label' => 'Anúncios', 'route' => 'admin.announcements'],
        'banners' => ['label' => 'Banners', 'route' => 'admin.banners'],
        'users' => ['label' => 'Usuários', 'route' => 'admin.users'],
        'logs' => ['label' => 'Logs', 'route' => 'admin.logs'],
        ] as $key => $item)
        <a href="{{ route($item['route']) }}" @class([ 'border-b-2 px-1 pb-3 text-sm font-semibold' , 'border-indigo-600 text-indigo-700'=> $active === $key,
            'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-800' => $active !== $key,
            ])>
            {{ $item['label'] }}
        </a>
        @endforeach
    </div>
</nav>