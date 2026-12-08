{{-- One round icon shortcut in the site header. Expects: $icon, $label, $caption, $class; either $opensDrawer (cart) or $href (+ optional $external). --}}
@if ($opensDrawer ?? false)
    <button
        type="button"
        x-data="cartSummary({{ Site::cartCount() }}, @js(Site::price(app(\App\Services\CartService::class)->subtotal())), @js(Site::currencySymbol()))"
        x-on:cart-updated.window="update($event.detail)"
        x-on:click.prevent="Livewire.dispatch('cart-open')"
        aria-label="Open cart"
        class="{{ \App\Support\Tw::merge('group flex items-center gap-2.5 rounded-lg px-2 py-1.5 transition-colors hover:bg-muted', $class ?? '') }}"
    >
        <span class="relative flex size-10 items-center justify-center rounded-full bg-secondary text-primary transition-colors group-hover:bg-primary group-hover:text-white">
            <x-dynamic-component :component="'lucide-'.$icon" class="size-5" stroke-width="1.8" />
            <span
                x-show="count > 0"
                x-text="badge"
                @if (Site::cartCount() === 0) x-cloak @endif
                class="absolute -top-1 -right-1 flex min-w-5 items-center justify-center rounded-full bg-gold px-1 text-[10px] leading-5 font-semibold text-white ring-2 ring-background"
            >{{ Site::cartCount() > 99 ? '99+' : Site::cartCount() }}</span>
        </span>
        <span class="hidden leading-tight xl:block">
            <span class="block text-[11px] text-muted-foreground" x-text="caption">{{ $caption }}</span>
            <span class="block text-sm font-semibold text-foreground" x-text="subtotal">{{ $label }}</span>
        </span>
    </button>
@else
    <a
        href="{{ $href }}"
        @unless ($external ?? false) wire:navigate @endunless
        class="{{ \App\Support\Tw::merge('group flex items-center gap-2.5 rounded-lg px-2 py-1.5 transition-colors hover:bg-muted', $class ?? '') }}"
    >
        <span class="relative flex size-10 items-center justify-center rounded-full bg-secondary text-primary transition-colors group-hover:bg-primary group-hover:text-white">
            <x-dynamic-component :component="'lucide-'.$icon" class="size-5" stroke-width="1.8" />
        </span>
        <span class="hidden leading-tight xl:block">
            <span class="block text-[11px] text-muted-foreground">{{ $caption }}</span>
            <span class="block text-sm font-semibold text-foreground">{{ $label }}</span>
        </span>
    </a>
@endif
