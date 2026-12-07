{{--
    Text cards about the store (sourcing, delivery, quality...). Every card stays in the page markup so
    search engines can read it; cards past `visible_count` are only hidden until "Read more".
--}}
@props(['info'])

@php
    $cards = array_values(array_filter($info['items'], fn (array $card) => filled($card['title']) || filled($card['body'])));
    $visible = $info['visible_count'] > 0 ? (int) $info['visible_count'] : count($cards);
    $collapsible = count($cards) > $visible;
    $listId = 'home-info';
@endphp

@if ($info['enabled'] && count($cards) > 0)
    <section x-data="{ expanded: false }" @if (filled($info['title'])) aria-labelledby="{{ $listId }}-title" @endif class="mt-24">
        <div class="container">
            @if (filled($info['eyebrow']) || filled($info['title']) || filled($info['subtitle']))
                <header class="mx-auto mb-12 max-w-2xl text-center">
                    @if (filled($info['eyebrow']))
                        <p class="mb-3 text-xs font-semibold tracking-[0.2em] text-gold uppercase">{{ $info['eyebrow'] }}</p>
                    @endif
                    @if (filled($info['title']))
                        <h2 id="{{ $listId }}-title" class="font-heading text-3xl leading-tight font-semibold tracking-tight text-balance text-foreground md:text-4xl">
                            {{ $info['title'] }}
                        </h2>
                    @endif
                    @if (filled($info['subtitle']))
                        <p class="mt-4 text-[15px] leading-relaxed text-pretty text-muted-foreground">{{ $info['subtitle'] }}</p>
                    @endif
                </header>
            @endif

            <div id="{{ $listId }}" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($cards as $index => $card)
                    <article
                        @class([
                            'group relative flex flex-col overflow-hidden rounded-2xl border border-white/10 bg-forest p-7 text-white shadow-lg shadow-forest/10 transition-all duration-300 hover:-translate-y-1 hover:border-gold/40 hover:shadow-xl hover:shadow-forest/20',
                            'hidden' => $index >= $visible,
                        ])
                        @if ($index >= $visible) x-bind:class="{ 'hidden': ! expanded }" @endif
                        wire:key="info-card-{{ $index }}"
                    >
                        <div class="pointer-events-none absolute -top-24 -right-24 size-48 rounded-full bg-brand/15 blur-3xl transition-opacity duration-300 group-hover:opacity-80"></div>
                        <div class="relative mb-5 flex items-center gap-3">
                            <span class="font-heading text-sm font-semibold tracking-widest text-gold tabular-nums">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="h-px flex-1 bg-linear-to-r from-gold/50 to-transparent"></span>
                        </div>
                        @if (filled($card['title']))
                            <h3 class="relative font-heading text-lg leading-snug font-semibold tracking-tight text-balance">{{ $card['title'] }}</h3>
                        @endif
                        @if (filled($card['body']))
                            <x-home.rich-text
                                :text="$card['body']"
                                class="relative mt-3 text-[15px] leading-7 text-pretty text-white/75"
                                strong-class="font-semibold text-white"
                                link-class="font-medium text-[#9fe0b8] underline decoration-[#9fe0b8]/40 decoration-1 underline-offset-4 transition-colors hover:text-gold hover:decoration-gold focus-visible:rounded-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold"
                            />
                        @endif
                    </article>
                @endforeach
            </div>

            @if ($collapsible)
                <div class="mt-10 flex justify-center">
                    <x-ui.button
                        size="lg"
                        variant="outline"
                        aria-expanded="false"
                        aria-controls="{{ $listId }}"
                        x-bind:aria-expanded="expanded.toString()"
                        x-on:click="expanded = ! expanded"
                        class="min-w-44 rounded-full"
                    >
                        <span x-text="expanded ? {{ Js::from($info['read_less_label'] ?: 'Show less') }} : {{ Js::from($info['read_more_label'] ?: 'Read more') }}">{{ $info['read_more_label'] ?: 'Read more' }}</span>
                        <x-lucide-chevron-down class="transition-transform duration-300" x-bind:class="expanded && 'rotate-180'" />
                    </x-ui.button>
                </div>
            @endif
        </div>
    </section>
@endif
