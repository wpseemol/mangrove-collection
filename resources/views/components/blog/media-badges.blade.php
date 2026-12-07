@props(['post'])

@if (! empty($post['images_count']) || ! empty($post['videos_count']) || ! empty($post['is_featured']))
    <div class="absolute top-3 left-3 flex gap-1.5">
        @if (! empty($post['is_featured']))
            <span class="inline-flex items-center gap-1 rounded-full bg-gold px-2 py-0.5 text-[11px] font-semibold text-white shadow-sm">
                <x-lucide-star class="size-3 fill-current" /> Featured
            </span>
        @endif
        @if (! empty($post['videos_count']))
            <span class="inline-flex items-center gap-1 rounded-full bg-black/60 px-2 py-0.5 text-[11px] font-medium text-white backdrop-blur">
                <x-lucide-circle-play class="size-3" /> {{ $post['videos_count'] }}
            </span>
        @endif
        @if (! empty($post['images_count']))
            <span class="inline-flex items-center gap-1 rounded-full bg-black/60 px-2 py-0.5 text-[11px] font-medium text-white backdrop-blur">
                <x-lucide-images class="size-3" /> {{ $post['images_count'] }}
            </span>
        @endif
    </div>
@endif
