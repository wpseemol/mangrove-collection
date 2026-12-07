{{-- Section title with optional eyebrow and subtitle. The slot is rendered on the right of a left-aligned heading (e.g. a "View all" link). --}}
@props(['title', 'subtitle' => null, 'eyebrow' => null, 'align' => 'center'])

<div {{ $attributes->twMerge('mb-8 flex flex-col gap-4', $align === 'center' ? 'items-center text-center' : 'sm:flex-row sm:items-end sm:justify-between') }}>
    <div @class(['max-w-2xl' => $align === 'center'])>
        @if ($eyebrow)
            <p class="mb-2 text-xs font-semibold tracking-[0.2em] text-gold uppercase">{{ $eyebrow }}</p>
        @endif
        <h2 class="font-heading text-2xl font-semibold tracking-tight text-foreground md:text-3xl">{{ $title }}</h2>
        @if ($subtitle)
            <p class="mt-2 text-[15px] text-muted-foreground">{{ $subtitle }}</p>
        @endif
    </div>
    {{ $slot }}
</div>
