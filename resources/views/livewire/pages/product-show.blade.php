@php
    $variants = $product['variants'] ?? [];
    $variant = Catalog::defaultVariant($product);
    $inStock = $variant['in_stock'] ?? false;
    $category = $product['category'] ?? null;
    $categoryUrl = $category ? route('shop', ['category' => $category['slug']]) : null;
    $gallery = array_values(array_unique(array_filter([$product['thumbnail'] ?? null, ...array_column($product['images'] ?? [], 'url')])));
    $hasCompare = fn (?array $option) => ($option['compare_price'] ?? null) && $option['compare_price'] > $option['price'];
    $options = array_map(fn (array $option) => [
        'id' => $option['id'],
        'title' => $option['title'],
        'price' => Site::price($option['price']),
        'compare' => $hasCompare($option) ? Site::price($option['compare_price']) : null,
        'in_stock' => $option['in_stock'],
    ], $variants);
    $mobileLabel = count($variants) > 1 ? null : (($product['unit'] ?? null) ? 'per '.$product['unit'] : 'Price');
    $rating = $product['rating'] ?? ['average' => 0, 'count' => 0];
@endphp

<div class="container pb-20 md:pb-0"
    x-data="productDetail({{ Js::from(['variants' => $options, 'variantId' => $variant['id'] ?? null, 'slug' => $product['slug']]) }})">
    <x-breadcrumb :items="array_values(array_filter([
        ['label' => 'Products', 'href' => route('shop')],
        $category ? ['label' => $category['name'], 'href' => $categoryUrl] : null,
        ['label' => $product['name']],
    ]))" />

    <div class="grid gap-6 py-2 md:grid-cols-2 md:gap-8 lg:gap-14">
        <div class="space-y-4 md:sticky md:top-32 md:self-start">
            <x-product.gallery :images="$gallery" :product="$product" />
        </div>

        <div class="space-y-5 md:space-y-6">
            <div>
                @if ($category)
                    <a href="{{ $categoryUrl }}" wire:navigate
                        class="inline-flex rounded-full bg-secondary px-3 py-1 text-xs font-semibold tracking-wide text-primary uppercase hover:bg-primary hover:text-white">
                        {{ $category['name'] }}
                    </a>
                @endif
                <h1 class="mt-3 font-bangla text-2xl leading-snug text-foreground sm:text-3xl md:text-4xl">{{ $product['name'] }}</h1>
                <livewire:product-rating :product-id="$product['id']" :rating="$rating" :key="'rating-'.$product['id']" />
            </div>

            <div class="flex flex-wrap items-center gap-3 border-y py-4 md:py-5">
                <span class="text-2xl font-semibold text-primary sm:text-3xl" x-text="variant?.price ?? @js(Site::price(null))">{{ Site::price($variant['price'] ?? null) }}</span>
                <span class="text-lg text-muted-foreground line-through" x-show="variant?.compare" x-text="variant?.compare"
                    @unless ($hasCompare($variant)) style="display: none" @endunless>{{ $hasCompare($variant) ? Site::price($variant['compare_price']) : '' }}</span>
                @if ($product['unit'] ?? null)
                    <span class="text-sm text-muted-foreground">/ {{ $product['unit'] }}</span>
                @endif
                <x-ui.badge variant="secondary" class="ml-auto rounded-full px-3" x-show="inStock" :style="$inStock ? null : 'display: none'">● In stock</x-ui.badge>
                <x-ui.badge variant="destructive" class="ml-auto rounded-full px-3" x-show="! inStock" :style="$inStock ? 'display: none' : null">Out of stock</x-ui.badge>
            </div>

            @if ($product['short_description'] ?? null)
                <p class="text-[15px] leading-relaxed text-muted-foreground">{{ $product['short_description'] }}</p>
            @endif

            @if (count($variants) > 1)
                <div>
                    <p class="mb-3 text-sm font-semibold text-foreground capitalize">{{ $variants[0]['type'] ?: 'Option' }}</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($variants as $option)
                            <button type="button" wire:key="variant-{{ $option['id'] }}"
                                x-on:click="select({{ $option['id'] }})"
                                x-bind:aria-pressed="variantId === {{ $option['id'] }}"
                                aria-pressed="{{ $option['id'] === ($variant['id'] ?? null) ? 'true' : 'false' }}"
                                @disabled(! $option['in_stock'])
                                class="rounded-lg border border-input bg-card px-4 py-2 text-sm font-medium transition-colors not-aria-pressed:hover:border-primary not-aria-pressed:hover:text-primary disabled:cursor-not-allowed disabled:opacity-40 aria-pressed:border-primary aria-pressed:bg-primary aria-pressed:text-white">
                                {{ $option['title'] }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="flex flex-wrap items-center gap-3">
                @forelse ($variants as $option)
                    <div wire:key="quantity-{{ $option['id'] }}" x-show="variantId === {{ $option['id'] }}"
                        @if ($option['id'] !== ($variant['id'] ?? null)) style="display: none" @endif>
                        <x-quantity-input x-model="quantity" :max="$option['stock']" />
                    </div>
                @empty
                    <x-quantity-input x-model="quantity" />
                @endforelse
                <x-ui.button size="lg" class="h-12 flex-1 px-8 sm:flex-none" :disabled="! $inStock" x-bind:disabled="! inStock" x-on:click="addToCart(true)">
                    <x-lucide-zap /> Buy now
                </x-ui.button>
                <x-ui.button size="lg" variant="outline" :disabled="! $inStock" x-bind:disabled="! inStock" x-on:click="addToCart()"
                    class="h-12 flex-1 border-primary/30 px-8 text-primary hover:border-primary hover:bg-secondary hover:text-primary sm:flex-none">
                    <x-lucide-shopping-bag /> Add to cart
                </x-ui.button>
            </div>

            <ul class="grid gap-3 sm:grid-cols-3">
                @foreach ([['leaf', 'Directly from the Sundarbans'], ['truck', 'Delivery all over Bangladesh'], ['shield-check', 'Easy, secure payment']] as [$icon, $text])
                    <li class="flex items-center gap-2.5 rounded-xl border bg-surface/60 p-3 text-xs font-medium text-foreground/80">
                        <x-dynamic-component :component="'lucide-'.$icon" class="size-4 shrink-0 text-primary" /> {{ $text }}
                    </li>
                @endforeach
            </ul>

            @if (! empty($product['tags']))
                <div class="flex flex-wrap gap-2">
                    @foreach ($product['tags'] as $tag)
                        <x-ui.badge variant="outline" class="rounded-full">#{{ $tag }}</x-ui.badge>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    @if ($product['description'] ?? null)
        <x-product.description :html="$product['description']" />
    @endif

    <livewire:product-reviews :product-id="$product['id']" :auto-open="$reviewRequested" :key="'reviews-'.$product['id']" />

    @if (! empty($related))
        <section class="mt-14 md:mt-20">
            <x-section-heading eyebrow="You may also like" title="Related products" align="left" />
            <x-product-grid :products="$related" />
        </section>
    @endif

    <div x-data x-bind:class="$store.scroll.hidden && 'translate-y-[calc(4rem+env(safe-area-inset-bottom))]'" class="fixed inset-x-0 bottom-[calc(4rem+env(safe-area-inset-bottom))] z-30 border-t bg-background/95 backdrop-blur transition-transform duration-300 ease-out motion-reduce:transition-none supports-backdrop-filter:bg-background/85 md:hidden">
        <div class="flex items-center gap-2 px-4 py-2.5">
            <div class="mr-auto min-w-0 leading-tight">
                <p class="truncate text-xs text-muted-foreground" @if ($mobileLabel === null) x-text="variant?.title ?? ''" @endif>{{ $mobileLabel ?? ($variant['title'] ?? '') }}</p>
                <p class="text-lg font-semibold text-primary" x-text="variant?.price ?? @js(Site::price(null))">{{ Site::price($variant['price'] ?? null) }}</p>
            </div>
            <x-ui.button variant="outline" size="icon" class="size-11 rounded-xl border-primary/30 text-primary" aria-label="Add to cart"
                :disabled="! $inStock" x-bind:disabled="! inStock" x-on:click="addToCart()">
                <x-lucide-shopping-bag class="size-5" />
            </x-ui.button>
            <x-ui.button class="h-11 rounded-xl px-6" :disabled="! $inStock" x-bind:disabled="! inStock" x-on:click="addToCart(true)">
                <x-lucide-zap /> <span x-text="inStock ? 'Buy now' : 'Out of stock'">{{ $inStock ? 'Buy now' : 'Out of stock' }}</span>
            </x-ui.button>
        </div>
    </div>
</div>
