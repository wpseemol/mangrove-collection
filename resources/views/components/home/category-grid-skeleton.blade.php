{{-- Loading placeholder matching the category tile grid. --}}
@props(['count' => 6])

<div {{ $attributes->twMerge('grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6') }}>
    @foreach (range(1, $count) as $index)
        <div class="overflow-hidden rounded-2xl border">
            <x-ui.skeleton class="aspect-[4/3] rounded-none" />
            <div class="space-y-2 p-3.5">
                <x-ui.skeleton class="h-4 w-2/3" />
                <x-ui.skeleton class="h-3 w-1/3" />
            </div>
        </div>
    @endforeach
</div>
