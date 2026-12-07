{{-- Product tile used on the home page, shop, offers and related products. `$product` is a ProductResource array. --}}
@props(['product', 'layout' => 'grid'])

@php
    $href = Catalog::productUrl($product['slug']);
    $discount = Catalog::discountPercent($product);
    $outOfStock = ($product['in_stock'] ?? null) === false;
    $variant = Catalog::defaultVariant($product);
    $cartPayload = ['variantId' => $variant['id'] ?? null, 'slug' => $product['slug']];
    $comparePrice = $product['compare_price'] ?? null;
    $price = $product['price'] ?? null;
@endphp

@if ($layout === 'list')
    <article x-data {{ $attributes->twMerge('flex gap-5 rounded-2xl border bg-card p-3 transition-shadow hover:shadow-lg hover:shadow-black/5') }}>
        <a href="{{ $href }}" wire:navigate class="relative aspect-square w-28 shrink-0 overflow-hidden rounded-xl bg-muted sm:w-44">
            @include('components.product-card.badges')
            <x-remote-image :src="$product['thumbnail']" :alt="$product['name']" sizes="176px" />
        </a>
        <div class="flex min-w-0 flex-1 flex-col justify-between gap-3 py-1 pr-1">
            <div>
                @if (! empty($product['category']))
                    <p class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">{{ $product['category']['name'] }}</p>
                @endif
                <a href="{{ $href }}" wire:navigate class="mt-1 block font-bangla text-lg leading-snug text-foreground hover:text-primary">{{ $product['name'] }}</a>
                @include('components.product-card.rating', ['class' => 'mt-1'])
                @if (! empty($product['short_description']))
                    <p class="mt-1.5 line-clamp-2 text-sm text-muted-foreground">{{ $product['short_description'] }}</p>
                @endif
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3">
                @include('components.product-card.price', ['class' => ''])
                @include('components.product-card.actions', ['class' => 'w-full sm:w-56'])
            </div>
        </div>
    </article>
@else
    <article x-data {{ $attributes->twMerge('group flex h-full flex-col overflow-hidden rounded-xl border bg-card transition-all duration-300 hover:-translate-y-0.5 hover:border-primary/20 hover:shadow-xl hover:shadow-black/5 sm:rounded-2xl') }}>
        <a href="{{ $href }}" wire:navigate class="relative block aspect-square overflow-hidden bg-muted">
            @include('components.product-card.badges')
            <x-remote-image :src="$product['thumbnail']" :alt="$product['name']" class="transition-transform duration-500 group-hover:scale-105" />
        </a>
        <div class="flex flex-1 flex-col p-3 sm:p-4">
            @if (! empty($product['category']))
                <p class="truncate text-[10px] font-semibold tracking-wider text-muted-foreground uppercase sm:text-[11px]">{{ $product['category']['name'] }}</p>
            @endif
            <a href="{{ $href }}" wire:navigate title="{{ $product['name'] }}" class="mt-1 line-clamp-2 min-h-[2lh] font-bangla text-sm leading-snug text-foreground hover:text-primary sm:text-[15px]">
                {{ $product['name'] }}
            </a>
            @include('components.product-card.rating', ['class' => 'mt-1.5'])
            @include('components.product-card.price', ['class' => 'mt-2'])
            @include('components.product-card.actions', ['class' => 'mt-auto pt-3 sm:pt-4'])
        </div>
    </article>
@endif
