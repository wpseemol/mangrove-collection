<div x-data="{ open: $wire.entangle('showForm') }">
    <x-account.shell>
        <div>
            <div class="mb-4 flex items-center justify-between gap-3">
                <h1 class="font-heading text-3xl font-semibold text-foreground">Saved addresses</h1>
                <x-ui.button size="sm" wire:click="create" wire:loading.attr="disabled" wire:target="create">
                    <x-lucide-plus class="size-4" /> Add address
                </x-ui.button>
            </div>

            @if (count($addresses) > 0)
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($addresses as $address)
                        <div wire:key="address-{{ $address['id'] }}" class="flex flex-col rounded-2xl border bg-card p-5 text-sm">
                            <div class="mb-2 flex items-center gap-2">
                                <p class="font-medium text-foreground">{{ $address['label'] ?: $address['name'] }}</p>
                                @if ($address['is_default'])
                                    <x-ui.badge class="bg-secondary text-primary">Default</x-ui.badge>
                                @endif
                            </div>
                            <p class="text-foreground">{{ $address['name'] }}</p>
                            <p class="text-muted-foreground">{{ $address['phone'] }}</p>
                            <p class="mt-1 flex-1 text-muted-foreground">
                                {{ collect([$address['full_address'], $address['landmark'], $address['zone'], $address['city'], $address['region']])->filter()->join(', ') }}
                            </p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <x-ui.button variant="outline" size="sm" wire:click="edit({{ $address['id'] }})">
                                    <x-lucide-pencil class="size-3.5" /> Edit
                                </x-ui.button>
                                @unless ($address['is_default'])
                                    <x-ui.button variant="ghost" size="sm" wire:click="makeDefault({{ $address['id'] }})" wire:loading.attr="disabled" wire:target="makeDefault">
                                        Set as default
                                    </x-ui.button>
                                @endunless
                                <x-ui.button
                                    variant="ghost"
                                    size="sm"
                                    class="ml-auto text-destructive hover:bg-destructive/10 hover:text-destructive"
                                    wire:click="delete({{ $address['id'] }})"
                                    wire:loading.attr="disabled"
                                    wire:target="delete"
                                    aria-label="Delete address"
                                >
                                    <x-lucide-trash-2 class="size-3.5" />
                                </x-ui.button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <x-empty-state icon="map-pin" title="No saved addresses" description="Save an address for faster checkout." />
            @endif
        </div>
    </x-account.shell>

    <x-ui.dialog model="open" :title="$editingId ? 'Edit address' : 'Add address'" class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
        <form id="address-form" wire:submit="save" class="space-y-4">
            <x-form-field id="addr-label" label="Label" :error="$errors->first('label')">
                <x-ui.input id="addr-label" wire:model="label" placeholder="Home, Office..." :invalid="$errors->has('label')" />
            </x-form-field>
            <x-order.address-fields model="address" id-prefix="addr" />
            <x-ui.label class="flex items-center gap-2 font-normal text-foreground/80">
                <x-ui.checkbox wire:model="isDefault" />
                Use as default address
            </x-ui.label>
        </form>
        <x-slot:footer>
            <x-ui.button variant="outline" x-on:click="open = false">Cancel</x-ui.button>
            <x-ui.button type="submit" form="address-form" wire:loading.attr="disabled" wire:target="save">
                <x-lucide-loader-circle class="size-4 animate-spin" wire:loading wire:target="save" />
                Save address
            </x-ui.button>
        </x-slot:footer>
    </x-ui.dialog>
</div>
