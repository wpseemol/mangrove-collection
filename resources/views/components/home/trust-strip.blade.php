{{-- Row of short trust points under the hero (sourcing, packing, delivery, payment). --}}
@props(['trust'])

@php
    $items = array_values(array_filter($trust['items'], fn (array $item) => filled($item['title']) || filled($item['text'])));
@endphp

@if ($trust['enabled'] && count($items) > 0)
    <div class="container mt-6">
        <ul class="grid grid-cols-2 gap-px overflow-hidden rounded-2xl border bg-border lg:grid-cols-4">
            @foreach ($items as $index => $item)
                <li class="flex items-center gap-3 bg-card p-4 sm:p-5" wire:key="trust-{{ $index }}">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-secondary text-primary">
                        <x-home.icon :name="$item['icon']" class="size-5" stroke-width="1.8" />
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-foreground">{{ $item['title'] }}</span>
                        <span class="block text-xs text-muted-foreground">{{ $item['text'] }}</span>
                    </span>
                </li>
            @endforeach
        </ul>
    </div>
@endif
