@php
    use App\Support\Catalog;
    use App\Support\Site;

    $remaining = $threshold ? $threshold - $subtotal : 0;
    $progress = $threshold ? min(100, (int) round(($subtotal / $threshold) * 100)) : 0;
@endphp

<div>
    <x-page-header
        title="Shopping cart"
        :description="$items ? 'You have '.$count.' item'.($count === 1 ? '' : 's').' in your cart.' : null"
        :breadcrumb="[['label' => 'Cart']]"
    />
    <div class="container">
        @if (! $items)
            <x-empty-state icon="shopping-basket" title="Your cart is empty" description="Fresh products from the Sundarbans are waiting for you.">
                <x-ui.button size="lg" :href="route('shop')" wire:navigate>Start shopping</x-ui.button>
            </x-empty-state>
        @else
            <div class="grid gap-8 lg:grid-cols-[1fr_380px]">
                <div class="overflow-hidden rounded-2xl border bg-card">
                    <div class="flex items-center justify-between border-b bg-surface/60 px-5 py-3.5 text-sm">
                        <span class="font-semibold text-foreground">Products</span>
                        <button type="button" wire:click="clear" class="font-medium text-muted-foreground hover:text-destructive">
                            Clear cart
                        </button>
                    </div>
                    <ul class="divide-y">
                        @foreach ($items as $item)
                            <li wire:key="cart-item-{{ $item['variant_id'] }}" class="flex gap-4 p-5">
                                <a href="{{ Catalog::productUrl($item['slug']) }}" wire:navigate class="relative size-20 shrink-0 overflow-hidden rounded-xl border bg-muted sm:size-24">
                                    <x-remote-image :src="$item['image']" :alt="$item['name']" sizes="96px" />
                                </a>
                                <div class="flex min-w-0 flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                                    <div class="min-w-0 flex-1">
                                        <a href="{{ Catalog::productUrl($item['slug']) }}" wire:navigate class="font-bangla line-clamp-2 text-[15px] text-foreground hover:text-primary">
                                            {{ $item['name'] }}
                                        </a>
                                        @if ($item['variant_title'])
                                            <p class="mt-0.5 text-xs text-muted-foreground">{{ $item['variant_title'] }}</p>
                                        @endif
                                        <p class="mt-1 text-sm font-medium text-primary">{{ Site::price($item['price']) }}</p>
                                    </div>
                                    <div class="flex items-center gap-4">
                                        <x-quantity-input size="sm" :max="$item['stock']" wire:model.live.debounce.300ms="quantities.{{ $item['variant_id'] }}" />
                                        <span class="w-24 text-right text-sm font-semibold text-foreground">{{ Site::price($item['price'] * $item['quantity']) }}</span>
                                        <button
                                            type="button"
                                            aria-label="Remove {{ $item['name'] }}"
                                            wire:click="remove({{ $item['variant_id'] }})"
                                            class="flex size-8 items-center justify-center rounded-full text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                                        >
                                            <x-lucide-trash-2 class="size-4" />
                                        </button>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <aside class="h-fit space-y-5 rounded-2xl border bg-card p-6 lg:sticky lg:top-32">
                    <h2 class="font-heading text-xl font-semibold text-foreground">Order summary</h2>

                    @if ($threshold)
                        <div class="space-y-2 rounded-xl bg-secondary p-4">
                            <p class="flex items-center gap-2 text-sm font-medium text-primary">
                                <x-lucide-truck class="size-4" />
                                {{ $remaining > 0 ? 'Add '.Site::price($remaining).' more for free delivery' : "You've unlocked free delivery!" }}
                            </p>
                            <div class="h-1.5 overflow-hidden rounded-full bg-card">
                                <div class="h-full rounded-full bg-primary transition-all" style="width: {{ $progress }}%"></div>
                            </div>
                        </div>
                    @endif

                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Subtotal</span>
                            <span class="font-medium text-foreground">{{ Site::price($subtotal) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Delivery</span>
                            <span class="text-muted-foreground">Calculated at checkout</span>
                        </div>
                    </div>
                    <x-ui.separator />
                    <div class="flex justify-between text-base font-semibold text-foreground">
                        <span>Estimated total</span>
                        <span>{{ Site::price($subtotal) }}</span>
                    </div>
                    <x-ui.button size="lg" class="w-full" :href="route('checkout')" wire:navigate>
                        Proceed to checkout <x-lucide-arrow-right />
                    </x-ui.button>
                    <x-ui.button variant="ghost" class="w-full" :href="route('shop')" wire:navigate>Continue shopping</x-ui.button>
                    <p class="flex items-center justify-center gap-1.5 text-xs text-muted-foreground">
                        <x-lucide-shield-check class="size-3.5" /> Safe &amp; secure checkout
                    </p>
                </aside>
            </div>
        @endif
    </div>
</div>
