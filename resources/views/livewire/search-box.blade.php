@php
    $listId = $this->getId().'-list';
    $sidebarLink = 'flex w-full items-center gap-2 rounded-lg px-2 py-1.5 text-left text-sm text-muted-foreground transition-colors hover:bg-accent hover:text-foreground';
    $kbd = 'inline-flex h-5 min-w-5 items-center justify-center rounded border border-b-2 bg-background px-1 font-sans text-[10px] font-medium text-muted-foreground';
@endphp

<div x-data="searchBox(@js(route('shop')))" x-on:focusout="$el.contains($event.relatedTarget) || close()">
    <form role="search" x-on:submit.prevent="submit()" wire:ignore>
        <div
            class="flex h-11 w-full items-center overflow-hidden rounded-full border bg-muted/60 pl-4 transition-colors focus-within:border-primary/50 focus-within:bg-card focus-within:ring-3 focus-within:ring-primary/10"
            x-bind:class="open && 'border-primary/50 bg-card'"
        >
            <x-lucide-loader-circle class="size-4 shrink-0 animate-spin text-primary" x-show="pending" x-cloak />
            <x-lucide-search class="size-4 shrink-0 text-muted-foreground" x-show="!pending" />
            <input
                x-ref="input"
                type="text"
                inputmode="search"
                enterkeyhint="search"
                x-model="term"
                x-on:input="activeId = null; show()"
                x-on:focus="show()"
                x-on:click="show()"
                x-on:keydown="onKeydown($event)"
                placeholder="Search fish, crab, prawn, honey…"
                aria-label="Search products"
                role="combobox"
                aria-autocomplete="list"
                aria-expanded="false"
                x-bind:aria-expanded="open"
                aria-controls="{{ $listId }}"
                x-bind:aria-activedescendant="open && activeId ? activeId : null"
                autocomplete="off"
                class="min-w-0 flex-1 bg-transparent px-3 text-sm text-foreground placeholder:text-muted-foreground focus:outline-none"
            >
            <button
                type="button"
                aria-label="Clear search"
                x-show="term"
                x-cloak
                x-on:click="searchFor('')"
                class="mr-1 flex size-7 shrink-0 items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
            >
                <x-lucide-x class="size-4" />
            </button>
            <button type="submit" class="mr-1 h-9 shrink-0 rounded-full bg-primary px-5 text-sm font-medium text-white transition-colors hover:bg-primary/90">
                Search
            </button>
        </div>
    </form>

    {{-- mousedown.prevent keeps focus in the input, so clicking inside the panel doesn't close it first. --}}
    <div
        id="{{ $listId }}"
        role="listbox"
        aria-label="Search suggestions"
        x-show="open"
        x-cloak
        x-ref="panel"
        x-on:mousedown.prevent
        class="absolute inset-x-4 top-full z-50 mt-1 flex max-h-[min(80vh,42rem)] flex-col overflow-hidden rounded-2xl border bg-popover text-popover-foreground shadow-2xl shadow-black/20 ring-1 ring-black/5 animate-in fade-in-0 slide-in-from-top-2 duration-150 sm:inset-x-6"
    >
        <div class="grid min-h-0 flex-1 overflow-y-auto overscroll-contain md:grid-cols-[15rem_1fr] md:overflow-hidden">
            <aside class="space-y-5 border-b bg-muted/30 p-4 md:overflow-y-auto md:border-r md:border-b-0 md:p-5">
                <section x-show="recent.length > 0" x-cloak wire:ignore>
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <p class="flex items-center gap-1.5 text-sm font-semibold text-foreground">
                            <x-lucide-clock class="size-4 text-muted-foreground" />
                            Recent searches
                        </p>
                        <button type="button" x-on:click="clearRecent()" class="flex items-center gap-1 text-xs text-muted-foreground transition-colors hover:text-destructive">
                            <x-lucide-trash-2 class="size-3.5" /> Clear
                        </button>
                    </div>
                    <ul class="flex flex-wrap gap-1.5 md:flex-col md:gap-0">
                        <template x-for="item in recent" x-bind:key="item">
                            <li class="group/recent relative">
                                <button type="button" x-on:click="searchFor(item)" class="{{ $sidebarLink }} rounded-full border bg-card pr-7 md:rounded-lg md:border-0 md:bg-transparent">
                                    <span class="truncate" x-text="item"></span>
                                </button>
                                <button
                                    type="button"
                                    x-bind:aria-label="`Remove ${item} from recent searches`"
                                    x-on:click="forget(item)"
                                    class="absolute top-1/2 right-1.5 flex size-5 -translate-y-1/2 items-center justify-center rounded-full text-muted-foreground opacity-100 transition-opacity hover:bg-muted hover:text-foreground md:opacity-0 md:group-hover/recent:opacity-100"
                                >
                                    <x-lucide-x class="size-3" />
                                </button>
                            </li>
                        </template>
                    </ul>
                </section>

                @if ($popular)
                    <section x-ref="popular" data-items="{{ json_encode($popular, JSON_UNESCAPED_UNICODE) }}" x-show="visiblePopular().length > 0" wire:key="popular-{{ md5(json_encode($popular)) }}">
                        <div class="mb-2 flex items-center justify-between gap-2">
                            <p class="flex items-center gap-1.5 text-sm font-semibold text-foreground">
                                <x-lucide-trending-up class="size-4 text-gold" />
                                Popular searches
                            </p>
                        </div>
                        <ul class="flex flex-wrap gap-1.5 md:flex-col md:gap-0">
                            @foreach ($popular as $item)
                                <li wire:key="popular-item-{{ md5($item) }}" x-show="visiblePopular().includes(@js($item))">
                                    <button type="button" x-on:click="searchFor(@js($item))" class="{{ $sidebarLink }} rounded-full border bg-card md:rounded-lg md:border-0 md:bg-transparent">
                                        <x-lucide-search class="hidden size-3.5 shrink-0 md:block" />
                                        <span class="truncate">{{ $item }}</span>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($categories)
                    <section class="transition-opacity" x-show="!awaitingResults" x-bind:class="stale && 'opacity-60'">
                        <div class="mb-2 flex items-center justify-between gap-2">
                            <p class="flex items-center gap-1.5 text-sm font-semibold text-foreground">
                                <x-lucide-layout-grid class="size-4 text-primary" />
                                {{ $searching ? 'Matching categories' : 'Categories' }}
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-1.5 md:flex-col md:gap-0.5">
                            @foreach ($categories as $category)
                                @php($href = route('shop', ['category' => $category['slug']]))
                                <a
                                    wire:key="category-{{ $category['id'] }}"
                                    href="{{ $href }}"
                                    wire:navigate
                                    id="{{ $this->getId() }}-c{{ $category['id'] }}"
                                    data-search-option
                                    data-href="{{ $href }}"
                                    role="option"
                                    x-bind:aria-selected="activeId === $el.id"
                                    x-on:mouseenter="activeId = $el.id"
                                    x-on:click="finish()"
                                    class="flex items-center gap-2.5 rounded-full border bg-card py-1 pr-3 pl-1 text-sm transition-colors hover:bg-accent md:rounded-lg md:border-0 md:bg-transparent md:px-2 md:py-1.5"
                                    x-bind:class="activeId === $el.id && 'bg-accent ring-1 ring-primary/30 md:bg-accent'"
                                >
                                    <x-category-thumb :category="$category" />
                                    <span class="min-w-0 flex-1 truncate font-medium">{{ \App\Livewire\SearchBox::highlight($category['name'], $highlight) }}</span>
                                    @if (array_key_exists('products_count', $category))
                                        <span class="rounded-full bg-muted px-1.5 text-[11px] text-muted-foreground tabular-nums">{{ $category['products_count'] }}</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif
            </aside>

            <section class="flex min-h-0 flex-col md:overflow-y-auto">
                <div class="flex items-center justify-between gap-3 px-4 pt-4 pb-3 md:px-5 md:pt-5">
                    <h3 class="flex min-w-0 items-center gap-2 text-base font-semibold" wire:ignore>
                        <span class="flex items-center gap-2" x-show="idle">
                            <x-lucide-flame class="size-4 shrink-0 text-gold" /> Trending products
                        </span>
                        <span class="truncate" x-show="!idle" x-cloak>
                            Results for <span class="text-primary">“<span x-text="typed"></span>”</span>
                        </span>
                    </h3>
                    @if ($searching && $total > 0)
                        <span class="shrink-0 rounded-full bg-primary/10 px-2.5 py-0.5 text-xs font-semibold text-primary" x-show="!idle && !stale">
                            {{ $total }} product{{ $total === 1 ? '' : 's' }}
                        </span>
                    @endif
                </div>

                <div class="flex-1 px-4 pb-4 md:px-5 md:pb-5">
                    <div wire:key="skeleton-{{ (int) $this->opened }}" class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4" @if ($this->opened) x-show="awaitingResults" x-cloak @endif>
                        @foreach (range(1, 4) as $index)
                            <div class="overflow-hidden rounded-xl border">
                                <x-ui.skeleton class="aspect-square rounded-none" />
                                <div class="space-y-2 p-3">
                                    <x-ui.skeleton class="h-3.5 w-4/5" />
                                    <x-ui.skeleton class="h-3.5 w-1/2" />
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if ($this->opened)
                        <div x-show="!awaitingResults">
                            @if ($products)
                                <div class="grid grid-cols-2 gap-3 transition-opacity sm:grid-cols-3 lg:grid-cols-4" x-bind:class="stale && 'opacity-60'">
                                    @foreach ($products as $product)
                                        @include('partials.search-result-card', ['product' => $product])
                                    @endforeach
                                </div>
                            @elseif ($searching && ! $categories)
                                <div class="flex flex-col items-center justify-center py-12 text-center">
                                    <span class="flex size-16 items-center justify-center rounded-full bg-secondary text-primary">
                                        <x-lucide-package-search class="size-8" />
                                    </span>
                                    <p class="mt-4 font-semibold">No results for “{{ $this->query }}”</p>
                                    <p class="mt-1 max-w-xs text-sm text-muted-foreground">Check the spelling, or pick a popular search or category on the left.</p>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </section>
        </div>

        <div class="flex items-center justify-between gap-3 border-t bg-muted/40 px-4 py-2.5">
            <p class="hidden items-center gap-3 text-[11px] text-muted-foreground md:flex">
                <span class="flex items-center gap-1"><kbd class="{{ $kbd }}">↑</kbd><kbd class="{{ $kbd }}">↓</kbd> move</span>
                <span class="flex items-center gap-1"><kbd class="{{ $kbd }}">↵</kbd> open</span>
                <span class="flex items-center gap-1"><kbd class="{{ $kbd }}">esc</kbd> close</span>
            </p>
            <a
                href="{{ route('shop') }}"
                x-bind:href="footerHref()"
                wire:navigate
                id="{{ $this->getId() }}-all"
                data-search-option
                x-bind:data-href="footerHref()"
                role="option"
                x-bind:aria-selected="activeId === $el.id"
                x-on:mouseenter="activeId = $el.id"
                x-on:click="finish()"
                class="ml-auto flex min-w-0 items-center gap-1.5 rounded-full bg-primary/10 px-4 py-1.5 text-sm font-semibold text-primary transition-colors hover:bg-primary hover:text-white"
                x-bind:class="activeId === $el.id && 'bg-primary text-white'"
            >
                <span class="truncate" x-show="idle">Browse all products</span>
                <span class="truncate" x-show="!idle && stale" x-cloak>See all results</span>
                <span class="truncate" x-show="!idle && !stale" x-cloak>See all {{ $total ? $total.' ' : '' }}results</span>
                <x-lucide-arrow-right class="size-4 shrink-0" />
            </a>
        </div>
    </div>
</div>
