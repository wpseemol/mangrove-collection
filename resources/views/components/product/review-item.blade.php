{{-- One published review (ReviewResource array). `own` adds the "Your review" badge with edit/delete. Photos open the `viewer` lightbox of the parent Alpine scope. --}}
@props(['review', 'own' => false])

@php
    $photos = array_column($review['images'], 'url');
@endphp

<li {{ $attributes->twMerge('space-y-2.5 py-5 first:pt-0') }}>
    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
        <x-stars :value="$review['rating']" />
        <span class="text-sm font-medium text-foreground">{{ $review['reviewer_name'] }}</span>
        <span class="inline-flex items-center gap-1 text-xs font-medium text-primary">
            <x-lucide-badge-check class="size-3.5" /> Verified purchase
        </span>
        @if ($own)
            <span class="rounded-full bg-gold/15 px-2 py-0.5 text-[11px] font-semibold text-gold">Your review</span>
        @endif
        <span class="ml-auto text-xs text-muted-foreground">
            {{ Format::date($review['created_at']) }}@if ($review['edited_at']) · edited @endif
        </span>
    </div>
    <p class="text-sm leading-relaxed break-words whitespace-pre-line text-foreground/90">{{ $review['comment'] }}</p>
    @if ($photos)
        <div class="flex flex-wrap gap-2">
            @foreach ($review['images'] as $index => $image)
                <button type="button" wire:key="review-{{ $review['id'] }}-photo-{{ $index }}"
                    x-on:click="viewer = { images: {{ Js::from($photos) }}, index: {{ $index }} }"
                    aria-label="View photo {{ $index + 1 }} from {{ $review['reviewer_name'] }}"
                    class="relative size-20 overflow-hidden rounded-lg border bg-muted transition-opacity hover:opacity-85 sm:size-24">
                    <x-remote-image :src="$image['url']" alt="" sizes="96px" />
                </button>
            @endforeach
        </div>
    @endif
    @if ($own)
        <div class="flex gap-2 pt-1">
            <x-ui.button size="sm" variant="outline" wire:click="openDialog(true)">
                <x-lucide-pencil class="size-3.5" /> Edit
            </x-ui.button>
            <x-ui.button size="sm" variant="ghost" class="text-destructive hover:bg-destructive/10 hover:text-destructive" wire:click="openDialog(false)">
                <x-lucide-trash-2 class="size-3.5" /> Delete
            </x-ui.button>
        </div>
    @endif
</li>
