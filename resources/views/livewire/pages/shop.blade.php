<div x-data x-on:click="$event.target.closest('nav[aria-label=pagination] a') && window.scrollTo({ top: 0, behavior: 'smooth' })">
    <x-page-header :title="$title" :description="$description" :breadcrumb="[['label' => $title]]" />

    <div class="container">
        <div class="grid gap-8 lg:grid-cols-[260px_1fr]">
            <aside class="hidden lg:block">
                <div class="sticky top-32">
                    @include('livewire.pages.shop.filters', ['idPrefix' => ''])
                </div>
            </aside>

            <section class="min-w-0">
                <div class="mb-6 flex flex-wrap items-center gap-3 rounded-xl border bg-card p-2 pl-3">
                    <div class="flex items-center gap-1 rounded-lg bg-muted p-0.5">
                        <x-ui.button size="icon-sm" :variant="$layout === 'grid' ? 'default' : 'ghost'" aria-label="Grid view" wire:click="$set('view', 'grid')">
                            <x-lucide-layout-grid />
                        </x-ui.button>
                        <x-ui.button size="icon-sm" :variant="$layout === 'list' ? 'default' : 'ghost'" aria-label="List view" wire:click="$set('view', 'list')">
                            <x-lucide-list />
                        </x-ui.button>
                    </div>

                    <div x-data="{ filtersOpen: false }" class="contents">
                        <x-ui.button variant="outline" size="sm" class="lg:hidden" x-on:click="filtersOpen = true">
                            <x-lucide-sliders-horizontal /> Filters
                        </x-ui.button>
                        <x-ui.sheet model="filtersOpen" side="left" title="Filters" class="overflow-y-auto">
                            <div class="px-4 pb-6">
                                @include('livewire.pages.shop.filters', ['idPrefix' => 'sheet-'])
                            </div>
                        </x-ui.sheet>
                    </div>

                    <p class="text-sm text-muted-foreground" wire:loading.class="opacity-60">
                        <span class="font-semibold text-foreground">{{ $products['meta']['total'] }}</span> product{{ $products['meta']['total'] === 1 ? '' : 's' }}
                    </p>

                    <div class="ml-auto flex items-center gap-2">
                        <span class="hidden text-sm text-muted-foreground sm:inline">Sort by</span>
                        <x-ui.select wire:model.live="sort" class="h-7 w-44 rounded-lg py-0 text-sm md:text-sm" aria-label="Sort products">
                            @foreach (\App\Livewire\Pages\Shop::SORT_OPTIONS as $value => $label)
                                <option value="{{ $value }}" @selected($value === $sort)>{{ $label }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>
                </div>

                @if ($searchTerm)
                    <div class="mb-5 inline-flex items-center gap-2 rounded-full bg-secondary py-1 pr-1 pl-4 text-sm text-primary">
                        <span>Results for <strong>“{{ $searchTerm }}”</strong></span>
                        <x-ui.button variant="ghost" size="icon-xs" class="rounded-full hover:bg-card" aria-label="Clear search" wire:click="clearSearch">
                            <x-lucide-x />
                        </x-ui.button>
                    </div>
                @endif

                <div class="transition-opacity" wire:loading.class="opacity-60">
                    <x-product-grid :products="$products['data']" :columns="4" :layout="$layout" />
                </div>

                <x-pagination :page="$products['meta']['current_page']" :last-page="$products['meta']['last_page']" />
            </section>
        </div>
    </div>
</div>
