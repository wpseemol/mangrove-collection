{{-- Heading plus a slider or grid; shared by the "popular" and "new arrivals" rows. `$row` comes from `Home::productRow()`. --}}
@props(['row'])

@php
    $section = $row['section'];
    $products = $row['products'];
@endphp

@if ($section['enabled'] && count($products) > 0)
    <div class="container mt-20">
        <x-section-heading :eyebrow="$section['eyebrow']" :title="$section['title']" :subtitle="$section['subtitle']" align="left">
            @if (filled($section['link_label']))
                <a href="{{ route('shop', ['sort' => $row['sort']]) }}" wire:navigate class="inline-flex shrink-0 items-center gap-1 text-sm font-semibold text-primary hover:underline">
                    {{ $section['link_label'] }} <x-lucide-arrow-right class="size-4" />
                </a>
            @endif
        </x-section-heading>
        @if ($row['slider'])
            <x-home.product-slider :products="$products" :rows="$row['rows']" :delay-seconds="$row['delay_seconds']" />
        @else
            <x-product-grid :products="$products" />
        @endif
    </div>
@endif
