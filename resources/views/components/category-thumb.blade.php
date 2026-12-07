{{-- Uploaded image first, then the chosen icon (same order as the home category cards). `$category` is a CategoryResource array. --}}
@props(['category'])

<span {{ $attributes->twMerge('relative flex size-7 shrink-0 items-center justify-center overflow-hidden rounded-md bg-secondary text-primary') }}>
    @if (filled($category['image'] ?? null))
        <x-remote-image :src="$category['image']" alt="" sizes="28px" />
    @elseif (! empty($category['icon_nodes']))
        <x-icon-glyph :nodes="$category['icon_nodes']" class="size-4" />
    @else
        <x-lucide-layout-grid class="size-3.5 opacity-60" />
    @endif
</span>
