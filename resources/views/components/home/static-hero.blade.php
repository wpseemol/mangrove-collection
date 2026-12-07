{{-- Headline hero; also shown in slider mode until slides are uploaded from the dashboard. --}}
@props(['hero'])

@php
    $isSitePath = \App\Support\HomeContent::isSitePath(...);
@endphp

<div class="relative flex h-full min-h-80 flex-col justify-center overflow-hidden bg-linear-to-br from-[#0d4a36] via-[#0d4a36] to-forest p-6 text-white sm:min-h-90 md:p-12 lg:min-h-105">
    @if (filled($hero['image']))
        <x-remote-image :src="$hero['image']" alt="" sizes="(max-width: 1024px) 100vw, 66vw" priority />
        <div class="absolute inset-0 bg-linear-to-r from-black/75 via-black/45 to-black/10"></div>
    @else
        <div class="pointer-events-none absolute -top-24 -right-24 size-80 rounded-full bg-brand/25 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-32 left-1/3 size-80 rounded-full bg-gold/20 blur-3xl"></div>
        <img
            src="{{ asset('assets/logo.png') }}"
            alt=""
            width="260"
            height="260"
            decoding="async"
            class="pointer-events-none absolute top-1/2 right-10 hidden size-60 -translate-y-1/2 rounded-full bg-white/95 object-contain p-4 opacity-95 shadow-2xl ring-8 ring-white/10 xl:block"
        >
    @endif

    <div class="relative max-w-lg xl:max-w-[58%]">
        @if (filled($hero['eyebrow']))
            <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium tracking-wide text-white/90 ring-1 ring-white/15">
                <x-lucide-sparkles class="size-3.5 text-gold" /> {{ $hero['eyebrow'] }}
            </p>
        @endif
        @if (filled($hero['title']) || filled($hero['highlight']))
            <h1 class="mt-5 font-heading text-[2rem] leading-[1.1] font-semibold tracking-tight sm:text-4xl md:text-5xl">
                {{ $hero['title'] }}
                @if (filled($hero['highlight']))
                    <span class="text-gold">{{ $hero['highlight'] }}</span>
                @endif
            </h1>
        @endif
        @if (filled($hero['description']))
            <p class="mt-4 max-w-md text-[15px] leading-relaxed text-white/80">{{ $hero['description'] }}</p>
        @endif
        <div class="mt-8 flex flex-wrap gap-3">
            @if (filled($hero['primary_label']) && filled($hero['primary_url']))
                <x-ui.button :href="$hero['primary_url']" :wire:navigate="$isSitePath($hero['primary_url'])" size="lg" class="bg-white text-[#0d4a36] hover:bg-white/90">
                    {{ $hero['primary_label'] }} <x-lucide-arrow-right />
                </x-ui.button>
            @endif
            @if (filled($hero['secondary_label']) && filled($hero['secondary_url']))
                <x-ui.button :href="$hero['secondary_url']" :wire:navigate="$isSitePath($hero['secondary_url'])" size="lg" variant="outline" class="border-white/30 bg-transparent text-white hover:bg-white/10 hover:text-white">
                    {{ $hero['secondary_label'] }}
                </x-ui.button>
            @endif
        </div>
    </div>
</div>
