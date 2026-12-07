@use('App\Support\Blog')
@props(['post'])

<article {{ $attributes->twMerge('group relative grid overflow-hidden rounded-3xl border bg-card md:grid-cols-[1.4fr_1fr]') }}>
    <div class="relative aspect-video overflow-hidden bg-muted md:aspect-auto md:min-h-80">
        <x-remote-image :src="$post['cover_image']" alt="" sizes="(max-width: 768px) 100vw, 60vw" priority class="transition-transform duration-700 group-hover:scale-105" />
        <x-blog.media-badges :post="$post" />
    </div>
    <div class="flex flex-col justify-center gap-3 p-6 md:p-10">
        @if (! empty($post['category']))
            <x-blog.category-pill :category="$post['category']" class="self-start" />
        @endif
        <h2 class="font-heading text-2xl leading-tight font-semibold text-foreground group-hover:text-primary md:text-3xl">
            <a href="{{ Blog::postUrl($post['slug']) }}" wire:navigate class="after:absolute after:inset-0">{{ $post['title'] }}</a>
        </h2>
        @if (! empty($post['excerpt']))
            <p class="line-clamp-4 text-[15px] text-muted-foreground">{{ $post['excerpt'] }}</p>
        @endif
        <div class="mt-2 flex items-center gap-3">
            @if (! empty($post['author']))
                <span class="text-sm font-medium text-foreground">{{ $post['author']['name'] }}</span>
            @endif
            <x-blog.post-meta :post="$post" />
        </div>
    </div>
</article>
