@php
    use App\Support\Site;
@endphp

<div
    x-data="{ open: $wire.entangle('open') }"
    x-init="$watch('open', value => { $store.cartDrawer.open = value })"
>
    <x-ui.sheet model="open" side="right" class="w-full gap-0 p-0 sm:max-w-md">
        <div data-slot="sheet-header" class="flex items-start justify-between gap-3 border-b px-4 py-4 pr-12">
            <div>
                <h2 class="font-heading text-base font-medium text-foreground">Your cart</h2>
                <p class="text-sm text-muted-foreground">
                    @if ($count > 0)
                        {{ $count }} item{{ $count === 1 ? '' : 's' }}
                    @else
                        No items yet
                    @endif
                </p>
            </div>
            @if ($items)
                <button
                    type="button"
                    wire:click="clear"
                    class="text-xs font-medium text-muted-foreground hover:text-destructive"
                >
                    Clear
                </button>
            @endif
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto">
            @if (! $items)
                <div class="flex flex-col items-center gap-4 px-6 py-12 text-center">
                    <span class="flex size-14 items-center justify-center rounded-full bg-secondary text-primary">
                        <x-lucide-shopping-basket class="size-6" />
                    </span>
                    <div class="space-y-1">
                        <p class="font-medium text-foreground">Your cart is empty</p>
                        <p class="text-sm text-muted-foreground">Fresh products from the Sundarbans are waiting for you.</p>
                    </div>
                    <x-ui.button
                        class="w-full"
                        :href="route('categories')"
                        wire:navigate
                        x-on:click="open = false"
                    >
                        View all categories
                    </x-ui.button>
                </div>
            @else
                @include('partials.cart-lines', ['items' => $items, 'compact' => true])
            @endif
        </div>

        <div class="mt-auto space-y-3 border-t bg-popover p-4">
            @if ($items)
                <div class="flex items-center justify-between text-sm">
                    <span class="text-muted-foreground">Subtotal</span>
                    <span class="font-semibold text-foreground">{{ Site::price($subtotal) }}</span>
                </div>
                <x-ui.button
                    size="lg"
                    class="w-full"
                    :href="route('checkout')"
                    wire:navigate
                    x-on:click="open = false"
                >
                    Proceed to checkout <x-lucide-arrow-right />
                </x-ui.button>
                <x-ui.button
                    variant="outline"
                    class="w-full"
                    :href="route('cart')"
                    wire:navigate
                    x-on:click="open = false"
                >
                    View cart
                </x-ui.button>
            @endif
            <x-ui.button
                variant="ghost"
                class="w-full"
                :href="route('categories')"
                wire:navigate
                x-on:click="open = false"
            >
                View all categories
            </x-ui.button>
        </div>
    </x-ui.sheet>
</div>
