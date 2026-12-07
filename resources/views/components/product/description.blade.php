{{-- Product details HTML (from the dashboard editor), collapsed to 220px with a "See full description" toggle when long. --}}
@props(['html'])

<section
    x-data="{ expanded: false, needsToggle: false }"
    x-init="const measure = () => needsToggle = $refs.content.scrollHeight > 228; measure(); new ResizeObserver(measure).observe($refs.content)"
    {{ $attributes->twMerge('mt-16 rounded-3xl border bg-card p-6 md:p-10') }}
>
    <h2 class="mb-6 font-heading text-2xl font-semibold text-foreground">Product details</h2>
    <div class="relative max-w-3xl">
        <div id="product-description" x-ref="content"
            class="prose-content overflow-hidden transition-[max-height] duration-300 ease-out"
            x-bind:class="! expanded && needsToggle && 'max-h-[220px]'">{!! $html !!}</div>
        <div aria-hidden="true" x-show="! expanded && needsToggle" x-cloak
            class="pointer-events-none absolute inset-x-0 bottom-0 h-24 bg-linear-to-t from-card to-transparent"></div>
    </div>
    <div class="mt-4" x-show="needsToggle" x-cloak>
        <x-ui.button variant="outline" size="sm" class="rounded-full" aria-controls="product-description"
            x-bind:aria-expanded="expanded" x-on:click="expanded = ! expanded">
            <span x-text="expanded ? 'Show less' : 'See full description'">See full description</span>
            <x-lucide-chevron-down class="transition-transform duration-300" x-bind:class="expanded && 'rotate-180'" />
        </x-ui.button>
    </div>
</section>
