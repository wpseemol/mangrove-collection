@php
    use App\Support\Site;

    $lineCount = count($items);
    $allSelected = $lineCount > 0 && $selectedLineCount === $lineCount;
    $remaining = $threshold ? max(0, $threshold - $subtotal) : 0;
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
            <div @class([
                'grid items-start gap-8',
                $hasSelected ? 'lg:grid-cols-[minmax(0,1fr)_minmax(280px,380px)]' : 'grid-cols-1',
            ])>
                <div class="min-w-0">
                    <div class="overflow-hidden rounded-2xl border bg-card">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b bg-surface/60 px-5 py-3.5 text-sm">
                            <div class="flex flex-wrap items-center gap-3">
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

                @if ($hasSelected)
                    <aside
                        wire:key="cart-order-summary"
                        class="h-fit rounded-2xl border border-brand/20 bg-card p-6 shadow-sm lg:sticky lg:top-32 motion-safe:animate-in motion-safe:fade-in-0 motion-safe:slide-in-from-right-4 motion-safe:duration-300"
                    >
                        <h2 class="font-heading text-xl font-semibold text-foreground">Order summary</h2>

                        @if ($threshold)
                            <div class="mt-5 space-y-2 rounded-xl bg-secondary p-4">
                                <p class="flex flex-wrap items-center gap-2 text-sm font-medium text-brand">
                                    <x-lucide-truck class="size-4 shrink-0" />
                                    @if ($remaining > 0)
                                        <span class="inline-flex flex-wrap items-center gap-1">
                                            Add
                                            <span data-price-amount="{{ (float) $remaining }}">
                                                <span
                                                    wire:ignore
                                                    class="tabular-nums"
                                                    x-data="priceCounter({{ (float) $remaining }}, @js($currency))"
                                                    x-text="display"
                                                >{{ Site::price($remaining) }}</span>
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

                        <div class="mt-5 flex gap-2">
                            <x-ui.input
                                wire:model="coupon"
                                placeholder="Coupon code"
                                class="flex-1"
                                :invalid="$errors->has('coupon')"
                                x-on:keydown.enter.prevent="$wire.applyCoupon()"
                            />
                            @if ($appliedCoupon)
                                <x-ui.button type="button" variant="outline" wire:click="clearCoupon">Remove</x-ui.button>
                            @else
                                <x-ui.button type="button" variant="outline" wire:click="applyCoupon">Apply</x-ui.button>
                            @endif
                        </div>
                        @error('coupon')
                            <p class="-mt-3 text-xs text-destructive">{{ $message }}</p>
                        @enderror
                        @if ($appliedCoupon)
                            <p class="-mt-3 text-xs text-brand">Coupon {{ $appliedCoupon }} applied</p>
                        @endif

                        <div class="mt-5 space-y-3 text-sm">
                            <div class="flex items-center justify-between gap-4">
                                <span class="text-muted-foreground">
                                    Products
                                    @if ($selectedCount > 0)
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

                            @if ($freeShipping)
                                <div class="flex items-center justify-between gap-4">
                                    <span class="text-muted-foreground">Delivery</span>
                                    <span class="font-medium text-foreground">Free</span>
                                </div>
                            @else
                                <button
                                    type="button"
                                    wire:click="toggleDelivery"
                                    aria-pressed="{{ $includeDelivery ? 'true' : 'false' }}"
                                    @class([
                                        'flex w-full items-center justify-between gap-3 rounded-xl border px-3 py-2.5 text-left transition-colors',
                                        $includeDelivery ? 'border-brand/30 bg-brand/10' : 'border-border bg-card',
                                    ])
                                >
                                    <span class="flex min-w-0 items-center gap-2.5">
                                        <span @class([
                                            'flex size-6 shrink-0 items-center justify-center rounded-full border transition-colors',
                                            $includeDelivery
                                                ? 'border-brand bg-brand text-brand-foreground'
                                                : 'border-input bg-card text-transparent',
                                        ])>
                                            <x-lucide-check class="size-3.5" stroke-width="3" />
                                        </span>
                                        <span @class([
                                            'font-medium',
                                            $includeDelivery ? 'text-foreground' : 'text-muted-foreground line-through decoration-muted-foreground/50',
                                        ])>Delivery</span>
                                    </span>
                                    <span
                                        data-price-amount="{{ (float) $shippingCost }}"
                                        @class([
                                            'font-medium tabular-nums',
                                            $includeDelivery ? 'text-foreground' : 'text-muted-foreground line-through decoration-muted-foreground/50',
                                        ])
                                    >
                                        <span
                                            wire:ignore
                                            class="tabular-nums"
                                            x-data="priceCounter({{ (float) $shippingCost }}, @js($currency))"
                                            x-text="display"
                                        >{{ Site::price($shippingCost) }}</span>
                                    </span>
                                </button>
                            @endif

                            @if ($hasCoupon)
                                <button
                                    type="button"
                                    wire:click="toggleCoupon"
                                    aria-pressed="{{ $includeCoupon ? 'true' : 'false' }}"
                                    @class([
                                        'flex w-full items-center justify-between gap-3 rounded-xl border px-3 py-2.5 text-left transition-colors',
                                        $includeCoupon ? 'border-brand/30 bg-brand/10' : 'border-border bg-card',
                                    ])
                                >
                                    <span class="flex min-w-0 items-center gap-2.5">
                                        <span @class([
                                            'flex size-6 shrink-0 items-center justify-center rounded-full border transition-colors',
                                            $includeCoupon
                                                ? 'border-brand bg-brand text-brand-foreground'
                                                : 'border-input bg-card text-transparent',
                                        ])>
                                            <x-lucide-check class="size-3.5" stroke-width="3" />
                                        </span>
                                        <span @class([
                                            'font-medium',
                                            $includeCoupon ? 'text-brand' : 'text-muted-foreground line-through decoration-muted-foreground/50',
                                        ])>Coupon{{ $appliedCoupon ? ' ('.$appliedCoupon.')' : '' }}</span>
                                    </span>
                                    <span
                                        data-price-amount="{{ (float) $discount }}"
                                        @class([
                                            'font-medium tabular-nums',
                                            $includeCoupon ? 'text-brand' : 'text-muted-foreground line-through decoration-muted-foreground/50',
                                        ])
                                    >
                                        <span
                                            wire:ignore
                                            class="tabular-nums"
                                            x-data="priceCounter({{ (float) $discount }}, @js($currency))"
                                            x-text="'- ' + display"
                                        >- {{ Site::price($discount) }}</span>
                                    </span>
                                </button>
                            @endif
                        </div>

                        <div class="mt-4 space-y-2 rounded-xl bg-secondary/70 p-3 text-sm">
                            @unless ($freeShipping)
                                <div @class([
                                    'flex justify-between gap-4',
                                    $includeDelivery ? 'text-muted-foreground' : 'font-medium text-foreground',
                                ])>
                                    <span @class([$includeDelivery ? 'line-through decoration-muted-foreground/50' : ''])>Without delivery</span>
                                    <span data-price-amount="{{ (float) $totalWithoutDelivery }}">
                                        <span
                                            wire:ignore
                                            @class(['tabular-nums', $includeDelivery ? 'line-through decoration-muted-foreground/50' : ''])
                                            x-data="priceCounter({{ (float) $totalWithoutDelivery }}, @js($currency))"
                                            x-text="display"
                                        >{{ Site::price($totalWithoutDelivery) }}</span>
                                    </span>
                                </div>
                                <div @class([
                                    'flex justify-between gap-4',
                                    $includeDelivery ? 'font-medium text-foreground' : 'text-muted-foreground',
                                ])>
                                    <span @class([! $includeDelivery ? 'line-through decoration-muted-foreground/50' : ''])>With delivery</span>
                                    <span data-price-amount="{{ (float) $totalWithDelivery }}">
                                        <span
                                            wire:ignore
                                            @class(['tabular-nums', ! $includeDelivery ? 'line-through decoration-muted-foreground/50' : ''])
                                            x-data="priceCounter({{ (float) $totalWithDelivery }}, @js($currency))"
                                            x-text="display"
                                        >{{ Site::price($totalWithDelivery) }}</span>
                                    </span>
                                </div>
                            @endunless

                            @if ($hasCoupon)
                                <div @class([
                                    'flex justify-between gap-4',
                                    $includeCoupon ? 'text-muted-foreground' : 'font-medium text-foreground',
                                ])>
                                    <span @class([$includeCoupon ? 'line-through decoration-muted-foreground/50' : ''])>Without coupon</span>
                                    <span data-price-amount="{{ (float) $totalWithoutCoupon }}">
                                        <span
                                            wire:ignore
                                            @class(['tabular-nums', $includeCoupon ? 'line-through decoration-muted-foreground/50' : ''])
                                            x-data="priceCounter({{ (float) $totalWithoutCoupon }}, @js($currency))"
                                            x-text="display"
                                        >{{ Site::price($totalWithoutCoupon) }}</span>
                                    </span>
                                </div>
                                <div @class([
                                    'flex justify-between gap-4',
                                    $includeCoupon ? 'font-medium text-foreground' : 'text-muted-foreground',
                                ])>
                                    <span @class([! $includeCoupon ? 'line-through decoration-muted-foreground/50' : ''])>With coupon</span>
                                    <span data-price-amount="{{ (float) $totalWithCoupon }}">
                                        <span
                                            wire:ignore
                                            @class(['tabular-nums', ! $includeCoupon ? 'line-through decoration-muted-foreground/50' : ''])
                                            x-data="priceCounter({{ (float) $totalWithCoupon }}, @js($currency))"
                                            x-text="display"
                                        >{{ Site::price($totalWithCoupon) }}</span>
                                    </span>
                                </div>
                            @endif
                        </div>

                        <x-ui.separator class="my-5" />

                        <div class="flex justify-between gap-4 text-base font-semibold text-foreground">
                            <span>Estimated total</span>
                            <span data-price-amount="{{ (float) $total }}" class="text-brand">
                                <span
                                    wire:ignore
                                    class="tabular-nums text-brand"
                                    x-data="priceCounter({{ (float) $total }}, @js($currency))"
                                    x-text="display"
                                >{{ Site::price($total) }}</span>
                            </span>
                        </div>

                        <div class="mt-5 space-y-2">
                            <x-ui.button size="lg" class="w-full" :href="route('checkout')" wire:navigate>
                                Proceed to checkout <x-lucide-arrow-right />
                            </x-ui.button>
                            <x-ui.button variant="ghost" class="w-full" :href="route('shop')" wire:navigate>
                                Continue shopping
                            </x-ui.button>
                        </div>

                        <p class="mt-4 flex items-center justify-center gap-1.5 text-xs text-muted-foreground">
                            <x-lucide-shield-check class="size-3.5" /> Safe &amp; secure checkout
                        </p>
                    </aside>
                @endif
            </div>
        @endif
    </div>
</div>
