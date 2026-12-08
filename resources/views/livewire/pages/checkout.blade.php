@php
    use App\Support\Format;
    use App\Support\Site;
    use App\Support\Wallets;

    $newAddress = \App\Livewire\Pages\Checkout::NEW_ADDRESS;
    $freeShipping = $quote['free_shipping'];
    $currency = Site::currencySymbol();
    $checkoutItemCount = array_sum(array_column($items, 'quantity'));
@endphp

<div>
    @if (! $items)
        <div class="container py-12">
            <x-empty-state icon="shopping-basket" title="Your cart is empty" description="Add some products before checking out.">
                <x-ui.button :href="route('shop')" wire:navigate>Browse products</x-ui.button>
            </x-empty-state>
        </div>
    @else
        <x-page-header
            title="Checkout"
            description="Just a few details and your order is on its way."
            :breadcrumb="[['label' => 'Cart', 'href' => route('cart')], ['label' => 'Checkout']]"
        />
        <div class="container">
            @unless ($signedIn)
                <p class="mb-6 rounded-xl border bg-secondary/60 px-5 py-4 text-sm text-foreground/80">
                    Already have an account?
                    <a href="{{ route('login', ['redirect' => '/checkout']) }}" wire:navigate class="font-medium text-primary underline-offset-4 hover:underline">Log in</a>
                    for faster checkout and order history.
                </p>
            @endunless

            @if ($itemErrors)
                <x-ui.alert variant="destructive" class="mb-4">
                    @foreach ($itemErrors as $message)
                        <p wire:key="item-error-{{ $loop->index }}">{{ $message }}</p>
                    @endforeach
                </x-ui.alert>
            @endif

            <form wire:submit="placeOrder" class="grid gap-6 lg:grid-cols-[1fr_380px]" novalidate>
                <div class="space-y-5">
                    <x-checkout.section step="1" title="Delivery address">
                        @if ($addresses)
                            <div role="radiogroup" class="mb-4 grid w-full gap-2">
                                @foreach ($addresses as $saved)
                                    <x-checkout.option-card wire:key="address-{{ $saved['id'] }}" name="address" model="addressChoice" :value="$saved['id']" :checked="$addressChoice === (string) $saved['id']">
                                        <p class="text-sm font-medium text-foreground">
                                            {{ $saved['label'] ? $saved['label'].' · ' : '' }}{{ $saved['name'] }}
                                            <span class="font-normal text-muted-foreground">({{ $saved['phone'] }})</span>
                                        </p>
                                        <p class="text-xs text-muted-foreground">{{ collect([$saved['full_address'], $saved['zone'], $saved['city']])->filter()->implode(', ') }}</p>
                                    </x-checkout.option-card>
                                @endforeach
                                <x-checkout.option-card wire:key="address-new" name="address" model="addressChoice" :value="$newAddress" :checked="$addressChoice === $newAddress">
                                    <p class="text-sm font-medium text-foreground">Use a new address</p>
                                </x-checkout.option-card>
                            </div>
                        @endif
                        @error('address_id')
                            <p class="mb-3 text-xs text-destructive">{{ $message }}</p>
                        @enderror

                        @if ($addressChoice === $newAddress)
                            <x-order.address-fields model="address" />
                            @if ($signedIn)
                                <x-ui.label class="mt-4 flex items-center gap-2 font-normal text-foreground/80">
                                    <x-ui.checkbox wire:model="saveAddress" />
                                    Save this address to my account
                                </x-ui.label>
                            @endif
                        @endif

                        <div
                            class="mt-4 rounded-xl border border-dashed bg-surface/50 p-4"
                            x-data="{
                                locating: false,
                                error: null,
                                pin() {
                                    this.error = null;
                                    if (! navigator.geolocation) {
                                        this.error = 'Location is not supported in this browser.';
                                        return;
                                    }
                                    this.locating = true;
                                    navigator.geolocation.getCurrentPosition(
                                        (position) => {
                                            $wire.setLocation(position.coords.latitude, position.coords.longitude)
                                                .then(() => { this.locating = false })
                                                .catch(() => { this.locating = false; this.error = 'Could not save your location.'; });
                                        },
                                        () => {
                                            this.locating = false;
                                            this.error = 'Allow location access so we can pin your delivery spot.';
                                        },
                                        { enableHighAccuracy: true, timeout: 15000 }
                                    );
                                },
                            }"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-foreground">Exact delivery location</p>
                                    <p class="text-xs text-muted-foreground">Optional pin helps the rider find your home faster.</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($address['latitude'] && $address['longitude'])
                                        <x-ui.button type="button" variant="ghost" size="sm" wire:click="clearLocation">
                                            Clear pin
                                        </x-ui.button>
                                    @endif
                                    <x-ui.button type="button" variant="outline" size="sm" x-on:click="pin()" x-bind:disabled="locating">
                                        <x-lucide-loader-2 class="size-4 animate-spin" x-show="locating" x-cloak />
                                        <x-lucide-map-pin class="size-4" x-show="! locating" />
                                        <span x-text="locating ? 'Locating…' : 'Use my current location'"></span>
                                    </x-ui.button>
                                </div>
                            </div>
                            @if ($address['latitude'] && $address['longitude'])
                                <p class="mt-3 flex items-center gap-2 text-xs text-primary">
                                    <x-lucide-circle-check class="size-3.5 shrink-0" />
                                    Location saved for delivery ({{ number_format((float) $address['latitude'], 5) }}, {{ number_format((float) $address['longitude'], 5) }})
                                </p>
                            @endif
                            <p class="mt-2 text-xs text-destructive" x-show="error" x-text="error" x-cloak></p>
                        </div>
                    </x-checkout.section>

                    <x-checkout.section step="2" title="Delivery method">
                        @if ($shippingMethods)
                            <div role="radiogroup" class="grid w-full gap-2">
                                @foreach ($shippingMethods as $method)
                                    <x-checkout.option-card wire:key="shipping-{{ $method['id'] }}" name="shipping" model="shippingId" :value="$method['id']" :checked="$selectedShipping['id'] === $method['id']">
                                        <div class="flex justify-between gap-3 text-sm">
                                            <span class="font-medium text-foreground">{{ $method['title'] }}</span>
                                            <span class="text-primary">{{ $freeShipping ? 'Free' : Site::price($quote['shipping'][$method['id']] ?? $method['price']) }}</span>
                                        </div>
                                        @if ($method['description'])
                                            <p class="text-xs text-muted-foreground">{{ $method['description'] }}</p>
                                        @endif
                                    </x-checkout.option-card>
                                @endforeach
                            </div>
                        @else
                            <p class="text-sm text-muted-foreground">No delivery methods are available right now.</p>
                        @endif
                        @error('shipping_method_id')
                            <p class="mt-2 text-xs text-destructive">{{ $message }}</p>
                        @enderror
                    </x-checkout.section>

                    <x-checkout.section step="3" title="Payment" id="payment-section">
                        @if (! $paymentOptions)
                            <p class="text-sm text-muted-foreground">No payment methods are available right now. Please contact us to place your order.</p>
                        @else
                            <div role="radiogroup" class="grid w-full gap-2 sm:grid-cols-2">
                                @foreach ($paymentOptions as $option)
                                    <x-checkout.option-card wire:key="payment-{{ $option['method'] }}" name="payment" model="payment" :value="$option['method']" :checked="$selectedPayment === $option['method']">
                                        <span class="flex items-center gap-3">
                                            <x-payment.wallet-mark :method="$option['method']" />
                                            <span>
                                                <span class="block text-sm font-medium text-foreground">{{ Format::paymentMethod($option['method']) }}</span>
                                                <span class="block text-xs text-muted-foreground">{{ Wallets::isWallet($option['method']) ? 'Pay now with Send Money' : 'Pay when you receive' }}</span>
                                            </span>
                                        </span>
                                    </x-checkout.option-card>
                                @endforeach
                            </div>
                        @endif
                        @error('payment_method')
                            <p class="mt-2 text-xs text-destructive">{{ $message }}</p>
                        @enderror

                        @if (Wallets::isWallet($selectedPayment))
                            <div class="mt-4 rounded-xl border bg-surface/60 p-5" wire:key="wallet-guide-{{ $selectedPayment }}">
                                <x-payment.send-money-guide
                                    :method="$selectedPayment"
                                    :accounts="$walletAccounts"
                                    :amount="$total"
                                    model="wallet"
                                    :account-id="$wallet['account_id']"
                                    id-prefix="checkout"
                                />
                            </div>
                        @endif

                        <x-form-field id="customer_note" label="Order note (optional)" :error="$errors->first('customer_note') ?: null" class="mt-4">
                            <x-ui.textarea id="customer_note" wire:model="note" rows="2" placeholder="Anything we should know about delivery?" :invalid="$errors->has('customer_note')" />
                        </x-form-field>
                    </x-checkout.section>
                </div>

                <aside class="h-fit space-y-5 rounded-2xl border bg-card p-6 lg:sticky lg:top-32">
                    <div class="flex items-baseline justify-between gap-3">
                        <h2 class="font-heading text-xl font-semibold text-foreground">Your order</h2>
                        @if ($checkoutItemCount > 0)
                            <p class="text-sm text-muted-foreground tabular-nums">
                                {{ $checkoutItemCount }} item{{ $checkoutItemCount === 1 ? '' : 's' }}
                            </p>
                        @endif
                    </div>
                    {{-- ~3 lines visible; hint icon when more products sit below. --}}
                    <div
                        class="relative"
                        x-data="{
                            canScrollDown: false,
                            sync() {
                                const el = this.$refs.list
                                if (! el) {
                                    this.canScrollDown = false
                                    return
                                }
                                this.canScrollDown = el.scrollHeight - el.scrollTop - el.clientHeight > 8
                            },
                            init() {
                                this.$nextTick(() => this.sync())
                                const el = this.$refs.list
                                if (! el) {
                                    return
                                }
                                new ResizeObserver(() => this.sync()).observe(el)
                                new MutationObserver(() => this.$nextTick(() => this.sync())).observe(el, { childList: true, subtree: true })
                            },
                        }"
                    >
                        <ul
                            x-ref="list"
                            class="no-scrollbar max-h-[23rem] space-y-4 overflow-y-auto overscroll-contain pt-2"
                            x-on:scroll.passive="sync()"
                        >
                            @foreach ($items as $item)
                                @php
                                    $lineTotal = round((float) $item['price'] * (int) $item['quantity'], 2);
                                @endphp
                                <li wire:key="summary-{{ $item['variant_id'] }}" class="space-y-2 border-b border-border/60 pb-4 last:border-0 last:pb-0">
                                    <div class="flex gap-3">
                                        <div class="relative size-14 shrink-0 overflow-hidden rounded-lg border bg-muted">
                                            <x-remote-image :src="$item['image']" :alt="$item['name']" sizes="56px" />
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="font-bangla line-clamp-2 text-sm text-foreground">{{ $item['name'] }}</p>
                                            @if ($item['variant_title'])
                                                <p class="text-xs text-muted-foreground">{{ $item['variant_title'] }}</p>
                                            @endif
                                            <p class="mt-0.5 text-xs text-muted-foreground">{{ Site::price($item['price']) }} each</p>
                                        </div>
                                        <button
                                            type="button"
                                            wire:click="removeItem({{ $item['variant_id'] }})"
                                            class="text-muted-foreground hover:text-destructive"
                                            aria-label="Remove {{ $item['name'] }}"
                                        >
                                            <x-lucide-x class="size-4" />
                                        </button>
                                    </div>
                                    <div class="flex items-center justify-between gap-3">
                                        <x-quantity-input
                                            size="sm"
                                            :max="$item['stock'] ?? 100"
                                            wire:model.live.debounce.300ms="quantities.{{ $item['variant_id'] }}"
                                        />
                                        <span
                                            data-price-amount="{{ $lineTotal }}"
                                            class="text-sm font-medium whitespace-nowrap text-foreground"
                                        >
                                            <span
                                                wire:ignore
                                                class="tabular-nums"
                                                x-data="priceCounter({{ $lineTotal }}, @js($currency))"
                                                x-text="display"
                                            >{{ Site::price($lineTotal) }}</span>
                                        </span>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        <div
                            x-show="canScrollDown"
                            x-cloak
                            x-transition.opacity.duration.200ms
                            class="pointer-events-none absolute inset-x-0 bottom-0 flex justify-center bg-gradient-to-t from-card via-card/90 to-transparent pt-10 pb-1"
                        >
                            <button
                                type="button"
                                class="pointer-events-auto flex size-7 items-center justify-center rounded-full border bg-card text-muted-foreground shadow-sm transition-colors hover:bg-muted hover:text-foreground"
                                aria-label="Scroll to more products"
                                x-on:click="$refs.list.scrollBy({ top: Math.max(120, $refs.list.clientHeight * 0.7), behavior: 'smooth' })"
                            >
                                <x-lucide-chevron-down class="size-4 motion-safe:animate-bounce" />
                            </button>
                        </div>
                    </div>

                    <div class="flex gap-2">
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
                        <p class="-mt-3 text-xs text-primary">Coupon {{ $appliedCoupon }} applied</p>
                    @endif

                    <x-ui.separator />
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Subtotal</span>
                            <span data-price-amount="{{ (float) $quote['subtotal'] }}">
                                <span
                                    wire:ignore
                                    class="font-medium tabular-nums text-foreground"
                                    x-data="priceCounter({{ (float) $quote['subtotal'] }}, @js($currency))"
                                    x-text="display"
                                >{{ Site::price($quote['subtotal']) }}</span>
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Delivery</span>
                            @if ($freeShipping)
                                <span class="font-medium text-foreground">Free</span>
                            @else
                                <span data-price-amount="{{ (float) $shippingCost }}">
                                    <span
                                        wire:ignore
                                        class="font-medium tabular-nums text-foreground"
                                        x-data="priceCounter({{ (float) $shippingCost }}, @js($currency))"
                                        x-text="display"
                                    >{{ Site::price($shippingCost) }}</span>
                                </span>
                            @endif
                        </div>
                        @if ($discount > 0)
                            <div class="flex justify-between text-primary">
                                <span>Coupon</span>
                                <span data-price-amount="{{ (float) $discount }}">
                                    <span
                                        wire:ignore
                                        class="tabular-nums"
                                        x-data="priceCounter({{ (float) $discount }}, @js($currency))"
                                        x-text="'- ' + display"
                                    >- {{ Site::price($discount) }}</span>
                                </span>
                            </div>
                        @endif
                    </div>
                    <x-ui.separator />
                    <div class="flex justify-between text-lg font-semibold text-foreground">
                        <span>Total</span>
                        <span data-price-amount="{{ (float) $total }}" class="text-primary">
                            <span
                                wire:ignore
                                class="tabular-nums text-primary"
                                x-data="priceCounter({{ (float) $total }}, @js($currency))"
                                x-text="display"
                            >{{ Site::price($total) }}</span>
                        </span>
                    </div>
                    <x-ui.button
                        type="submit"
                        size="lg"
                        class="w-full"
                        :disabled="! $selectedShipping || ! $selectedPayment"
                        wire:loading.attr="disabled"
                        wire:target="placeOrder"
                    >
                        <x-lucide-loader-2 class="size-4 animate-spin" wire:loading wire:target="placeOrder" />
                        <x-lucide-lock class="size-4" wire:loading.remove wire:target="placeOrder" />
                        Place order
                    </x-ui.button>
                    <x-ui.button variant="ghost" class="w-full" :href="route('cart')" wire:navigate>Back to cart</x-ui.button>
                </aside>
            </form>
        </div>
    @endif
</div>
