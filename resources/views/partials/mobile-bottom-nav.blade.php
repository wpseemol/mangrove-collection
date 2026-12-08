@php
    $user = auth()->user();
    $staff = (bool) $user?->isStaff();

    $tabs = [
        ['href' => route('home'), 'label' => 'Home', 'icon' => 'house', 'active' => request()->routeIs('home')],
        ['href' => route('categories'), 'label' => 'Categories', 'icon' => 'layout-grid', 'active' => request()->routeIs('categories')],
        ['href' => route('shop'), 'label' => 'Shop', 'icon' => 'store', 'active' => request()->routeIs('shop', 'product.show')],
        ['label' => 'Cart', 'icon' => 'shopping-bag', 'active' => request()->routeIs('cart', 'checkout'), 'badge' => true, 'drawer' => true],
        $staff
            ? ['href' => route('dashboard'), 'label' => 'Dashboard', 'icon' => 'layout-dashboard', 'active' => false, 'external' => true]
            : [
                'href' => $user ? route('account') : route('login'),
                'label' => $user ? 'Account' : 'Sign in',
                'icon' => 'user-round',
                'active' => request()->routeIs('account', 'account.*', 'login', 'register'),
            ],
    ];
@endphp

<nav
    aria-label="Primary"
    x-data
    x-bind:class="$store.scroll.hidden && 'translate-y-full'"
    x-on:focusin="$store.scroll.reset()"
    class="fixed inset-x-0 bottom-0 z-40 border-t bg-background/95 pb-[env(safe-area-inset-bottom)] backdrop-blur transition-transform duration-300 ease-out motion-reduce:transition-none supports-[backdrop-filter]:bg-background/85 md:hidden"
>
    <ul class="grid h-16 grid-cols-5">
        @foreach ($tabs as $tab)
            <li>
                @if ($tab['drawer'] ?? false)
                    <button
                        type="button"
                        x-on:click="Livewire.dispatch('cart-open')"
                        aria-label="Open cart"
                        @class([
                            'flex h-full w-full flex-col items-center justify-center gap-1 text-[11px] font-medium transition-colors',
                            $tab['active'] ? 'text-primary' : 'text-muted-foreground active:text-foreground',
                        ])
                    >
                        <span class="relative">
                            <x-dynamic-component :component="'lucide-'.$tab['icon']" class="size-[22px]" stroke-width="{{ $tab['active'] ? 2.2 : 1.8 }}" />
                            <span
                                x-data="cartSummary({{ Site::cartCount() }})"
                                x-on:cart-updated.window="update($event.detail)"
                                x-show="count > 0"
                                x-text="badge"
                                @if (Site::cartCount() === 0) x-cloak @endif
                                class="absolute -top-1.5 -right-2.5 flex min-w-[18px] items-center justify-center rounded-full bg-gold px-1 text-[10px] leading-[18px] font-semibold text-white ring-2 ring-background"
                            >{{ Site::cartCount() > 99 ? '99+' : Site::cartCount() }}</span>
                        </span>
                        {{ $tab['label'] }}
                    </button>
                @else
                    <a
                        href="{{ $tab['href'] }}"
                        @unless ($tab['external'] ?? false) wire:navigate @endunless
                        @if ($tab['active']) aria-current="page" @endif
                        @class([
                            'flex h-full flex-col items-center justify-center gap-1 text-[11px] font-medium transition-colors',
                            $tab['active'] ? 'text-primary' : 'text-muted-foreground active:text-foreground',
                        ])
                    >
                        <span class="relative">
                            <x-dynamic-component :component="'lucide-'.$tab['icon']" class="size-[22px]" stroke-width="{{ $tab['active'] ? 2.2 : 1.8 }}" />
                        </span>
                        {{ $tab['label'] }}
                    </a>
                @endif
            </li>
        @endforeach
    </ul>
</nav>
