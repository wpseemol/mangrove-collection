@use('App\Support\CmsContent')

@php
    ['hero' => $hero, 'stats' => $stats, 'story' => $story, 'values' => $values, 'process' => $process, 'milestones' => $milestones, 'team' => $team, 'gallery' => $gallery, 'cta' => $cta] = $content;
    $statItems = CmsContent::filled($stats['items']);
    $valueItems = CmsContent::filled($values['items']);
    $steps = CmsContent::filled($process['steps']);
    $milestoneItems = CmsContent::filled($milestones['items']);
    $members = CmsContent::filled($team['members']);
    $images = array_values(array_filter($gallery['images'], fn ($item) => filled($item['image'])));
    $richLink = 'font-medium text-primary underline decoration-primary/30 underline-offset-4 hover:decoration-primary';
@endphp

<div class="pb-4">
    {{-- Hero --}}
    <section class="relative overflow-hidden bg-linear-to-br from-[#0d4a36] via-[#0d4a36] to-forest text-white">
        @if ($hero['image'])
            <x-remote-image :src="$hero['image']" alt="" sizes="100vw" priority />
            <div class="absolute inset-0 bg-linear-to-r from-black/80 via-black/55 to-black/20"></div>
        @else
            <div class="pointer-events-none absolute -top-32 -right-24 size-96 rounded-full bg-brand/25 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-40 left-1/4 size-96 rounded-full bg-gold/15 blur-3xl"></div>
            <img
                src="{{ asset('assets/logo.png') }}"
                alt=""
                width="300"
                height="300"
                fetchpriority="high"
                class="pointer-events-none absolute top-1/2 right-[6%] hidden size-72 -translate-y-1/2 rounded-full bg-white/95 object-contain p-5 shadow-2xl ring-[12px] ring-white/10 lg:block"
            >
        @endif

        <div class="relative container pb-24 md:pb-32">
            <x-breadcrumb :items="[['label' => $title]]" class="text-white/70 [&_a]:text-white/70 [&_a:hover]:text-white [&_[aria-current=page]]:text-white" />
            <div class="max-w-2xl pt-6 md:pt-12">
                @if ($hero['eyebrow'])
                    <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium tracking-wide text-white/90 ring-1 ring-white/15">
                        <x-lucide-sparkles class="size-3.5 text-gold" /> {{ $hero['eyebrow'] }}
                    </p>
                @endif
                <h1 class="font-heading mt-5 text-4xl leading-[1.08] font-semibold tracking-tight text-balance md:text-5xl lg:text-6xl">
                    {{ $hero['title'] ?: $title }}
                    @if ($hero['highlight'])
                        <span class="text-gold">{{ $hero['highlight'] }}</span>
                    @endif
                </h1>
                @if ($hero['description'])
                    <p class="mt-5 max-w-xl text-base leading-relaxed text-pretty text-white/80 md:text-lg">{{ $hero['description'] }}</p>
                @endif
                <x-cms.link-buttons tone="dark" :primary="[$hero['primary_label'], $hero['primary_url']]" :secondary="[$hero['secondary_label'], $hero['secondary_url']]" />
            </div>
        </div>
    </section>

    {{-- Stats --}}
    @if ($stats['enabled'] && count($statItems) > 0)
        <div class="relative z-10 container -mt-14 md:-mt-16">
            {{-- The 1px gap over a border-coloured background draws the dividers between cells. --}}
            <dl @class([
                'grid grid-cols-2 gap-px overflow-hidden rounded-2xl border bg-border shadow-xl shadow-black/5',
                'md:grid-cols-4' => count($statItems) >= 4,
                'md:grid-cols-3' => count($statItems) === 3,
                'md:grid-cols-2' => count($statItems) < 3,
            ])>
                @foreach ($statItems as $index => $stat)
                    <div wire:key="stat-{{ $index }}" @class(['flex flex-col-reverse bg-card px-5 py-6 text-center md:py-8', 'max-md:col-span-2' => count($statItems) % 2 === 1 && $index === count($statItems) - 1])>
                        <dt class="mt-1 text-xs text-muted-foreground md:text-sm">{{ $stat['label'] }}</dt>
                        <dd class="font-heading text-2xl font-semibold text-primary md:text-4xl">{{ $stat['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    @endif

    {{-- Story --}}
    @if ($story['enabled'] && ($story['title'] || $story['body']))
        <div class="container mt-20 md:mt-28">
            <div class="grid items-center gap-12 lg:grid-cols-2 lg:gap-16">
                <div class="relative">
                    <div class="relative aspect-[4/5] overflow-hidden rounded-3xl shadow-2xl shadow-forest/20 sm:aspect-[4/3] lg:aspect-[4/5]">
                        @if ($story['image'])
                            <x-remote-image :src="$story['image']" :alt="$story['title'] ?: 'Our story'" sizes="(max-width: 1024px) 100vw, 50vw" />
                        @else
                            <x-cms.brand-panel />
                        @endif
                    </div>
                    <div class="pointer-events-none absolute -bottom-5 -left-5 -z-10 hidden size-40 rounded-3xl border-2 border-dashed border-gold/40 sm:block"></div>
                    @if ($story['quote'])
                        <figure class="relative mx-4 -mt-16 rounded-2xl border bg-card p-6 shadow-xl sm:absolute sm:right-[-1.5rem] sm:-bottom-10 sm:mx-0 sm:mt-0 sm:max-w-xs">
                            <x-lucide-quote class="size-7 text-gold" />
                            <blockquote class="font-heading mt-2 text-lg leading-snug font-medium text-foreground">“{{ $story['quote'] }}”</blockquote>
                            @if ($story['quote_author'])
                                <figcaption class="mt-3 text-sm text-muted-foreground">— {{ $story['quote_author'] }}</figcaption>
                            @endif
                        </figure>
                    @endif
                </div>

                <div @class(['sm:mt-10 lg:mt-0' => $story['quote']])>
                    @if ($story['eyebrow'])
                        <p class="mb-3 text-xs font-semibold tracking-[0.2em] text-gold uppercase">{{ $story['eyebrow'] }}</p>
                    @endif
                    @if ($story['title'])
                        <h2 class="font-heading text-3xl leading-tight font-semibold tracking-tight text-balance text-foreground md:text-4xl">{{ $story['title'] }}</h2>
                    @endif
                    @if ($story['body'])
                        <x-cms.rich-text
                            :text="$story['body']"
                            class="mt-6 space-y-4 text-[15px] leading-7 text-pretty text-muted-foreground md:text-base md:leading-8"
                            strong-class="font-semibold text-foreground"
                            :link-class="$richLink"
                        />
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Values --}}
    @if ($values['enabled'] && count($valueItems) > 0)
        <section class="mt-24 bg-surface py-20 md:mt-32">
            <div class="container">
                <x-page-section-heading :eyebrow="$values['eyebrow']" :title="$values['title']" :subtitle="$values['subtitle']" />
                <div @class(['grid gap-5 sm:grid-cols-2', 'lg:grid-cols-4' => count($valueItems) >= 4, 'lg:grid-cols-3' => count($valueItems) === 3])>
                    @foreach ($valueItems as $index => $item)
                        <article wire:key="value-{{ $index }}" class="group relative overflow-hidden rounded-2xl border bg-card p-7 transition-all duration-300 hover:-translate-y-1 hover:border-primary/30 hover:shadow-xl hover:shadow-forest/10">
                            <div class="pointer-events-none absolute -top-16 -right-16 size-36 rounded-full bg-primary/5 transition-transform duration-500 group-hover:scale-150"></div>
                            <span class="relative flex size-13 items-center justify-center rounded-2xl bg-primary text-white shadow-lg shadow-primary/25 transition-transform duration-300 group-hover:scale-110 group-hover:-rotate-6">
                                <x-cms.icon :name="$item['icon']" class="size-6" />
                            </span>
                            <h3 class="font-heading relative mt-6 text-lg font-semibold text-foreground">{{ $item['title'] }}</h3>
                            <p class="relative mt-2 text-sm leading-relaxed text-muted-foreground">{{ $item['text'] }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Process --}}
    @if ($process['enabled'] && count($steps) > 0)
        <div class="container mt-24 md:mt-28">
            <x-page-section-heading :eyebrow="$process['eyebrow']" :title="$process['title']" :subtitle="$process['subtitle']" />
            <ol @class(['relative grid gap-10 sm:grid-cols-2 lg:gap-6', 'lg:grid-cols-4' => count($steps) >= 4, 'lg:grid-cols-3' => count($steps) === 3])>
                <span aria-hidden="true" class="absolute top-8 right-[12%] left-[12%] hidden border-t-2 border-dashed border-primary/25 lg:block"></span>
                @foreach ($steps as $index => $step)
                    <li wire:key="step-{{ $index }}" class="relative flex flex-col items-center text-center">
                        <span class="relative flex size-16 items-center justify-center rounded-full bg-card text-primary shadow-lg ring-1 ring-border">
                            <x-cms.icon :name="$step['icon']" class="size-7" />
                            <span class="absolute -top-1 -right-1 flex size-6 items-center justify-center rounded-full bg-gold text-[11px] font-bold text-white ring-4 ring-background">{{ $index + 1 }}</span>
                        </span>
                        <h3 class="font-heading mt-5 text-base font-semibold text-foreground">{{ $step['title'] }}</h3>
                        <p class="mt-2 max-w-60 text-sm leading-relaxed text-muted-foreground">{{ $step['text'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif

    {{-- Milestones --}}
    @if ($milestones['enabled'] && count($milestoneItems) > 0)
        <div class="container mt-24 md:mt-32">
            <x-page-section-heading :eyebrow="$milestones['eyebrow']" :title="$milestones['title']" :subtitle="$milestones['subtitle']" />
            <ol class="relative mx-auto max-w-4xl">
                <span aria-hidden="true" class="absolute top-2 bottom-2 left-[1.15rem] w-px bg-linear-to-b from-primary/50 via-primary/25 to-transparent md:left-1/2"></span>
                @foreach ($milestoneItems as $index => $item)
                    <li wire:key="milestone-{{ $index }}" @class(['relative pb-10 pl-14 last:pb-0 md:w-1/2 md:pl-0', 'md:pr-12 md:text-right' => $index % 2 === 0, 'md:ml-auto md:pl-12' => $index % 2 === 1])>
                        <span aria-hidden="true" @class([
                            'absolute top-1 left-2.5 flex size-4 items-center justify-center rounded-full bg-primary ring-4 ring-primary/15',
                            'md:right-[-0.5rem] md:left-auto' => $index % 2 === 0,
                            'md:left-[-0.5rem]' => $index % 2 === 1,
                        ])></span>
                        @if ($item['year'])
                            <span class="inline-block rounded-full bg-gold/15 px-3 py-0.5 text-xs font-bold tracking-wider text-gold">{{ $item['year'] }}</span>
                        @endif
                        <h3 class="font-heading mt-2 text-lg font-semibold text-foreground">{{ $item['title'] }}</h3>
                        @if ($item['text'])
                            <p class="mt-1.5 text-sm leading-relaxed text-muted-foreground">{{ $item['text'] }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>
    @endif

    {{-- Team --}}
    @if ($team['enabled'] && count($members) > 0)
        <div class="container mt-24 md:mt-32">
            <x-page-section-heading :eyebrow="$team['eyebrow']" :title="$team['title']" :subtitle="$team['subtitle']" />
            <div class="grid grid-cols-2 gap-4 sm:gap-6 md:grid-cols-3 lg:grid-cols-4">
                @foreach ($members as $index => $member)
                    @php($initials = collect(preg_split('/\s+/', trim($member['name'])))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->join(''))
                    <article wire:key="member-{{ $index }}" class="group overflow-hidden rounded-2xl border bg-card transition-shadow hover:shadow-xl hover:shadow-forest/10">
                        <div class="relative aspect-square overflow-hidden bg-secondary">
                            @if ($member['image'])
                                <x-remote-image :src="$member['image']" :alt="$member['name']" sizes="(max-width: 768px) 50vw, 25vw" class="transition-transform duration-500 group-hover:scale-105" />
                            @else
                                <span class="font-heading absolute inset-0 flex items-center justify-center text-4xl font-semibold text-primary/60">{{ $initials ?: '?' }}</span>
                            @endif
                        </div>
                        <div class="p-4 sm:p-5">
                            <h3 class="font-semibold text-foreground">{{ $member['name'] }}</h3>
                            @if ($member['role'])
                                <p class="text-xs font-medium tracking-wide text-primary uppercase">{{ $member['role'] }}</p>
                            @endif
                            @if ($member['bio'])
                                <p class="mt-2 line-clamp-4 text-sm leading-relaxed text-muted-foreground">{{ $member['bio'] }}</p>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Gallery --}}
    @if ($gallery['enabled'] && count($images) > 0)
        <div class="container mt-24 md:mt-32">
            <x-page-section-heading :eyebrow="$gallery['eyebrow']" :title="$gallery['title']" :subtitle="$gallery['subtitle']" />
            <div class="grid auto-rows-[10rem] grid-cols-2 gap-3 sm:auto-rows-[13rem] sm:gap-4 md:grid-cols-4">
                @foreach ($images as $index => $item)
                    <figure wire:key="about-image-{{ $index }}" @class(['group relative overflow-hidden rounded-2xl bg-muted', 'col-span-2 row-span-2' => $index % 5 === 0])>
                        <x-remote-image
                            :src="$item['image']"
                            :alt="$item['caption'] ?: ''"
                            :sizes="$index % 5 === 0 ? '(max-width: 768px) 100vw, 50vw' : '(max-width: 768px) 50vw, 25vw'"
                            class="transition-transform duration-700 group-hover:scale-105"
                        />
                        @if ($item['caption'])
                            <figcaption class="absolute inset-x-0 bottom-0 bg-linear-to-t from-black/75 to-transparent p-4 pt-10 text-sm font-medium text-white">{{ $item['caption'] }}</figcaption>
                        @endif
                    </figure>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Call to action --}}
    @if ($cta['enabled'] && $cta['title'])
        <div class="container mt-24 md:mt-32">
            <div class="relative overflow-hidden rounded-3xl bg-linear-to-br from-[#0d4a36] via-[#0d4a36] to-forest px-6 py-14 text-center text-white sm:px-12 md:py-20">
                <div class="pointer-events-none absolute -top-24 -left-24 size-72 rounded-full bg-brand/25 blur-3xl"></div>
                <div class="pointer-events-none absolute -right-24 -bottom-24 size-72 rounded-full bg-gold/20 blur-3xl"></div>
                <div class="relative mx-auto max-w-2xl">
                    <h2 class="font-heading text-3xl leading-tight font-semibold tracking-tight text-balance md:text-4xl">{{ $cta['title'] }}</h2>
                    @if ($cta['description'])
                        <p class="mt-4 text-base leading-relaxed text-white/80">{{ $cta['description'] }}</p>
                    @endif
                    <div class="flex justify-center [&>div]:justify-center">
                        <x-cms.link-buttons tone="dark" :primary="[$cta['primary_label'], $cta['primary_url']]" :secondary="[$cta['secondary_label'], $cta['secondary_url']]" />
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
