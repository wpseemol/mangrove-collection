@use('App\Support\Blog')
@props(['post'])

<div {{ $attributes->twMerge('flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground') }}>
    @if (! empty($post['published_at']))
        <span class="inline-flex items-center gap-1">
            <x-lucide-calendar-days class="size-3.5" />
            <time datetime="{{ $post['published_at'] }}">{{ Blog::date($post['published_at']) }}</time>
        </span>
    @endif
    <span class="inline-flex items-center gap-1">
        <x-lucide-clock class="size-3.5" /> {{ $post['reading_minutes'] }} min read
    </span>
    @if (! empty($post['likes_count']))
        <span class="inline-flex items-center gap-1" title="Likes">
            <x-lucide-heart class="size-3.5" /> {{ $post['likes_count'] }}
        </span>
    @endif
    @if (! empty($post['comments_count']))
        <span class="inline-flex items-center gap-1" title="Comments">
            <x-lucide-message-circle class="size-3.5" /> {{ $post['comments_count'] }}
        </span>
    @endif
</div>
