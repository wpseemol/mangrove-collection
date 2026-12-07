{{-- Grid (or list) of product cards with an empty state. `:loading="true"` renders skeletons instead. --}}
@props(['products' => [], 'columns' => 5, 'layout' => 'grid', 'loading' => false, 'skeletons' => 10, 'emptyMessage' => 'No products found.'])

@php
    $grid = [
        5 => 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5',
        4 => 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-4',
        3 => 'grid-cols-2 sm:grid-cols-3',
    ][$columns] ?? 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5';
@endphp

@if ($loading)
    <div {{ $attributes->twMerge('grid gap-3 sm:gap-4 md:gap-5', $grid) }}>
        @foreach (range(1, $skeletons) as $index)
            <div class="overflow-hidden rounded-2xl border">
                <x-ui.skeleton class="aspect-square rounded-none" />
                <div class="space-y-2.5 p-4">
                    <x-ui.skeleton class="h-3 w-1/3" />
                    <x-ui.skeleton class="h-4 w-4/5" />
                    <x-ui.skeleton class="h-4 w-1/2" />
                    <x-ui.skeleton class="mt-4 h-9 w-full" />
                </div>
            </div>
        @endforeach
    </div>
@elseif (empty($products))
    <x-empty-state icon="package-search" :title="$emptyMessage" description="Try a different filter or check back soon." />
@elseif ($layout === 'list')
    <div {{ $attributes->twMerge('flex flex-col gap-4') }}>
        @foreach ($products as $product)
            <x-product-card :product="$product" layout="list" wire:key="product-{{ $product['id'] }}" />
        @endforeach
    </div>
@else
    <div {{ $attributes->twMerge('grid gap-3 sm:gap-4 md:gap-5', $grid) }}>
        @foreach ($products as $product)
            <x-product-card :product="$product" wire:key="product-{{ $product['id'] }}" />
        @endforeach
    </div>
@endif
