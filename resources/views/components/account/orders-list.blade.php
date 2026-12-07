{{-- Order rows linking to the order detail page (port of orders-table.tsx). `orders` are OrderResource arrays. --}}
@props(['orders' => []])

<ul class="divide-y overflow-hidden rounded-2xl border bg-card">
    @foreach ($orders as $order)
        <li wire:key="order-{{ $order['id'] }}">
            <a
                href="{{ route('account.orders.show', $order['order_number']) }}"
                wire:navigate
                class="flex items-center gap-4 p-5 transition-colors hover:bg-surface/60"
            >
                <div class="min-w-0 flex-1">
                    <p class="font-mono text-sm font-medium text-foreground">{{ $order['order_number'] }}</p>
                    <p class="text-xs text-muted-foreground">
                        {{ Format::date($order['created_at']) }}@isset($order['items']) · {{ count($order['items']) }} item(s)@endisset
                    </p>
                </div>
                <x-order.status-badge :status="$order['status']" />
                <span class="w-24 text-right text-sm font-medium">{{ Format::price($order['total']) }}</span>
                <x-lucide-chevron-right class="size-4 text-muted-foreground" />
            </a>
        </li>
    @endforeach
</ul>
