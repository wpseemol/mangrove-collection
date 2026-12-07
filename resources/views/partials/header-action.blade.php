{{-- One round icon shortcut in the site header. Expects: $href, $icon (lucide name), $label, $caption, $class; optional $external, $cart. --}}
<a
    href="{{ $href }}"
    @unless ($external ?? false) wire:navigate @endunless
    @if ($cart ?? false)
        x-data="cartSummary({{ Site::cartCount() }}, @js(Site::price(app(\App\Services\CartService::class)->subtotal())), @js(Site::currencySymbol()))"
        x-on:cart-updated.window="update($event.detail)"
    @endif
    class="{{ \App\Support\Tw::merge('group flex items-center gap-2.5 rounded-lg px-2 py-1.5 transition-colors hover:bg-muted', $class ?? '') }}"
>
    <span class="relative flex size-10 items-center justify-center rounded-full bg-secondary text-primary transition-colors group-hover:bg-primary group-hover:text-white">
        <x-dynamic-component :component="'lucide-'.$icon" class="size-5" stroke-width="1.8" />
        @if ($cart ?? false)
            <span
                x-show="count > 0"
                x-text="badge"
                @if (Site::cartCount() === 0) x-cloak @endif
                class="absolute -top-1 -right-1 flex min-w-5 items-center justify-center rounded-full bg-gold px-1 text-[10px] leading-5 font-semibold text-white ring-2 ring-background"
            >{{ Site::cartCount() > 99 ? '99+' : Site::cartCount() }}</span>
        @endif
    </span>
    <span class="hidden leading-tight xl:block">
        <span class="block text-[11px] text-muted-foreground" @if ($cart ?? false) x-text="caption" @endif>{{ $caption }}</span>
        <span class="block text-sm font-semibold text-foreground" @if ($cart ?? false) x-text="subtotal" @endif>{{ $label }}</span>
    </span>
</a>
