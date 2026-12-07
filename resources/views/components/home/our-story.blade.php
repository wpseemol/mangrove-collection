{{-- Short "Our story" teaser at the bottom of the home page, linking to the full About page. --}}
@props(['story'])

@php
    $stats = array_values(array_filter($story['stats'], fn (array $stat) => filled($stat['value']) || filled($stat['label'])));
@endphp

@if ($story['enabled'] && (filled($story['title']) || filled($story['body'])))
    <div class="container mt-20">
        <div class="grid overflow-hidden rounded-3xl border bg-card lg:grid-cols-[1fr_1.1fr]">
            <div class="relative min-h-64 overflow-hidden bg-linear-to-br from-[#0d4a36] via-[#0d4a36] to-forest sm:min-h-80">
                @if (filled($story['image']))
                    <x-remote-image :src="$story['image']" :alt="$story['title'] ?: 'Our story'" sizes="(max-width: 1024px) 100vw, 45vw" />
                    <div class="absolute inset-0 bg-linear-to-t from-black/40 via-transparent to-transparent"></div>
                @else
                    <div class="pointer-events-none absolute -top-20 -left-20 size-72 rounded-full bg-brand/25 blur-3xl"></div>
                    <div class="pointer-events-none absolute -right-16 -bottom-24 size-72 rounded-full bg-gold/20 blur-3xl"></div>
                    <div class="absolute inset-0 flex items-center justify-center">
                        <img
                            src="{{ asset('assets/logo.png') }}"
                            alt=""
                            width="200"
                            height="200"
                            loading="lazy"
                            decoding="async"
                            class="size-36 rounded-full bg-white/95 object-contain p-3 shadow-2xl ring-8 ring-white/10 sm:size-44"
                        >
                    </div>
                @endif
            </div>

            <div class="flex flex-col justify-center p-6 sm:p-10 lg:p-12">
                @if (filled($story['eyebrow']))
                    <p class="mb-3 text-xs font-semibold tracking-[0.2em] text-gold uppercase">{{ $story['eyebrow'] }}</p>
                @endif
                @if (filled($story['title']))
                    <h2 class="font-heading text-2xl leading-tight font-semibold tracking-tight text-foreground md:text-3xl">{{ $story['title'] }}</h2>
                @endif
                <div class="mt-4 space-y-3 text-[15px] leading-relaxed text-muted-foreground">
                    @foreach (\App\Support\HomeContent::paragraphs($story['body']) as $line)
                        <p>{{ $line }}</p>
                    @endforeach
                </div>

                @if (count($stats) > 0)
                    <dl class="mt-8 grid grid-cols-3 gap-4 border-t pt-6">
                        @foreach ($stats as $index => $stat)
                            <div class="min-w-0" wire:key="story-stat-{{ $index }}">
                                <dt class="sr-only">{{ $stat['label'] }}</dt>
                                <dd class="font-heading text-xl font-semibold text-primary sm:text-2xl">{{ $stat['value'] }}</dd>
                                <dd class="mt-0.5 text-xs leading-snug text-muted-foreground sm:text-sm">{{ $stat['label'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif

                @if (filled($story['button_label']) && filled($story['button_url']))
                    <div class="mt-8">
                        <x-ui.button :href="$story['button_url']" :wire:navigate="\App\Support\HomeContent::isSitePath($story['button_url'])" size="lg">
                            {{ $story['button_label'] }} <x-lucide-arrow-right />
                        </x-ui.button>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endif
