<div>
    @if (! $selected)
        <p class="text-sm text-muted-foreground">Mobile payments are not available right now. Please contact us to complete your payment.</p>
    @else
        <form wire:submit="submit" class="space-y-5 rounded-2xl border bg-surface/60 p-5" novalidate>
            <div>
                <h3 class="font-medium text-foreground">{{ $order->latestPayment ? 'Submit a new transaction ID' : 'Complete your payment' }}</h3>
                <p class="text-sm text-muted-foreground">Send the order total and enter the details from your confirmation SMS.</p>
            </div>

            @if (count($wallets) > 1)
                <div class="flex flex-wrap gap-2">
                    @foreach ($wallets as $option)
                        <x-ui.button
                            wire:key="wallet-{{ $option['method'] }}"
                            :variant="$option['method'] === $selected['method'] ? 'default' : 'outline'"
                            size="sm"
                            wire:click="selectMethod('{{ $option['method'] }}')"
                        >
                            {{ \App\Support\Wallets::get($option['method'])['name'] }}
                        </x-ui.button>
                    @endforeach
                </div>
            @endif

            <x-payment.send-money-guide
                :method="$selected['method']"
                :accounts="$selected['accounts']"
                :amount="(float) $order->total"
                model="wallet"
                :account-id="$wallet['account_id']"
                :id-prefix="'resubmit-'.$order->id"
            />

            <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="submit">
                <x-lucide-loader-2 class="size-4 animate-spin" wire:loading wire:target="submit" />
                <x-lucide-send class="size-4" wire:loading.remove wire:target="submit" />
                Submit payment
            </x-ui.button>
        </form>
    @endif
</div>
