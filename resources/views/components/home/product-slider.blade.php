{{--
    Product carousel. One row slides card by card; several rows slide a page at a time. Pages are rendered
    for five columns (the widest grid) and regrouped for the current breakpoint by `productSlider`.
--}}
@props(['products' => [], 'rows' => 1, 'delaySeconds' => 0])

@php
    $perSlide = $rows === 1 ? 1 : 5 * $rows;
    $pages = array_chunk($products, $perSlide);
    $options = ['rows' => $rows, 'loop' => count($products) > 1, 'autoplay' => $delaySeconds * 1000];
@endphp

<div
    x-data="productSlider({{ Js::from($options) }})"
    x-on:keydown.left.prevent="prev"
    x-on:keydown.right.prevent="next"
    {{ $attributes->twMerge('relative') }}
    role="region"
    aria-roledescription="carousel"
    data-slot="carousel"
>
    <div x-ref="viewport" class="overflow-hidden" data-slot="carousel-content">
        <div x-ref="track" class="-ml-3 flex sm:-ml-4 md:-ml-5">
            @if ($rows === 1)
                @foreach ($products as $product)
                    <div role="group" aria-roledescription="slide" data-slot="carousel-item" class="min-w-0 shrink-0 grow-0 basis-1/2 pl-3 sm:basis-1/3 sm:pl-4 md:pl-5 lg:basis-1/4 xl:basis-1/5" wire:key="slide-{{ $product['id'] }}">
                        <x-product-card :product="$product" />
                    </div>
                @endforeach
            @else
                @foreach ($pages as $page)
                    <div role="group" aria-roledescription="slide" data-slot="carousel-item" data-slider-page class="min-w-0 shrink-0 grow-0 basis-full pl-3 sm:pl-4 md:pl-5">
                        <div class="grid auto-rows-fr grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 md:gap-5 lg:grid-cols-4 xl:grid-cols-5">
                            @foreach ($page as $product)
                                <x-product-card :product="$product" />
                            @endforeach
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>

    <x-ui.button variant="outline" size="icon-sm" class="absolute inset-y-0 -left-3 my-auto hidden size-10 touch-manipulation rounded-full bg-background shadow-md sm:not-disabled:flex" x-bind:disabled="!canPrev" x-on:click="prev">
        <x-lucide-chevron-left />
        <span class="sr-only">Previous slide</span>
    </x-ui.button>
    <x-ui.button variant="outline" size="icon-sm" class="absolute inset-y-0 -right-3 my-auto hidden size-10 touch-manipulation rounded-full bg-background shadow-md sm:not-disabled:flex" x-bind:disabled="!canNext" x-on:click="next">
        <x-lucide-chevron-right />
        <span class="sr-only">Next slide</span>
    </x-ui.button>
</div>
