{{-- Category and price filters, shown in the sidebar and in the mobile sheet. Re-keyed when filters change so local input state resets. --}}
@php
    $visibleCount = \App\Livewire\Pages\Shop::VISIBLE_CATEGORIES;
@endphp

<div
    wire:key="{{ $idPrefix }}filters-{{ md5($category.'|'.$minPrice.'|'.$maxPrice) }}"
    x-data="{ showAll: false, min: @js($minPrice), max: @js($maxPrice) }"
    class="space-y-7 rounded-2xl border bg-card p-5"
>
    <section>
        <h2 class="mb-4 text-sm font-semibold text-foreground">Categories</h2>
        <ul class="space-y-2.5">
            @foreach ($categories as $index => $item)
                @php($id = $idPrefix.'cat-'.$item['slug'])
                <li wire:key="{{ $id }}" class="flex items-start gap-2.5" @if ($index >= $visibleCount) x-show="showAll" x-cloak @endif>
                    <x-ui.checkbox
                        :id="$id"
                        :checked="in_array($item['slug'], $selectedCategories, true)"
                        wire:click="toggleCategory('{{ $item['slug'] }}')"
                        class="mt-0.5"
                    />
                    <label for="{{ $id }}" class="flex flex-1 cursor-pointer justify-between gap-2 text-sm text-foreground/80 hover:text-primary">
                        <span>{{ $item['name'] }}</span>
                        <span class="rounded-full bg-muted px-2 text-xs leading-5 text-muted-foreground">{{ $item['products_count'] ?? 0 }}</span>
                    </label>
                </li>
            @endforeach
        </ul>
        @if (count($categories) > $visibleCount)
            <x-ui.button variant="link" size="sm" class="mt-2 h-auto px-0" x-on:click="showAll = !showAll" x-text="showAll ? 'Show less' : {{ Js::from('Show all '.count($categories)) }}">
                Show all {{ count($categories) }}
            </x-ui.button>
        @endif
    </section>

    <section class="border-t pt-6">
        <h2 class="mb-4 text-sm font-semibold text-foreground">Price range ({{ Site::currencySymbol() }})</h2>
        <form class="space-y-2" x-on:submit.prevent="$wire.applyPrice(min, max)">
            <div class="flex items-center gap-2">
                <x-ui.input type="number" min="0" inputmode="numeric" placeholder="Min" aria-label="Minimum price" x-model="min" :value="$minPrice" class="h-9" />
                <span class="text-muted-foreground">-</span>
                <x-ui.input type="number" min="0" inputmode="numeric" placeholder="Max" aria-label="Maximum price" x-model="max" :value="$maxPrice" class="h-9" />
            </div>
            <x-ui.button type="submit" variant="secondary" class="w-full">Apply price</x-ui.button>
        </form>
    </section>

    @if ($hasFilters)
        <x-ui.button variant="ghost" size="sm" class="w-full text-muted-foreground" wire:click="clearFilters">
            Clear all filters
        </x-ui.button>
    @endif
</div>
