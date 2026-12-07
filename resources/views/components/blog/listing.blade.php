{{-- Blog index / category listing: hero with search, category chips, sort, featured post, grid and pagination. --}}
@use('App\Support\Blog')
@props(['title', 'description', 'basePath', 'breadcrumb', 'categories' => [], 'activeCategory' => null, 'posts', 'featured' => null, 'filters', 'filtered' => false])

@php
    $chip = 'inline-flex shrink-0 items-center gap-2 rounded-full border px-4 py-2 text-sm font-medium transition-colors';
    $items = array_values(array_filter($posts['data'], fn ($post) => $post['id'] !== ($featured['id'] ?? null)));
    $total = $posts['meta']['total'];
    $page = $filters['page'];
    $lastPage = $posts['meta']['last_page'];
    $pageLink = 'inline-flex h-10 min-w-10 items-center justify-center gap-1 rounded-full border px-3 text-sm font-medium transition-colors';
@endphp

<div>
    <section class="relative overflow-hidden border-b bg-linear-to-br from-secondary via-surface to-background">
        <div aria-hidden="true" class="pointer-events-none absolute -top-24 -right-24 size-72 rounded-full bg-primary/10 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-32 -left-16 size-72 rounded-full bg-gold/15 blur-3xl"></div>
        <div class="relative container pb-10">
            <x-breadcrumb :items="$breadcrumb" />
            <div class="max-w-3xl">
                @if (! empty($activeCategory['icon_nodes']))
                    <span class="mb-4 inline-flex size-12 items-center justify-center rounded-2xl bg-card text-primary shadow-sm">
                        <x-icon-glyph :nodes="$activeCategory['icon_nodes']" class="size-6" />
                    </span>
                @else
                    <span class="mb-4 inline-flex items-center gap-2 rounded-full bg-card px-3 py-1 text-xs font-semibold tracking-wide text-primary uppercase shadow-sm">
                        <x-lucide-sparkles class="size-3.5" /> From the Sundarbans
                    </span>
                @endif
                <h1 class="font-heading text-4xl leading-tight font-semibold tracking-tight text-balance text-foreground md:text-5xl">{{ $title }}</h1>
                <p class="mt-3 text-lg text-pretty text-muted-foreground">{{ $description }}</p>
            </div>

            <form
                action="{{ $basePath }}"
                method="get"
                role="search"
                x-data="{
                    submit(form) {
                        const params = new URLSearchParams([...new FormData(form)].filter(([, value]) => String(value).trim() !== ''))
                        Livewire.navigate(form.action + (params.size ? '?' + params : ''))
                    },
                }"
                x-on:submit.prevent="submit($el)"
                class="mt-6 flex max-w-xl items-center gap-2 rounded-full border bg-card p-1.5 shadow-sm focus-within:ring-2 focus-within:ring-primary/30"
            >
                <x-lucide-search class="ml-3 size-4 shrink-0 text-muted-foreground" />
                <label for="blog-search" class="sr-only">Search articles</label>
                <input
                    id="blog-search"
                    type="search"
                    name="q"
                    value="{{ $filters['q'] }}"
                    maxlength="100"
                    placeholder="Search honey, hilsa, crab recipes…"
                    class="h-9 min-w-0 flex-1 bg-transparent text-sm outline-none placeholder:text-muted-foreground"
                >
                @if ($filters['tag'])
                    <input type="hidden" name="tag" value="{{ $filters['tag'] }}">
                @endif
                @if ($filters['sort'] === 'popular')
                    <input type="hidden" name="sort" value="popular">
                @endif
                <x-ui.button type="submit" size="sm" class="rounded-full px-5">Search</x-ui.button>
            </form>
        </div>
    </section>

    <div class="container pt-8 pb-20 md:pb-12">
        @if (count($categories) > 0)
            <nav aria-label="Blog categories" class="-mx-4 mb-6 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:px-0">
                <a href="{{ route('blog') }}" wire:navigate @class([$chip, 'border-primary bg-primary text-white' => ! $activeCategory, 'bg-card hover:border-primary hover:text-primary' => $activeCategory]) @if (! $activeCategory) aria-current="page" @endif>
                    <x-lucide-newspaper class="size-4" /> All articles
                </a>
                @foreach ($categories as $item)
                    @php($active = $item['slug'] === ($activeCategory['slug'] ?? null))
                    <a
                        href="{{ Blog::categoryUrl($item['slug']) }}"
                        wire:navigate
                        wire:key="blog-category-{{ $item['id'] }}"
                        @if ($active) aria-current="page" @endif
                        @class([$chip, 'border-primary bg-primary text-white' => $active, 'bg-card hover:border-primary hover:text-primary' => ! $active])
                    >
                        @if (! empty($item['icon_nodes']))
                            <x-icon-glyph :nodes="$item['icon_nodes']" class="size-4" />
                        @endif
                        {{ $item['name'] }}
                        @isset($item['posts_count'])
                            <span @class(['rounded-full px-1.5 text-xs', 'bg-white/20' => $active, 'bg-muted' => ! $active])>{{ $item['posts_count'] }}</span>
                        @endisset
                    </a>
                @endforeach
            </nav>
        @endif

        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                <span><strong class="text-foreground">{{ $total }}</strong> {{ $total === 1 ? 'article' : 'articles' }}</span>
                @if ($filters['q'])
                    <a href="{{ Blog::listingUrl($basePath, $filters, ['q' => null, 'page' => 1]) }}" wire:navigate class="inline-flex items-center gap-1.5 rounded-full bg-secondary py-1 pr-2 pl-3 text-primary hover:bg-secondary/70">
                        “{{ $filters['q'] }}” <x-lucide-x class="size-3.5" aria-label="Clear search" />
                    </a>
                @endif
                @if ($filters['tag'])
                    <a href="{{ Blog::listingUrl($basePath, $filters, ['tag' => null, 'page' => 1]) }}" wire:navigate class="inline-flex items-center gap-1.5 rounded-full bg-secondary py-1 pr-2 pl-3 text-primary hover:bg-secondary/70">
                        #{{ $filters['tag'] }} <x-lucide-x class="size-3.5" aria-label="Clear tag" />
                    </a>
                @endif
            </div>
            <div class="flex rounded-full border bg-card p-1 text-sm" role="group" aria-label="Sort articles">
                <a href="{{ Blog::listingUrl($basePath, $filters, ['sort' => 'latest', 'page' => 1]) }}" wire:navigate @class(['rounded-full px-4 py-1.5 font-medium transition-colors', 'bg-primary text-white' => $filters['sort'] === 'latest', 'text-muted-foreground hover:text-primary' => $filters['sort'] !== 'latest'])>
                    Newest
                </a>
                <a href="{{ Blog::listingUrl($basePath, $filters, ['sort' => 'popular', 'page' => 1]) }}" wire:navigate @class(['inline-flex items-center gap-1 rounded-full px-4 py-1.5 font-medium transition-colors', 'bg-primary text-white' => $filters['sort'] === 'popular', 'text-muted-foreground hover:text-primary' => $filters['sort'] !== 'popular'])>
                    <x-lucide-flame class="size-3.5" /> Most read
                </a>
            </div>
        </div>

        @if ($featured)
            <div class="mb-10">
                <x-blog.featured-post-card :post="$featured" />
            </div>
        @endif

        @if (count($items) > 0)
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($items as $post)
                    <x-blog.post-card :post="$post" wire:key="blog-post-{{ $post['id'] }}" />
                @endforeach
            </div>
        @elseif (! $featured)
            <div class="flex flex-col items-center gap-3 rounded-3xl border border-dashed py-20 text-center">
                <span class="flex size-14 items-center justify-center rounded-full bg-secondary text-primary">
                    <x-lucide-newspaper class="size-6" />
                </span>
                <h2 class="font-heading text-xl font-semibold">{{ $filtered ? 'No articles match' : 'No articles yet' }}</h2>
                <p class="max-w-sm text-sm text-muted-foreground">{{ $filtered ? 'Try another word or browse a category.' : "We're writing our first stories. Check back soon." }}</p>
                @if ($filtered)
                    <x-ui.button :href="$basePath" wire:navigate variant="outline" class="mt-2 rounded-full">Show all articles</x-ui.button>
                @endif
            </div>
        @endif

        @if ($lastPage > 1)
            <nav aria-label="Blog pages" class="mt-12 flex flex-wrap items-center justify-center gap-2">
                @if ($page > 1)
                    <a href="{{ Blog::listingUrl($basePath, $filters, ['page' => $page - 1]) }}" wire:navigate rel="prev" class="{{ $pageLink }} bg-card hover:border-primary hover:text-primary">
                        <x-lucide-chevron-left class="size-4" /> Newer
                    </a>
                @endif
                @foreach (Blog::pageWindow($page, $lastPage) as $item)
                    @if ($item === '…')
                        <span class="px-1 text-muted-foreground">…</span>
                    @else
                        <a
                            href="{{ Blog::listingUrl($basePath, $filters, ['page' => $item]) }}"
                            wire:navigate
                            @if ($item === $page) aria-current="page" @endif
                            @class([$pageLink, 'border-primary bg-primary text-white' => $item === $page, 'bg-card hover:border-primary hover:text-primary' => $item !== $page])
                        >{{ $item }}</a>
                    @endif
                @endforeach
                @if ($page < $lastPage)
                    <a href="{{ Blog::listingUrl($basePath, $filters, ['page' => $page + 1]) }}" wire:navigate rel="next" class="{{ $pageLink }} bg-card hover:border-primary hover:text-primary">
                        Older <x-lucide-chevron-right class="size-4" />
                    </a>
                @endif
            </nav>
        @endif

        <aside class="mt-16 grid items-center gap-6 overflow-hidden rounded-3xl bg-primary p-8 text-white md:grid-cols-[1fr_auto] md:p-12">
            <div>
                <h2 class="font-heading text-2xl font-semibold md:text-3xl">Taste what you just read about</h2>
                <p class="mt-2 max-w-xl text-white/80">Raw Sundarbans honey, river and sea fish, mud crab and golda prawn, collected by local families and delivered across Bangladesh.</p>
            </div>
            <x-ui.button :href="route('shop')" wire:navigate size="lg" variant="secondary" class="rounded-full">
                Shop the collection <x-lucide-arrow-right />
            </x-ui.button>
        </aside>
    </div>
</div>
