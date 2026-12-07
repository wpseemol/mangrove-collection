{{--
    Full order view (OrderResource array, items + payment loaded): number, status badges, progress, items,
    totals, delivery address and payment.

      <x-order.details :order="$order" />
      <x-order.details :order="$order" payment-panel guest-phone="017..."> <x-slot:actions>...</x-slot:actions> </x-order.details>

    `payment-panel` lets the customer (re)submit a wallet transaction ID (Livewire OrderPaymentPanel, which
    dispatches `order-updated` afterwards); guests must also pass the phone number they verified the order with.
--}}
@props(['order', 'actions' => null, 'paymentPanel' => false, 'guestPhone' => null])

@php
    use App\Support\Catalog;
    use App\Support\Format;
    use App\Support\Site;

    $steps = ['pending', 'processing', 'shipped', 'delivered'];
    $current = array_search($order['status'], $steps, true);
    $current = $current === false ? -1 : $current;
    $address = $order['shipping_address'] ?? [];
    $reviewContact = $guestPhone ?? ($order['customer']['phone'] ?? null);
@endphp

<div {{ $attributes->twMerge('space-y-6') }}>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm text-muted-foreground">Order number</p>
            <p class="font-mono text-lg font-semibold text-foreground">{{ $order['order_number'] }}</p>
            <p class="text-sm text-muted-foreground">Placed on {{ Format::date($order['created_at']) }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-order.status-badge :status="$order['status']" />
            <x-order.status-badge kind="payment" :status="$order['payment_status']" />
            {{ $actions }}
        </div>
    </div>

    @if ($order['status'] === 'cancelled')
        <p class="rounded-xl bg-destructive/10 px-4 py-3 text-sm text-destructive">This order has been cancelled.</p>
    @else
        <ol class="grid grid-cols-4 gap-1">
            @foreach ($steps as $index => $step)
                @php($done = $index <= $current)
                <li class="flex flex-col items-center gap-1.5 text-center">
                    <span class="flex w-full items-center">
                        <span @class(['h-0.5 flex-1', 'invisible' => $index === 0, 'bg-primary' => $index !== 0 && $done, 'bg-muted' => $index !== 0 && ! $done])></span>
                        <span @class([
                            'flex size-7 shrink-0 items-center justify-center rounded-full border-2 text-xs font-medium',
                            'border-primary bg-primary text-white' => $done,
                            'border-input bg-card text-muted-foreground/70' => ! $done,
                        ])>
                            @if ($done)
                                <x-lucide-check class="size-3.5" />
                            @else
                                {{ $index + 1 }}
                            @endif
                        </span>
                        <span @class(['h-0.5 flex-1', 'invisible' => $index === count($steps) - 1, 'bg-primary' => $index !== count($steps) - 1 && $index < $current, 'bg-muted' => $index !== count($steps) - 1 && $index >= $current])></span>
                    </span>
                    <span @class(['text-xs', 'font-medium text-primary' => $done, 'text-muted-foreground' => ! $done])>{{ Format::orderStatus($step) }}</span>
                </li>
            @endforeach
        </ol>
    @endif

    <div class="overflow-hidden rounded-2xl border bg-card">
        <ul class="divide-y">
            @foreach ($order['items'] ?? [] as $item)
                <li wire:key="order-item-{{ $item['id'] }}" class="flex gap-4 p-4">
                    <div class="relative size-16 shrink-0 overflow-hidden rounded-xl border bg-muted">
                        <x-remote-image :src="$item['image']" :alt="$item['product_name']" sizes="64px" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <a href="{{ Catalog::productUrl($item['product_slug']) }}" wire:navigate class="font-bangla line-clamp-2 text-sm text-foreground hover:text-primary">
                            {{ $item['product_name'] }}
                        </a>
                        @if ($item['variant_title'])
                            <p class="text-xs text-muted-foreground">{{ $item['variant_title'] }}</p>
                        @endif
                        <p class="text-xs text-muted-foreground">
                            {{ Site::price($item['unit_price']) }} × {{ $item['quantity'] }}
                        </p>
                        @if ($order['status'] === 'delivered' && $item['product_id'])
                            {{-- Prefills the product page's buyer check without putting the phone number in the URL. --}}
                            <a
                                href="{{ route('product.show', ['slug' => $item['product_slug'], 'review' => 1]) }}"
                                wire:navigate
                                @if ($reviewContact)
                                    x-data
                                    x-on:click="(() => { try { sessionStorage.setItem('mc-review-contact', {{ \Illuminate\Support\Js::from($reviewContact) }}) } catch (e) {} })()"
                                @endif
                                class="mt-1.5 inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                            >
                                <x-lucide-star class="size-3.5" /> Write or edit your review
                            </a>
                        @endif
                    </div>
                    <p class="text-sm font-medium whitespace-nowrap">{{ Site::price($item['line_total']) }}</p>
                </li>
            @endforeach
        </ul>
        <div class="space-y-2 bg-surface/70 p-5 text-sm">
            <div class="flex justify-between gap-4 text-foreground/80">
                <span>Subtotal</span>
                <span>{{ Site::price($order['subtotal']) }}</span>
            </div>
            <div class="flex justify-between gap-4 text-foreground/80">
                <span>Shipping{{ $order['shipping_method'] ? ' ('.$order['shipping_method'].')' : '' }}</span>
                <span>{{ $order['shipping_cost'] > 0 ? Site::price($order['shipping_cost']) : 'Free' }}</span>
            </div>
            @if ($order['discount'] > 0)
                <div class="flex justify-between gap-4 text-foreground/80">
                    <span>Discount</span>
                    <span>- {{ Site::price($order['discount']) }}</span>
                </div>
            @endif
            <x-ui.separator class="my-2" />
            <div class="flex justify-between gap-4 text-base font-semibold text-foreground">
                <span>Total</span>
                <span>{{ Site::price($order['total']) }}</span>
            </div>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div class="rounded-2xl border bg-card p-5 text-sm">
            <h3 class="mb-2 font-medium text-foreground">Delivery address</h3>
            <p class="text-foreground">{{ $address['name'] ?? '' }}</p>
            <p class="text-muted-foreground">{{ $address['phone'] ?? '' }}</p>
            @if (! empty($address['email']))
                <p class="text-muted-foreground">{{ $address['email'] }}</p>
            @endif
            <p class="mt-1 text-muted-foreground">
                {{ collect(['full_address', 'landmark', 'zone', 'city', 'region'])->map(fn ($key) => $address[$key] ?? null)->filter()->implode(', ') }}
            </p>
        </div>
        <div class="rounded-2xl border bg-card p-5 text-sm">
            <h3 class="mb-3 font-medium text-foreground">Payment</h3>
            <x-payment.summary :order="$order" />
            @if ($order['customer_note'])
                <h3 class="mt-4 mb-1 font-medium text-foreground">Note</h3>
                <p class="text-muted-foreground">{{ $order['customer_note'] }}</p>
            @endif
        </div>
    </div>

    @if ($order['can_submit_payment'] && $paymentPanel)
        <livewire:order-payment-panel
            :order-number="$order['order_number']"
            :phone="$guestPhone"
            :key="'payment-panel-'.$order['id'].'-'.($order['payment']['id'] ?? 0).'-'.$order['payment_status']"
        />
    @endif
</div>
