<div class="container max-w-3xl py-14">
    <div class="mb-10 text-center">
        <span class="mx-auto mb-5 flex size-20 items-center justify-center rounded-full bg-secondary ring-8 ring-secondary/40">
            <x-lucide-circle-check class="size-10 text-primary" />
        </span>
        <h1 class="font-heading text-3xl font-semibold text-foreground md:text-4xl">Thank you for your order!</h1>
        <p class="mt-2 text-muted-foreground">
            @if ($orderNumber !== '')
                Your order <strong class="font-mono text-foreground">{{ $orderNumber }}</strong> has been placed. {{ $nextStep }}
            @else
                Your order has been placed. {{ $nextStep }}
            @endif
        </p>
    </div>

    @if ($order)
        <div class="rounded-2xl border bg-card p-6">
            <x-order.details :order="$order" />
        </div>
    @endif

    <div class="mt-8 flex flex-wrap justify-center gap-3">
        <x-ui.button :href="route('shop')" wire:navigate>Continue shopping</x-ui.button>
        @if ($signedIn && $orderNumber !== '')
            <x-ui.button variant="outline" :href="route('account.orders.show', ['orderNumber' => $orderNumber])" wire:navigate>View order</x-ui.button>
        @else
            <x-ui.button variant="outline" :href="route('track-order', array_filter(['number' => $orderNumber]))" wire:navigate>Track order</x-ui.button>
        @endif
    </div>
</div>
