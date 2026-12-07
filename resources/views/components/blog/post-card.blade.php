@use('App\Support\Blog')
@props(['post', 'layout' => 'grid'])

@php($href = Blog::postUrl($post['slug']))

@if ($layout === 'list')
    <article {{ $attributes->twMerge('group relative flex flex-col gap-4 overflow-hidden rounded-2xl border bg-card p-3 transition-shadow hover:shadow-md sm:flex-row sm:gap-6') }}>
        <div class="relative aspect-video shrink-0 overflow-hidden rounded-xl bg-muted sm:w-72">
            <x-remote-image :src="$post['cover_image']" alt="" sizes="(max-width: 640px) 100vw, 288px" class="transition-transform duration-500 group-hover:scale-105" />
            <x-blog.media-badges :post="$post" />
        </div>
        <div class="flex min-w-0 flex-1 flex-col justify-center gap-2 pb-2 sm:py-2 sm:pr-3">
            @if (! empty($post['category']))
                <x-blog.category-pill :category="$post['category']" class="self-start" />
            @endif
            <h3 class="font-heading text-lg leading-snug font-semibold text-foreground group-hover:text-primary md:text-xl">
                <a href="{{ $href }}" wire:navigate class="after:absolute after:inset-0">{{ $post['title'] }}</a>
            </h3>
            @if (! empty($post['excerpt']))
                <p class="line-clamp-2 text-sm text-muted-foreground">{{ $post['excerpt'] }}</p>
            @endif
            <x-blog.post-meta :post="$post" class="mt-1" />
        </div>
    </article>
@else
    <article {{ $attributes->twMerge('group relative flex flex-col overflow-hidden rounded-2xl border bg-card transition-shadow hover:shadow-md') }}>
        <div class="relative aspect-video overflow-hidden bg-muted">
            <x-remote-image :src="$post['cover_image']" alt="" sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 33vw" class="transition-transform duration-500 group-hover:scale-105" />
            <x-blog.media-badges :post="$post" />
        </div>
        <div class="flex flex-1 flex-col gap-2 p-4 md:p-5">
            @if (! empty($post['category']))
                <x-blog.category-pill :category="$post['category']" class="self-start" />
            @endif
            <h3 class="font-heading line-clamp-2 text-lg leading-snug font-semibold text-foreground group-hover:text-primary">
                <a href="{{ $href }}" wire:navigate class="after:absolute after:inset-0">{{ $post['title'] }}</a>
            </h3>
            @if (! empty($post['excerpt']))
                <p class="line-clamp-3 text-sm text-muted-foreground">{{ $post['excerpt'] }}</p>
            @endif
            <x-blog.post-meta :post="$post" class="mt-auto pt-2" />
        </div>
    </article>
@endif
