{{-- Main product media with hover zoom for photos, a full-size lightbox and a popup player for the video. --}}
@props(['images' => [], 'product'])

@php
    $alt = $product['name'];
    $provider = $product['video_provider'] ?? null;
    $items = array_map(fn (string $src) => ['type' => 'image', 'src' => $src], $images);
    $video = null;

    if (filled($product['video_url'] ?? null) && $provider) {
        $video = [
            'type' => 'video',
            'url' => $product['video_url'],
            'embed' => $provider === 'upload' ? null : ($product['video_embed_url'] ?? null),
            'poster' => App\Support\BlogVideo::thumbnail($provider, $product['video_url']) ?? ($images[0] ?? null),
            'uploaded' => $provider === 'upload',
        ];
        $items[] = $video;
    }

    $first = $items[0] ?? null;
    $imageCount = count($images);
    $arrow = 'absolute top-1/2 flex size-10 -translate-y-1/2 items-center justify-center rounded-full border border-border bg-card text-primary shadow-sm hover:bg-secondary';
@endphp

@if ($first)
    <div x-data="productGallery({{ Js::from(['items' => $items]) }})" {{ $attributes->twMerge('space-y-3') }}>
        @if ($video)
            <button type="button" x-on:click="videoOpen = true" aria-label="Play {{ $alt }} video" x-show="isVideo"
                @if ($first['type'] !== 'video') style="display: none" @endif
                class="group relative aspect-square w-full cursor-pointer overflow-hidden rounded-2xl border bg-muted outline-none focus-visible:ring-3 focus-visible:ring-ring/50 md:rounded-3xl">
                <x-product.video-preview :video="$video" :alt="$alt" />
                <span class="absolute inset-0 flex items-center justify-center bg-black/25 transition-colors group-hover:bg-black/35">
                    <span class="flex size-16 items-center justify-center rounded-full bg-white/95 text-primary shadow-lg ring-1 ring-border transition-transform group-hover:scale-105">
                        <x-lucide-play class="ml-1 size-7 fill-current" />
                    </span>
                </span>
                <span class="pointer-events-none absolute right-3 bottom-3 flex items-center gap-1.5 rounded-full bg-card/95 px-2.5 py-1 text-xs font-medium text-primary shadow-sm ring-1 ring-border backdrop-blur">
                    <x-lucide-play class="size-3.5 fill-current" /> Play video
                </span>
            </button>
        @endif

        @if ($imageCount > 0)
            <div x-ref="stage" role="button" tabindex="0" aria-label="View {{ $alt }} full size" x-show="! isVideo"
                x-on:click="lightbox = true"
                x-on:keydown.enter.prevent="lightbox = true"
                x-on:keydown.space.prevent="lightbox = true"
                x-on:mouseenter="startZoom()"
                x-on:mouseleave="zooming = false"
                x-on:mousemove="move($event)"
                class="group relative aspect-square cursor-zoom-in overflow-hidden rounded-2xl border bg-muted outline-none focus-visible:ring-3 focus-visible:ring-ring/50 md:rounded-3xl">
                <x-remote-image :src="$images[0]" :alt="$alt" sizes="(max-width: 768px) 100vw, 50vw" priority
                    x-bind:src="activeImage" x-bind:style="zoomStyle"
                    class="transition-transform duration-200 ease-out" x-bind:class="zooming && 'scale-[1.85]'" />
                <span class="pointer-events-none absolute right-3 bottom-3 flex items-center gap-1.5 rounded-full bg-card/95 px-2.5 py-1 text-xs font-medium text-primary shadow-sm ring-1 ring-border backdrop-blur">
                    <x-lucide-expand class="size-3.5" /> Full view
                </span>
                <span class="pointer-events-none absolute top-3 right-3 hidden size-9 items-center justify-center rounded-full bg-card/95 text-primary opacity-0 shadow-sm ring-1 ring-border backdrop-blur transition-opacity group-hover:opacity-100 md:flex">
                    <x-lucide-zoom-in class="size-4" />
                </span>
            </div>
        @endif

        @if (count($items) > 1)
            <div class="grid grid-cols-5 gap-2 md:gap-3">
                @foreach ($items as $index => $item)
                    <button type="button" wire:key="media-{{ $index }}" x-on:click="index = {{ $index }}"
                        aria-label="{{ $item['type'] === 'video' ? 'Show video' : 'Show image '.($index + 1) }}"
                        aria-current="{{ $index === 0 ? 'true' : 'false' }}" x-bind:aria-current="index === {{ $index }}"
                        class="relative aspect-square overflow-hidden rounded-xl border-2 border-transparent bg-muted opacity-70 transition-all hover:opacity-100 aria-[current=true]:border-primary aria-[current=true]:opacity-100">
                        @if ($item['type'] === 'image')
                            <x-remote-image :src="$item['src']" alt="" sizes="100px" />
                        @else
                            <x-product.video-preview :video="$item" />
                            <span class="absolute inset-0 flex items-center justify-center bg-black/30">
                                <span class="flex size-7 items-center justify-center rounded-full bg-white/95 text-primary shadow-sm">
                                    <x-lucide-play class="ml-0.5 size-3.5 fill-current" />
                                </span>
                            </span>
                        @endif
                    </button>
                @endforeach
            </div>
        @endif

        @if ($imageCount > 0)
            <x-ui.dialog model="lightbox" :close-button="false"
                x-on:keydown.arrow-right="goImage(1)" x-on:keydown.arrow-left="goImage(-1)"
                class="max-w-[calc(100%-1rem)] gap-0 overflow-hidden border border-border bg-card p-0 text-foreground shadow-xl ring-1 ring-foreground/5 sm:max-w-5xl">
                <h2 class="sr-only">{{ $alt }} — full view</h2>
                <p class="sr-only">Use the arrow keys to move between product photos.</p>

                <div class="relative flex max-h-[85vh] min-h-64 items-center justify-center bg-surface p-3 sm:p-6">
                    <img x-bind:src="activeImage" src="{{ $images[0] }}" alt="{{ $alt }}" class="max-h-[80vh] w-auto max-w-full rounded-lg object-contain">
                </div>

                <div class="flex items-center gap-3 border-t border-border bg-card px-4 py-3 text-sm">
                    @if ($imageCount > 1)
                        <span class="rounded-full bg-secondary px-2.5 py-0.5 text-xs font-medium tabular-nums text-primary">
                            <span x-text="imagePosition">1</span> / {{ $imageCount }}
                        </span>
                    @endif
                    <p class="line-clamp-1 flex-1 font-medium text-foreground">{{ $alt }}</p>
                </div>

                @if ($imageCount > 1)
                    <button type="button" x-on:click="goImage(-1)" aria-label="Previous image" class="{{ $arrow }} left-2">
                        <x-lucide-chevron-left class="size-5" />
                    </button>
                    <button type="button" x-on:click="goImage(1)" aria-label="Next image" class="{{ $arrow }} right-2">
                        <x-lucide-chevron-right class="size-5" />
                    </button>
                @endif

                <button type="button" x-on:click="lightbox = false" aria-label="Close"
                    class="absolute top-2 right-2 flex size-9 items-center justify-center rounded-full border border-border bg-card text-muted-foreground shadow-sm hover:bg-secondary hover:text-primary">
                    <x-lucide-x class="size-5" />
                </button>
            </x-ui.dialog>
        @endif

        @if ($video)
            <x-ui.dialog model="videoOpen" :close-button="false"
                class="max-w-[calc(100%-1rem)] gap-0 overflow-hidden border-0 bg-black p-0 text-white ring-0 sm:max-w-5xl">
                <h2 class="sr-only">{{ $alt }} — video</h2>
                <p class="sr-only">Product video player.</p>
                <template x-if="videoOpen">
                    <div class="relative">
                        <x-product.video-embed :embed="$video['embed']" :src="$video['uploaded'] ? $video['url'] : null" :title="$alt.' video'" autoplay class="rounded-none" />
                    </div>
                </template>
                <button type="button" x-on:click="videoOpen = false" aria-label="Close video"
                    class="absolute top-2 right-2 flex size-9 items-center justify-center rounded-full bg-black/50 text-white backdrop-blur hover:bg-black/70">
                    <x-lucide-x class="size-5" />
                </button>
            </x-ui.dialog>
        @endif
    </div>
@endif
