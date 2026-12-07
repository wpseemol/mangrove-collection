<div>
    <x-account.shell>
        <div>
            <x-ui.button variant="link" class="mb-2 px-0" :href="route('account.orders')" wire:navigate>
                <x-lucide-arrow-left class="size-4" /> Back to orders
            </x-ui.button>

            <div class="rounded-2xl border bg-card p-6">
                <x-order.details :order="$order" payment-panel>
                    @if ($order['can_cancel'])
                        <x-slot:actions>
                            <div x-data="{ open: false }" class="contents">
                                <x-ui.button
                                    variant="outline"
                                    size="sm"
                                    class="border-destructive/40 text-destructive hover:bg-destructive/10 hover:text-destructive"
                                    x-on:click="open = true"
                                >
                                    Cancel order
                                </x-ui.button>
                                <x-ui.dialog model="open" title="Cancel this order?" description="Order {{ $order['order_number'] }} will be cancelled. This can't be undone.">
                                    <x-slot:footer>
                                        <x-ui.button variant="outline" x-on:click="open = false">Keep order</x-ui.button>
                                        <x-ui.button variant="destructive" wire:click="cancel" x-on:click="open = false" wire:loading.attr="disabled" wire:target="cancel">
                                            <x-lucide-loader-2 class="size-4 animate-spin" wire:loading wire:target="cancel" />
                                            Yes, cancel
                                        </x-ui.button>
                                    </x-slot:footer>
                                </x-ui.dialog>
                            </div>
                        </x-slot:actions>
                    @endif
                </x-order.details>
            </div>
        </div>
    </x-account.shell>
</div>
