{{-- Home hero: banner slider (or the static headline) plus two side banners / promo cards. --}}
@props(['hero', 'banners' => []])

@php
    $slides = array_values(array_filter($banners, fn (array $banner) => $banner['type'] === 'slide'));
    $showSlider = $hero['mode'] === 'slider' && count($slides) > 0;
    $showSide = (bool) $hero['show_side_cards'];
    $side = [
        collect($banners)->firstWhere('type', 'right_top'),
        collect($banners)->firstWhere('type', 'right_bottom'),
    ];
    $defaultPromos = \App\Support\HomeContent::defaults()['hero']['promos'];
    $autoplay = \App\Support\HomeContent::clamp($hero['autoplay_seconds'], 0, 3600, 0) * 1000;
@endphp

<div class="container pt-4 sm:pt-6">
    @if ($showSlider)
        <h1 class="sr-only">{{ \App\Support\Seo::SITE_TITLE }}</h1>
    @endif

    <div @class(['grid gap-3 sm:gap-4', 'lg:grid-cols-[2fr_1fr]' => $showSide])>
        <div class="relative overflow-hidden rounded-2xl bg-muted sm:rounded-3xl lg:min-h-105">
            @if ($showSlider)
                <div
                    x-data="carousel({ loop: {{ count($slides) > 1 ? 'true' : 'false' }}, autoplay: {{ $autoplay }} })"
                    x-on:keydown.left.prevent="prev"
                    x-on:keydown.right.prevent="next"
                    class="relative h-full"
                    role="region"
                    aria-roledescription="carousel"
                    data-slot="carousel"
                >
                    <div x-ref="viewport" class="overflow-hidden" data-slot="carousel-content">
                        <div class="ml-0 flex h-full">
                            @foreach ($slides as $index => $slide)
                                <div role="group" aria-roledescription="slide" data-slot="carousel-item" class="h-full min-w-0 shrink-0 grow-0 basis-full pl-0" wire:key="hero-slide-{{ $slide['id'] }}">
                                    <x-home.banner-link :banner="$slide" class="relative block aspect-video w-full lg:aspect-auto lg:h-full lg:min-h-105">
                                        <x-remote-image :src="$slide['image']" :alt="$slide['title'] ?? 'Mangrove Collection'" sizes="(max-width: 1024px) 100vw, 66vw" :priority="$index === 0" />
                                        <x-home.banner-caption :banner="$slide" large />
                                    </x-home.banner-link>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @if (count($slides) > 1)
                        <x-ui.button variant="outline" size="icon-sm" class="absolute inset-y-0 left-4 my-auto size-10 touch-manipulation rounded-full border-0 bg-white/80 shadow-md hover:bg-white" x-bind:disabled="!canPrev" x-on:click="prev">
                            <x-lucide-chevron-left />
                            <span class="sr-only">Previous slide</span>
                        </x-ui.button>
                        <x-ui.button variant="outline" size="icon-sm" class="absolute inset-y-0 right-4 my-auto size-10 touch-manipulation rounded-full border-0 bg-white/80 shadow-md hover:bg-white" x-bind:disabled="!canNext" x-on:click="next">
                            <x-lucide-chevron-right />
                            <span class="sr-only">Next slide</span>
                        </x-ui.button>
                        <div class="absolute bottom-4 left-1/2 flex -translate-x-1/2 gap-1.5">
                            @foreach ($slides as $index => $slide)
                                <button
                                    type="button"
                                    aria-label="Go to slide {{ $index + 1 }}"
                                    x-on:click="scrollTo({{ $index }})"
                                    @class(['h-1.5 rounded-full transition-all', 'w-6 bg-white' => $index === 0, 'w-2.5 bg-white/60' => $index !== 0])
                                    x-bind:class="{ 'w-6 bg-white': selected === {{ $index }}, 'w-2.5 bg-white/60': selected !== {{ $index }} }"
                                    wire:key="hero-dot-{{ $slide['id'] }}"
                                ></button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @else
                <x-home.static-hero :hero="$hero" />
            @endif
        </div>

        @if ($showSide)
            <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-1 lg:grid-rows-2">
                @foreach ($side as $index => $banner)
                    <div class="relative overflow-hidden rounded-2xl bg-muted sm:rounded-3xl" wire:key="hero-side-{{ $index }}">
                        @if ($banner)
                            <x-home.banner-link :banner="$banner" class="relative block aspect-16/10 h-full w-full lg:aspect-auto">
                                <x-remote-image :src="$banner['image']" :alt="$banner['title'] ?? 'Mangrove Collection'" sizes="(max-width: 1024px) 50vw, 33vw" />
                                <x-home.banner-caption :banner="$banner" />
                            </x-home.banner-link>
                        @else
                            <x-home.promo-card :promo="$hero['promos'][$index] ?? $defaultPromos[$index]" :index="$index" />
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
