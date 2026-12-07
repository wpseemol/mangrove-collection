@props(['category'])

<span {{ $attributes->twMerge('inline-flex items-center gap-1.5 rounded-full bg-secondary px-2.5 py-1 text-[11px] font-semibold tracking-wide text-primary uppercase') }}>
    @if (! empty($category['icon_nodes']))
        <x-icon-glyph :nodes="$category['icon_nodes']" class="size-3.5" />
    @endif
    {{ $category['name'] }}
</span>
