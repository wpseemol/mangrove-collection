{{-- Numbered checkout step card. --}}
@props(['step', 'title'])

<section {{ $attributes->twMerge('scroll-mt-32 rounded-2xl border bg-card p-6') }}>
    <h2 class="mb-5 flex items-center gap-3 text-lg font-semibold text-foreground">
        <span class="flex size-8 items-center justify-center rounded-full bg-primary text-sm text-white">{{ $step }}</span>
        {{ $title }}
    </h2>
    {{ $slot }}
</section>
