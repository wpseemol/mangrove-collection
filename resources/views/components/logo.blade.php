@props(['tone' => 'dark'])

<a href="{{ url('/') }}" wire:navigate aria-label="{{ Site::name() }} home" {{ $attributes->twMerge('flex items-center gap-2.5') }}>
    <img src="{{ Site::logo() }}" alt="" width="44" height="44" class="size-11 rounded-full bg-white object-contain ring-1 ring-black/5" fetchpriority="high">
    <span class="flex flex-col leading-none">
        <span @class(['font-heading text-xl font-semibold tracking-tight', 'text-primary' => $tone === 'dark', 'text-white' => $tone !== 'dark'])>Mangrove</span>
        <span @class(['mt-1 text-[10px] font-medium tracking-[0.32em] uppercase', 'text-gold' => $tone === 'dark', 'text-white/70' => $tone !== 'dark'])>Collection</span>
    </span>
</a>
