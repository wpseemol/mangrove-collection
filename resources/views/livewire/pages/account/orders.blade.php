<div>
    <x-account.shell>
        <div>
            <h1 class="font-heading mb-6 text-3xl font-semibold text-foreground">My orders</h1>
            @if (count($orders['data']) > 0)
                <x-account.orders-list :orders="$orders['data']" />
                <x-pagination :page="$orders['meta']['current_page']" :last-page="$orders['meta']['last_page']" />
            @else
                <x-empty-state icon="shopping-bag" title="No orders yet" description="When you place an order it will show up here.">
                    <x-ui.button :href="route('shop')" wire:navigate>Start shopping</x-ui.button>
                </x-empty-state>
            @endif
        </div>
    </x-account.shell>
</div>
