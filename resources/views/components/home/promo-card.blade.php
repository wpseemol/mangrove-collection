{{-- Text card shown beside the hero when no side banner is uploaded. --}}
@props(['promo', 'index' => 0])

@php
    $styles = [
        ['icon' => 'sparkles', 'class' => 'from-[#f3ead3] to-[#e9dcb5] text-[#5b4410]'],
        ['icon' => 'tag', 'class' => 'from-[#eaf3ee] to-[#d3e8dc] text-[#0d4a36]'],
    ];
    $style = $styles[$index % count($styles)];
    $href = ($promo['link_url'] ?? '') ?: '/shop';
@endphp

<a
    href="{{ $href }}"
    @if (\App\Support\HomeContent::isSitePath($href)) wire:navigate @endif
    @class(['group relative flex h-full min-h-36 flex-col justify-between overflow-hidden bg-linear-to-br p-4 sm:min-h-40 sm:p-6', $style['class']])
>
    <x-dynamic-component :component="'lucide-'.$style['icon']" class="absolute -right-4 -bottom-4 size-24 opacity-10 transition-transform duration-500 group-hover:scale-110 sm:size-32" />
    <p class="text-[10px] font-semibold tracking-[0.18em] uppercase opacity-70 sm:text-xs">{{ $promo['eyebrow'] ?? '' }}</p>
    <div>
        <p class="font-heading text-lg font-semibold sm:text-2xl">{{ $promo['title'] ?? '' }}</p>
        @if (filled($promo['link_label'] ?? null))
            <p class="mt-2 inline-flex items-center gap-1 text-sm font-medium">
                {{ $promo['link_label'] }}
                <x-lucide-arrow-right class="size-4 transition-transform group-hover:translate-x-1" />
            </p>
        @endif
    </div>
</a>
