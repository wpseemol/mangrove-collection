<div>
    <x-page-header
        title="Track your order"
        description="Enter your order number and the phone number used at checkout."
        :breadcrumb="[['label' => 'Track order']]"
    />
    <div class="container max-w-3xl">
        <div class="rounded-2xl border bg-card p-6 md:p-8">
            <form wire:submit="track" class="grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                <x-form-field id="order_number" label="Order number" :error="$errors->first('orderNumber') ?: null">
                    <x-ui.input id="order_number" wire:model="orderNumber" placeholder="e.g. MC261001AB12CD" required :invalid="$errors->has('orderNumber')" />
                </x-form-field>
                <x-form-field id="phone" label="Phone number" :error="$errors->first('phone') ?: null">
                    <x-ui.input id="phone" type="tel" wire:model="phone" placeholder="01XXXXXXXXX" required :invalid="$errors->has('phone')" />
                </x-form-field>
                <x-ui.button type="submit" class="h-10 px-6" wire:loading.attr="disabled" wire:target="track">
                    <x-lucide-loader-2 class="size-4 animate-spin" wire:loading wire:target="track" />
                    <x-lucide-search class="size-4" wire:loading.remove wire:target="track" />
                    Track
                </x-ui.button>
            </form>

            @if ($lookupError)
                <x-ui.alert variant="destructive" class="mt-5">{{ $lookupError }}</x-ui.alert>
            @endif
        </div>

        @if ($order)
            <div class="mt-6 rounded-2xl border bg-card p-6">
                <x-order.details :order="$order" :guest-phone="$verifiedPhone" payment-panel />
            </div>
        @endif
    </div>
</div>
