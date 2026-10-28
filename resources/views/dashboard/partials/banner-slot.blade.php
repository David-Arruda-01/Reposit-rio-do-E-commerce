<div @class(['relative aspect-[4/3] overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm', 'invisible' => ! $banner])>
    @if ($banner)
    <img src="{{ asset('storage/' . $banner->image_path) }}" alt="{{ $banner->description }}" loading="lazy" class="absolute inset-0 h-full w-full object-cover">
    <div class="absolute inset-x-0 bottom-0 space-y-2 bg-gradient-to-t from-gray-950/95 via-gray-950/80 to-transparent px-3 pb-3 pt-10">
        <p class="line-clamp-2 text-sm font-semibold text-white">{{ $banner->description }}</p>
        <a href="{{ route('dashboard', ['category_id' => $banner->category_id]) }}" class="block rounded-md bg-indigo-600 px-3 py-2 text-center text-xs font-semibold text-white hover:bg-indigo-700">
            Ver {{ $banner->category->nome }}
        </a>
    </div>
    @endif
</div>
