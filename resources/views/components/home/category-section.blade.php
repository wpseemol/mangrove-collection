{{-- "Shop by category" grid. `$categories` is already limited to the section's `limit`. --}}
@props(['section', 'categories' => []])

@if ($section['enabled'] && count($categories) > 0)
    <div class="container mt-20">
        <x-section-heading :eyebrow="$section['eyebrow']" :title="$section['title']" :subtitle="$section['subtitle']" align="left">
            @if (filled($section['link_label']))
                <a href="{{ route('categories') }}" wire:navigate class="inline-flex shrink-0 items-center gap-1 text-sm font-semibold text-primary hover:underline">
                    {{ $section['link_label'] }} <x-lucide-arrow-right class="size-4" />
                </a>
            @endif
        </x-section-heading>
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
            @foreach ($categories as $category)
                <x-home.category-tile :category="$category" wire:key="category-{{ $category['id'] }}" />
            @endforeach
        </div>
    </div>
@endif
