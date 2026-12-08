@php
    use App\Support\Site;

    $lineCount = count($items);
    $allSelected = $lineCount > 0 && $selectedLineCount === $lineCount;
    $remaining = $threshold ? $threshold - $subtotal : 0;
    $progress = $threshold ? min(100, (int) round(($subtotal / max($threshold, 0.01)) * 100)) : 0;
    $currency = Site::currencySymbol();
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
            <div
                class="flex flex-col lg:flex-row lg:items-start"
                x-data="cartLayout(@js($hasSelected))"
                data-has-selected="{{ $hasSelected ? '1' : '0' }}"
            >
                <div class="min-w-0 flex-1">
                    <div class="h-fit overflow-hidden rounded-2xl border bg-card">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b bg-surface/60 px-5 py-3.5 text-sm">
                            <div class="flex items-center gap-3">
                                <span class="font-semibold text-foreground">Products</span>
                                @if ($lineCount > 1)
                                    <button
                                        type="button"
                                        wire:click="{{ $allSelected ? 'deselectAll' : 'selectAll' }}"
                                        class="font-medium text-brand hover:underline"
                                    >
                                        {{ $allSelected ? 'Deselect all' : 'Select all' }}
                                    </button>
                                    <span class="text-muted-foreground">{{ $selectedLineCount }} of {{ $lineCount }} selected</span>
                                @endif
                            </div>
                            <button type="button" wire:click="clear" class="font-medium text-muted-foreground hover:text-destructive">
                                Clear cart
                            </button>
                        </div>
                        @include('partials.cart-lines', ['items' => $items, 'selectedIds' => $selectedIds, 'compact' => false, 'currency' => $currency])
                    </div>
                </div>

                <aside
                    x-ref="summary"
                    class="overflow-hidden lg:sticky lg:top-32"
                    @unless ($hasSelected) aria-hidden="true" @endunless
                >
                    <div class="w-full pt-8 lg:w-[380px] lg:pt-0">
                        <div class="h-fit space-y-5 rounded-2xl border border-brand/20 bg-card p-6">
                            <h2 class="font-heading text-xl font-semibold text-foreground">Order summary</h2>

                            @if ($threshold)
                                <div class="space-y-2 rounded-xl bg-secondary p-4">
                                    <p class="flex flex-wrap items-center gap-2 text-sm font-medium text-brand">
                                        <x-lucide-truck class="size-4" />
                                        @if ($remaining > 0)
                                            <span class="inline-flex flex-wrap items-center gap-1">
                                                Add
                                                <span data-price-amount="{{ (float) max(0, $remaining) }}">
                                                    <span
                                                        wire:ignore
                                                        class="tabular-nums"
                                                        x-data="priceCounter({{ (float) max(0, $remaining) }}, @js($currency))"
                                                        x-text="display"
                                                    >{{ Site::price(max(0, $remaining)) }}</span>
                                                </span>
                                                more for free delivery
                                            </span>
                                        @else
                                            You've unlocked free delivery!
                                        @endif
                                    </p>
                                    <div class="h-1.5 overflow-hidden rounded-full bg-card">
                                        <div class="h-full rounded-full bg-brand transition-[width] duration-500 ease-out" style="width: {{ $progress }}%"></div>
                                    </div>
                                </div>
                            @endif

                            <div class="space-y-2 text-sm">
                                <div class="flex justify-between gap-4">
                                    <span class="text-muted-foreground">
                                        Subtotal
                                        @if ($lineCount > 1)
                                            <span class="text-xs">({{ $selectedCount }} item{{ $selectedCount === 1 ? '' : 's' }})</span>
                                        @endif
                                    </span>
                                    <span data-price-amount="{{ (float) $subtotal }}">
                                        <span
                                            wire:ignore
                                            class="font-medium tabular-nums text-foreground"
                                            x-data="priceCounter({{ (float) $subtotal }}, @js($currency))"
                                            x-text="display"
                                        >{{ Site::price($subtotal) }}</span>
                                    </span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-muted-foreground">Delivery</span>
                                    <span class="text-muted-foreground">Calculated at checkout</span>
                                </div>
                            </div>
                            <x-ui.separator />
                            <div class="flex justify-between gap-4 text-base font-semibold text-foreground">
                                <span>Estimated total</span>
                                <span data-price-amount="{{ (float) $subtotal }}">
                                    <span
                                        wire:ignore
                                        class="tabular-nums text-brand"
                                        x-data="priceCounter({{ (float) $subtotal }}, @js($currency))"
                                        x-text="display"
                                    >{{ Site::price($subtotal) }}</span>
                                </span>
                            </div>
                            <x-ui.button size="lg" class="w-full" :href="route('checkout')" wire:navigate>
                                Proceed to checkout <x-lucide-arrow-right />
                            </x-ui.button>
                            <x-ui.button variant="ghost" class="w-full" :href="route('shop')" wire:navigate>Continue shopping</x-ui.button>
                            <p class="flex items-center justify-center gap-1.5 text-xs text-muted-foreground">
                                <x-lucide-shield-check class="size-3.5" /> Safe &amp; secure checkout
                            </p>
                        </div>
                    </div>
                </aside>
            </div>
        @endif
    </div>
</div>
