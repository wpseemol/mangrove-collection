<div class="flex items-center gap-2 {{ $class }}">
    <x-ui.button
        class="h-9 flex-1 rounded-lg text-[13px]"
        :disabled="$outOfStock"
        x-on:click="Livewire.dispatch('cart-add', {{ Js::from([...$cartPayload, 'buyNow' => true]) }})"
    >
        {{ $outOfStock ? 'Out of stock' : 'Buy now' }}
    </x-ui.button>
    <x-ui.button
        variant="outline"
        size="icon"
        class="rounded-lg border-primary/25 text-primary hover:border-primary hover:bg-primary hover:text-white"
        :disabled="$outOfStock"
        aria-label="Add {{ $product['name'] }} to cart"
        title="Add to cart"
        x-on:click="Livewire.dispatch('cart-add', {{ Js::from($cartPayload) }})"
    >
        <x-lucide-shopping-bag class="size-4" />
    </x-ui.button>
</div>
