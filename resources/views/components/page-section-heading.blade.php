{{-- Larger centred heading for content pages (About, Contact) where every part is optional. --}}
@props(['eyebrow' => null, 'title' => null, 'subtitle' => null])

@if ($eyebrow || $title || $subtitle)
    <header {{ $attributes->twMerge('mx-auto mb-12 max-w-2xl text-center') }}>
        @if ($eyebrow)
            <p class="mb-3 text-xs font-semibold tracking-[0.2em] text-gold uppercase">{{ $eyebrow }}</p>
        @endif
        @if ($title)
            <h2 class="font-heading text-3xl leading-tight font-semibold tracking-tight text-balance text-foreground md:text-4xl">{{ $title }}</h2>
        @endif
        @if ($subtitle)
            <p class="mt-4 text-[15px] leading-relaxed text-pretty text-muted-foreground">{{ $subtitle }}</p>
        @endif
    </header>
@endif
