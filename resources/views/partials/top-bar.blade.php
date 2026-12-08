@php
    $settings = Site::settings();
    $threshold = $settings['free_shipping_threshold'] ?? null;
@endphp

<div class="bg-forest text-xs text-white/80">
    <div class="container flex h-8 items-center justify-between gap-4 text-[11px] sm:h-9 sm:text-xs">
        <p class="flex items-center gap-2 truncate">
            <x-lucide-truck class="size-3.5 shrink-0 text-brand" />
            {{ $threshold ? 'Free home delivery on orders over '.Site::price($threshold) : 'Home delivery all over Bangladesh' }}
        </p>
        <div class="hidden items-center gap-5 sm:flex">
            @if (filled($settings['contact_phone'] ?? null))
                <x-contact.copy-phone :value="$settings['contact_phone']" class="flex items-center gap-1.5 hover:text-white">
                    <x-lucide-phone class="size-3.5" />
                    <span x-show="!copied">{{ $settings['contact_phone'] }}</span>
                    <span x-show="copied" x-cloak class="text-brand">Copied!</span>
                </x-contact.copy-phone>
            @endif
            <a href="{{ route('track-order') }}" wire:navigate class="hover:text-white">Track order</a>
            <a href="{{ route('contact') }}" wire:navigate class="hover:text-white">Help &amp; contact</a>
        </div>
    </div>
</div>
