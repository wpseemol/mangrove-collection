<div>
    <x-page-header title="Categories" description="Find exactly what you're looking for — browse our produce by category." :breadcrumb="[['label' => 'Categories']]" />

    <div class="container">
        @if (empty($categories))
            <x-empty-state icon="layout-grid" title="No categories yet" description="Categories will appear here once they are added." />
        @else
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
                @foreach ($categories as $category)
                    <x-category-tile :category="$category" wire:key="category-{{ $category['id'] }}" />
                @endforeach
            </div>
        @endif
    </div>
</div>
