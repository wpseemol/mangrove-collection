{{-- One product in the search panel. Expects $product (ProductResource array) and $highlight (the matched query or ''). --}}
@php
    $price = $product['price'] ?? null;
    $comparePrice = $product['compare_price'] ?? null;
    $saving = $comparePrice && $price && $comparePrice > $price ? $comparePrice - $price : 0;
    $discount = $saving ? (int) round($saving / $comparePrice * 100) : 0;
    $soldOut = ($product['in_stock'] ?? null) === false;
    $href = Catalog::productUrl($product['slug']);
    $variant = Catalog::defaultVariant($product);
    $categoryName = $product['category']['name'] ?? null;
    $nameMatch = $highlight === ''
        || mb_stripos($product['name'], $highlight) !== false
        || ($categoryName !== null && mb_stripos($categoryName, $highlight) !== false);
    $matchText = $nameMatch ? null : \App\Livewire\SearchBox::snippet($product['short_description'] ?? null, $highlight);
    $optionId = $this->getId().'-p'.$product['id'];
@endphp

<div
    wire:key="product-{{ $product['id'] }}"
    id="{{ $optionId }}"
    data-search-option
    data-href="{{ $href }}"
    role="option"
    x-bind:aria-selected="activeId === $el.id"
    x-on:mouseenter="activeId = $el.id"
    class="group relative flex flex-col overflow-hidden rounded-xl border bg-card transition-all hover:-translate-y-0.5 hover:border-primary/30 hover:shadow-lg hover:shadow-black/10"
    x-bind:class="activeId === $el.id && '-translate-y-0.5 border-primary/60 shadow-lg ring-2 ring-primary/20'"
>
    <span class="relative block aspect-square overflow-hidden bg-muted">
        <x-remote-image :src="$product['thumbnail'] ?? null" alt="" sizes="(max-width: 640px) 45vw, 220px" :class="\Illuminate\Support\Arr::toCssClasses(['transition-transform duration-500 group-hover:scale-105', 'grayscale' => $soldOut])" />
        @if ($discount > 0)
            <span class="absolute top-2 left-2 rounded-full bg-red-600 px-2 py-0.5 text-[10px] font-bold text-white">-{{ $discount }}%</span>
        @endif
        @if ($soldOut)
            <span class="absolute top-2 left-2 rounded-full bg-black/75 px-2 py-0.5 text-[10px] font-bold text-white">Sold out</span>
        @endif
        <button
            type="button"
            tabindex="-1"
            @disabled($soldOut)
            aria-label="Add {{ $product['name'] }} to cart"
            title="Add to cart"
            x-on:click="Livewire.dispatch('cart-add', {{ Js::from(['variantId' => $variant['id'] ?? null, 'slug' => $product['slug']]) }})"
            class="absolute right-2 bottom-2 z-10 flex size-9 items-center justify-center rounded-full bg-primary text-white shadow-md transition-all hover:scale-105 hover:bg-primary/90 disabled:hidden sm:translate-y-2 sm:opacity-0 sm:group-hover:translate-y-0 sm:group-hover:opacity-100 sm:group-aria-selected:translate-y-0 sm:group-aria-selected:opacity-100"
        >
            <x-lucide-shopping-bag class="size-4" />
        </button>
    </span>

    <span class="flex flex-1 flex-col p-3">
        @if ($categoryName !== null)
            <span class="truncate text-[10px] font-semibold tracking-wider text-muted-foreground uppercase">{{ \App\Livewire\SearchBox::highlight($categoryName, $highlight) }}</span>
        @endif
        <a
            href="{{ $href }}"
            wire:navigate
            x-on:click="finish()"
            tabindex="-1"
            title="{{ $product['name'] }}"
            class="font-bangla mt-0.5 line-clamp-2 min-h-[2lh] text-sm leading-snug font-medium text-foreground after:absolute after:inset-0 group-hover:text-primary"
        >{{ \App\Livewire\SearchBox::highlight($product['name'], $highlight) }}</a>
        @if ($matchText)
            <span class="mt-1 line-clamp-1 text-[11px] text-muted-foreground">{{ \App\Livewire\SearchBox::highlight($matchText, $highlight) }}</span>
        @endif
        @if (($product['rating']['count'] ?? 0) > 0)
            <span class="mt-1 flex items-center gap-1 text-[11px] text-muted-foreground">
                <x-stars :value="$product['rating']['average']" star-class="size-3" />({{ $product['rating']['count'] }})
            </span>
        @endif
        <span class="mt-auto pt-2">
            <span class="flex items-baseline gap-1.5">
                <span class="text-base font-bold text-primary">{{ Site::price($price) }}</span>
                @if (filled($product['unit'] ?? null))
                    <span class="text-[11px] text-muted-foreground">/ {{ $product['unit'] }}</span>
                @endif
            </span>
            @if ($saving > 0)
                <span class="mt-1 flex flex-wrap items-center gap-1.5">
                    <span class="text-xs text-muted-foreground line-through">{{ Site::price($comparePrice) }}</span>
                    <span class="rounded-full bg-primary/10 px-1.5 py-0.5 text-[10px] font-semibold text-primary">{{ Site::price($saving) }} OFF</span>
                </span>
            @endif
        </span>
    </span>
</div>
