@use('App\Support\Blog')

<div class="container pb-20 md:pb-12" wire:init="recordView">
    <x-breadcrumb :items="array_values(array_filter([
        ['label' => 'Blog', 'href' => route('blog')],
        $post['category'] ? ['label' => $post['category']['name'], 'href' => Blog::categoryUrl($post['category']['slug'])] : null,
        ['label' => $post['title']],
    ]))" />

    <article>
        <header class="mx-auto max-w-3xl pt-2 pb-8 text-center">
            @if ($post['category'])
                <a href="{{ Blog::categoryUrl($post['category']['slug']) }}" wire:navigate class="inline-block transition-opacity hover:opacity-80">
                    <x-blog.category-pill :category="$post['category']" />
                </a>
            @endif
            <h1 class="font-heading mt-4 text-3xl leading-tight font-semibold tracking-tight text-balance text-foreground md:text-5xl">{{ $post['title'] }}</h1>
            @if ($post['excerpt'])
                <p class="mx-auto mt-4 max-w-2xl text-lg text-pretty text-muted-foreground">{{ $post['excerpt'] }}</p>
            @endif
            <div class="mt-6 flex flex-wrap items-center justify-center gap-x-5 gap-y-2 text-sm text-muted-foreground">
                @if ($post['author'])
                    <span class="inline-flex items-center gap-2 font-medium text-foreground">
                        <x-blog.avatar :src="$post['author']['avatar']" :name="$post['author']['name']" class="size-8" fallback-class="bg-secondary text-xs text-primary" />
                        {{ $post['author']['name'] }}
                    </span>
                @endif
                @if ($post['published_at'])
                    <span class="inline-flex items-center gap-1.5">
                        <x-lucide-calendar-days class="size-4" />
                        <time datetime="{{ $post['published_at'] }}">{{ Blog::date($post['published_at']) }}</time>
                    </span>
                @endif
                <span class="inline-flex items-center gap-1.5">
                    <x-lucide-clock class="size-4" /> {{ $post['reading_minutes'] }} min read
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <x-lucide-eye class="size-4" /> {{ number_format($post['views']) }} views
                </span>
            </div>
            <div class="mt-6 flex justify-center">
                <x-blog.post-actions :engagement="$engagement" :url="$url" :title="$post['title']" :signed-in="$signedIn" :login-url="$loginUrl" />
            </div>
        </header>

        @if ($post['cover_image'])
            <div class="relative mx-auto mb-10 aspect-video max-w-5xl overflow-hidden rounded-2xl bg-muted md:rounded-3xl">
                <x-remote-image :src="$post['cover_image']" :alt="$post['title']" sizes="(max-width: 1024px) 100vw, 1024px" priority />
            </div>
        @endif

        <div class="mx-auto grid max-w-5xl gap-10 lg:grid-cols-[minmax(0,1fr)_14rem]">
            <div class="min-w-0">
                @if (count($headings) >= 3)
                    <details class="mb-8 rounded-2xl border bg-surface p-4 lg:hidden" open>
                        <summary class="flex cursor-pointer items-center gap-2 font-semibold text-foreground">
                            <x-lucide-list-tree class="size-4 text-primary" /> In this article
                        </summary>
                        <ol class="mt-3 space-y-2 pl-6 text-sm">
                            @foreach ($headings as $heading)
                                <li wire:key="toc-mobile-{{ $heading['id'] }}" class="list-decimal text-muted-foreground marker:text-primary">
                                    <a href="#{{ $heading['id'] }}" class="hover:text-primary">{{ $heading['text'] }}</a>
                                </li>
                            @endforeach
                        </ol>
                    </details>
                @endif

                @if ($html !== '')
                    <x-blog.content :html="$html" />
                @endif
                @if (! empty($post['media']))
                    <x-blog.gallery :media="$post['media']" :title="$post['title']" />
                @endif

                @if (count($post['tags']) > 0)
                    <ul class="mt-10 flex flex-wrap gap-2" aria-label="Tags">
                        @foreach ($post['tags'] as $tag)
                            <li wire:key="tag-{{ $loop->index }}">
                                <a href="{{ Blog::tagUrl($tag) }}" wire:navigate rel="tag" class="inline-flex rounded-full border px-3 py-1 text-xs font-medium text-muted-foreground transition-colors hover:border-primary hover:text-primary">#{{ $tag }}</a>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div class="mt-10 space-y-10">
                    <x-blog.like-callout :engagement="$engagement" :signed-in="$signedIn" :login-url="$loginUrl" />

                    @if ($post['author'])
                        <div class="flex items-center gap-4 rounded-2xl border p-5">
                            <x-blog.avatar :src="$post['author']['avatar']" :name="$post['author']['name']" class="size-14" fallback-class="bg-secondary text-lg text-primary" />
                            <div>
                                <p class="text-xs font-semibold tracking-wide text-muted-foreground uppercase">Written by</p>
                                <p class="font-heading text-lg font-semibold text-foreground">{{ $post['author']['name'] }}</p>
                                <p class="text-sm text-muted-foreground">Part of the {{ Seo::SITE_NAME }} team, bringing you honey and seafood straight from the Sundarbans.</p>
                            </div>
                        </div>
                    @endif

                    <x-blog.comments :comments="$comments" :count="$engagement['comments_count']" :has-more="$hasMoreComments" :signed-in="$signedIn" :login-url="$loginUrl" />

                    <x-ui.button :href="route('blog')" wire:navigate variant="ghost" class="px-0 text-primary hover:bg-transparent">
                        <x-lucide-arrow-left /> Back to all articles
                    </x-ui.button>
                </div>
            </div>

            <aside class="hidden lg:block">
                <div class="sticky top-32 space-y-6">
                    @if (count($headings) >= 3)
                        <nav aria-label="Table of contents" class="rounded-2xl border bg-surface p-4">
                            <p class="mb-3 flex items-center gap-2 text-sm font-semibold text-foreground">
                                <x-lucide-list-tree class="size-4 text-primary" /> In this article
                            </p>
                            <ol class="space-y-2 border-l pl-3 text-sm">
                                @foreach ($headings as $heading)
                                    <li wire:key="toc-{{ $heading['id'] }}">
                                        <a href="#{{ $heading['id'] }}" class="line-clamp-2 text-muted-foreground hover:text-primary">{{ $heading['text'] }}</a>
                                    </li>
                                @endforeach
                            </ol>
                        </nav>
                    @endif
                    <div class="rounded-2xl bg-primary p-5 text-white">
                        <p class="font-heading text-lg font-semibold">Pure Sundarbans honey & fresh seafood</p>
                        <p class="mt-1 text-sm text-white/80">Delivered to all 64 districts.</p>
                        <x-ui.button :href="route('shop')" wire:navigate size="sm" variant="secondary" class="mt-4 rounded-full">
                            Shop now <x-lucide-arrow-right />
                        </x-ui.button>
                    </div>
                </div>
            </aside>
        </div>
    </article>

    @if (count($related) > 0)
        <section class="mt-16 border-t pt-12" aria-labelledby="related-title">
            <div class="mb-6 flex items-end justify-between gap-4">
                <h2 id="related-title" class="font-heading text-2xl font-semibold text-foreground">Keep reading</h2>
                @if ($post['category'])
                    <a href="{{ Blog::categoryUrl($post['category']['slug']) }}" wire:navigate class="inline-flex items-center gap-1 text-sm font-medium text-primary hover:underline">
                        More in {{ $post['category']['name'] }} <x-lucide-arrow-right class="size-4" />
                    </a>
                @endif
            </div>
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($related as $item)
                    <x-blog.post-card :post="$item" wire:key="related-{{ $item['id'] }}" />
                @endforeach
            </div>
        </section>
    @endif
</div>
