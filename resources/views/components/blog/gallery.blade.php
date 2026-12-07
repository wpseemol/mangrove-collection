{{-- Photos and videos attached to a post, opened full screen with arrow-key navigation. --}}
@use('App\Support\Blog')
@props(['media' => [], 'title'])

@php
    $items = Blog::galleryItems($media);
    $images = count(array_filter($items, fn ($item) => $item['type'] === 'image'));
    $videos = count($items) - $images;
    $summary = implode(' · ', array_filter([
        $images ? $images.' photo'.($images === 1 ? '' : 's') : null,
        $videos ? $videos.' video'.($videos === 1 ? '' : 's') : null,
    ]));
@endphp

@if (count($items) > 0)
    <section
        aria-labelledby="gallery-heading"
        class="mt-12"
        x-data="{
            show: false,
            index: 0,
            count: {{ count($items) }},
            openAt(index) { this.index = index; this.show = true },
            go(step) { this.index = (this.index + step + this.count) % this.count },
        }"
    >
        <div class="mb-4 flex items-baseline justify-between gap-3">
            <h2 id="gallery-heading" class="font-heading text-2xl font-semibold text-foreground">Gallery</h2>
            <p class="text-sm text-muted-foreground">{{ $summary }}</p>
        </div>

        <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            @foreach ($items as $index => $item)
                <li wire:key="gallery-{{ $item['id'] }}" @class(['col-span-2 row-span-2' => count($items) > 2 && $index === 0])>
                    <button
                        type="button"
                        x-on:click="openAt({{ $index }})"
                        class="group relative block aspect-square size-full overflow-hidden rounded-xl bg-muted outline-none focus-visible:ring-3 focus-visible:ring-ring/50"
                        aria-label="{{ ($item['type'] === 'video' ? 'Play video' : 'Open photo').' '.($index + 1).($item['caption'] ? ': '.$item['caption'] : '') }}"
                    >
                        @if ($item['thumbnail'])
                            <x-remote-image :src="$item['thumbnail']" :alt="$item['caption'] ?? ''" sizes="(max-width: 640px) 50vw, 33vw" class="transition-transform duration-500 group-hover:scale-105" />
                        @elseif (($item['source']['kind'] ?? null) === 'file')
                            <video src="{{ $item['url'] }}#t=0.5" preload="metadata" muted playsinline class="absolute inset-0 size-full object-cover"></video>
                        @else
                            <span class="absolute inset-0 bg-gradient-to-br from-forest to-primary"></span>
                        @endif
                        @if ($item['type'] === 'video')
                            <span class="absolute inset-0 flex items-center justify-center bg-black/20 transition-colors group-hover:bg-black/30">
                                <span class="flex size-12 items-center justify-center rounded-full bg-white/90 text-primary shadow-lg">
                                    <x-lucide-play class="ml-0.5 size-5 fill-current" />
                                </span>
                            </span>
                        @endif
                        @if ($item['caption'])
                            <span class="absolute inset-x-0 bottom-0 line-clamp-1 bg-gradient-to-t from-black/70 to-transparent px-3 pt-6 pb-2 text-left text-xs text-white opacity-0 transition-opacity group-hover:opacity-100">{{ $item['caption'] }}</span>
                        @endif
                    </button>
                </li>
            @endforeach
        </ul>

        <x-ui.dialog model="show" :close-button="false" class="max-w-[calc(100%-1rem)] gap-0 border-0 bg-black p-0 text-white ring-0 sm:max-w-5xl">
            <div x-on:keydown.arrow-right.window="show && go(1)" x-on:keydown.arrow-left.window="show && go(-1)">
                <h2 class="sr-only">{{ $title }} — gallery</h2>
                <p class="sr-only">Use the arrow keys to move between items.</p>
                @foreach ($items as $index => $item)
                    <template x-if="show && index === {{ $index }}">
                        <div>
                            <div class="relative flex max-h-[80vh] min-h-64 items-center justify-center">
                                @if ($item['type'] === 'video')
                                    <x-blog.video-embed :source="$item['source']" :title="$item['caption']" autoplay class="rounded-none" />
                                @else
                                    <img src="{{ $item['url'] }}" alt="{{ $item['caption'] ?? '' }}" class="max-h-[80vh] w-auto object-contain">
                                @endif
                            </div>
                            <div class="flex items-center gap-3 px-4 py-3 text-sm">
                                <span class="text-white/60 tabular-nums">{{ $index + 1 }} / {{ count($items) }}</span>
                                <p class="line-clamp-2 flex-1 text-white/90">{{ $item['caption'] }}</p>
                            </div>
                        </div>
                    </template>
                @endforeach
            </div>
            @if (count($items) > 1)
                <button type="button" x-on:click="go(-1)" aria-label="Previous" class="absolute top-1/2 left-2 flex size-10 -translate-y-1/2 items-center justify-center rounded-full bg-black/50 text-white backdrop-blur hover:bg-black/70">
                    <x-lucide-chevron-left class="size-5" />
                </button>
                <button type="button" x-on:click="go(1)" aria-label="Next" class="absolute top-1/2 right-2 flex size-10 -translate-y-1/2 items-center justify-center rounded-full bg-black/50 text-white backdrop-blur hover:bg-black/70">
                    <x-lucide-chevron-right class="size-5" />
                </button>
            @endif
            <button type="button" x-on:click="show = false" aria-label="Close" class="absolute top-2 right-2 flex size-9 items-center justify-center rounded-full bg-black/50 text-white backdrop-blur hover:bg-black/70">
                <x-lucide-x class="size-5" />
            </button>
        </x-ui.dialog>
    </section>
@endif
