{{-- Brand-green panel with the logo, used wherever an image is optional and not set. --}}
<div {{ $attributes->twMerge('absolute inset-0 overflow-hidden bg-linear-to-br from-[#0d4a36] via-[#0d4a36] to-forest') }}>
    <div class="pointer-events-none absolute -top-20 -left-20 size-72 rounded-full bg-brand/25 blur-3xl"></div>
    <div class="pointer-events-none absolute -right-16 -bottom-24 size-72 rounded-full bg-gold/20 blur-3xl"></div>
    <div class="absolute inset-0 flex items-center justify-center">
        <img src="{{ asset('assets/logo.png') }}" alt="" width="200" height="200" loading="lazy" class="size-36 rounded-full bg-white/95 object-contain p-3 shadow-2xl ring-8 ring-white/10 sm:size-44">
    </div>
</div>
