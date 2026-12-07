{{--
    Category card linking to the filtered shop. `$category` is a CategoryResource array.
    Grid used around tiles: "grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6".
--}}
@props(['category'])

<a href="{{ route('shop', ['category' => $category['slug']]) }}" wire:navigate {{ $attributes->twMerge('group flex flex-col overflow-hidden rounded-2xl border bg-card transition-all hover:-translate-y-0.5 hover:border-primary/20 hover:shadow-lg hover:shadow-black/5') }}>
    <span class="relative block aspect-[4/3] overflow-hidden bg-muted">
        @if (empty($category['image']) && ! empty($category['icon_nodes']))
            <span class="flex size-full items-center justify-center bg-secondary text-primary">
                <x-icon-glyph :nodes="$category['icon_nodes']" stroke-width="1.5" class="size-14 transition-transform duration-500 group-hover:scale-110" />
            </span>
        @else
            <x-remote-image :src="$category['image']" :alt="$category['name']" sizes="(max-width: 640px) 50vw, 240px" class="transition-transform duration-500 group-hover:scale-105" />
        @endif
    </span>
    <span class="flex items-center justify-between gap-2 p-3.5">
        <span class="min-w-0">
            <span class="block truncate text-sm font-semibold text-foreground group-hover:text-primary">{{ $category['name'] }}</span>
            @isset($category['products_count'])
                <span class="block text-xs text-muted-foreground">{{ $category['products_count'] }} product{{ $category['products_count'] === 1 ? '' : 's' }}</span>
            @endisset
        </span>
        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-secondary text-primary transition-colors group-hover:bg-primary group-hover:text-white">
            <x-lucide-arrow-up-right class="size-4" />
        </span>
    </span>
</a>
