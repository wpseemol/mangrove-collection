{{-- Auth card for the password pages (forgot / reset): brand panel + title, subtitle and the form in the slot. --}}
@props(['title', 'subtitle' => null])

<div class="container py-12 md:py-16">
    <div class="mx-auto grid max-w-5xl overflow-hidden rounded-3xl border bg-card shadow-xl shadow-black/5 md:grid-cols-[5fr_6fr]">
        <x-auth.brand-panel>
            <div class="relative py-10">
                <p class="text-xs font-semibold tracking-[0.2em] text-gold uppercase">From the heart of Sundarban</p>
                <h2 class="font-heading mt-3 text-3xl leading-tight font-semibold">Pure, fresh &amp; natural — delivered to your door.</h2>
            </div>
        </x-auth.brand-panel>

        <div class="p-7 sm:p-10 md:p-12">
            <h1 class="font-heading text-3xl font-semibold tracking-tight text-foreground">{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-2 text-[15px] text-muted-foreground">{{ $subtitle }}</p>
            @endif
            <div class="mt-8">{{ $slot }}</div>
        </div>
    </div>
</div>
