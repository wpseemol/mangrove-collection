{{--
    − value + stepper. Bind it to Livewire or Alpine:
      <x-quantity-input wire:model.live="quantity" :max="$stock" />
      <x-quantity-input x-model="qty" :max="10" size="sm" />
--}}
@props(['max' => null, 'size' => 'default'])

@php
    $limit = min($max ?? 100, 100);
    $box = $size === 'sm' ? 'size-8' : 'size-12';
@endphp

<div
    x-data="{ value: 1, limit: {{ (int) $limit }} }"
    x-modelable="value"
    {{ $attributes->whereStartsWith(['wire:model', 'x-model']) }}
    {{ $attributes->whereDoesntStartWith(['wire:model', 'x-model'])->twMerge('inline-flex items-center overflow-hidden rounded-lg border bg-card') }}
>
    <button type="button" aria-label="Decrease quantity" x-bind:disabled="value <= 1" x-on:click="value = Math.max(1, value - 1)"
        class="{{ $box }} flex items-center justify-center text-foreground/80 hover:bg-muted disabled:opacity-40">
        <x-lucide-minus class="size-3.5" />
    </button>
    <span class="min-w-8 text-center text-sm font-medium tabular-nums {{ $size === 'sm' ? 'px-1' : 'px-2' }}" aria-live="polite" x-text="value"></span>
    <button type="button" aria-label="Increase quantity" x-bind:disabled="value >= limit" x-on:click="value = Math.min(limit, value + 1)"
        class="{{ $box }} flex items-center justify-center text-foreground/80 hover:bg-muted disabled:opacity-40">
        <x-lucide-plus class="size-3.5" />
    </button>
</div>
