<div>
    <x-account.shell>
        @php
            $stats = [
                ['label' => 'Total orders', 'value' => $ordersCount, 'icon' => 'package', 'href' => route('account.orders')],
                ['label' => 'Saved addresses', 'value' => $addressesCount, 'icon' => 'map-pin', 'href' => route('account.addresses')],
            ];
        @endphp

        <div class="space-y-6">
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#0d4a36] to-forest p-8 text-white">
                <div class="pointer-events-none absolute -top-16 -right-16 size-56 rounded-full bg-brand/25 blur-3xl"></div>
                <p class="relative text-xs font-semibold tracking-[0.2em] text-gold uppercase">My account</p>
                <h1 class="font-heading relative mt-2 text-3xl font-semibold">Hello, {{ explode(' ', trim((string) $user->name))[0] ?: 'there' }}!</h1>
                <p class="relative mt-1 text-sm text-white/80">Manage your orders, addresses and account details.</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ($stats as $stat)
                    <a href="{{ $stat['href'] }}" wire:navigate wire:key="stat-{{ $stat['icon'] }}" class="flex items-center gap-4 rounded-2xl border bg-card p-5 transition-shadow hover:shadow-lg hover:shadow-black/5">
                        <span class="flex size-12 items-center justify-center rounded-xl bg-secondary text-primary">
                            <x-dynamic-component :component="'lucide-'.$stat['icon']" class="size-5" />
                        </span>
                        <div>
                            <p class="text-2xl font-semibold text-foreground">{{ $stat['value'] }}</p>
                            <p class="text-sm text-muted-foreground">{{ $stat['label'] }}</p>
                        </div>
                    </a>
                @endforeach
            </div>

            <section>
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="font-heading text-xl font-semibold text-foreground">Recent orders</h2>
                    @if (count($recentOrders) > 0)
                        <a href="{{ route('account.orders') }}" wire:navigate class="text-sm text-primary hover:underline">View all</a>
                    @endif
                </div>
                @if (count($recentOrders) > 0)
                    <x-account.orders-list :orders="$recentOrders" />
                @else
                    <x-empty-state icon="shopping-bag" title="No orders yet" description="When you place an order it will show up here.">
                        <x-ui.button :href="route('shop')" wire:navigate>Start shopping</x-ui.button>
                    </x-empty-state>
                @endif
            </section>
        </div>
    </x-account.shell>
</div>
