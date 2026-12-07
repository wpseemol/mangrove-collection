{{-- "Our promise" band: copy and buttons on the left, numbered steps on the right. --}}
@props(['promise'])

@php
    $steps = array_values(array_filter($promise['steps'], fn (array $step) => filled($step['title']) || filled($step['text'])));
    $isSitePath = \App\Support\HomeContent::isSitePath(...);
@endphp

@if ($promise['enabled'])
    <section class="mt-24 bg-surface">
        <div class="container grid gap-12 py-20 lg:grid-cols-[1fr_1.2fr] lg:items-center">
            <div>
                @if (filled($promise['eyebrow']))
                    <p class="mb-3 text-xs font-semibold tracking-[0.2em] text-gold uppercase">{{ $promise['eyebrow'] }}</p>
                @endif
                <h2 class="font-heading text-3xl leading-tight font-semibold tracking-tight text-foreground md:text-4xl">{{ $promise['title'] }}</h2>
                @if (filled($promise['description']))
                    <p class="mt-4 max-w-md text-[15px] leading-relaxed text-muted-foreground">{{ $promise['description'] }}</p>
                @endif
                @if (filled($promise['primary_label']) || filled($promise['secondary_label']))
                    <div class="mt-8 flex flex-wrap gap-3">
                        @if (filled($promise['primary_label']) && filled($promise['primary_url']))
                            <x-ui.button :href="$promise['primary_url']" :wire:navigate="$isSitePath($promise['primary_url'])" size="lg">
                                {{ $promise['primary_label'] }} <x-lucide-arrow-right />
                            </x-ui.button>
                        @endif
                        @if (filled($promise['secondary_label']) && filled($promise['secondary_url']))
                            <x-ui.button :href="$promise['secondary_url']" :wire:navigate="$isSitePath($promise['secondary_url'])" size="lg" variant="outline">
                                {{ $promise['secondary_label'] }}
                            </x-ui.button>
                        @endif
                    </div>
                @endif
            </div>

            @if (count($steps) > 0)
                <ol class="grid gap-4 sm:grid-cols-3 lg:grid-cols-1">
                    @foreach ($steps as $index => $step)
                        <li class="flex gap-4 rounded-2xl border bg-card p-5" wire:key="promise-step-{{ $index }}">
                            <span class="relative flex size-12 shrink-0 items-center justify-center rounded-xl bg-primary text-white">
                                <x-home.icon :name="$step['icon']" class="size-5" />
                                <span class="absolute -top-2 -right-2 flex size-5 items-center justify-center rounded-full bg-gold text-[10px] font-semibold">{{ $index + 1 }}</span>
                            </span>
                            <span>
                                <span class="block font-semibold text-foreground">{{ $step['title'] }}</span>
                                <span class="mt-1 block text-sm leading-relaxed text-muted-foreground">{{ $step['text'] }}</span>
                            </span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    </section>
@endif
