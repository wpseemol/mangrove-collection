@php
    $categories = Catalog::categories();
    $menuItem = 'flex items-center justify-between rounded-md px-2 py-2 text-sm outline-none hover:bg-accent hover:text-accent-foreground focus-visible:bg-accent focus-visible:text-accent-foreground';

    $links = [
        ['href' => route('home'), 'label' => 'Home', 'active' => request()->routeIs('home')],
        ['href' => route('shop'), 'label' => 'Shop', 'active' => request()->routeIs('shop')],
        ['href' => route('blog'), 'label' => 'Blog', 'active' => request()->routeIs('blog', 'blog.*')],
        ['href' => route('about'), 'label' => 'Our story', 'active' => request()->routeIs('about')],
        ['href' => route('contact'), 'label' => 'Contact', 'active' => request()->routeIs('contact')],
    ];
@endphp

<nav aria-label="Main" class="relative z-10 hidden border-b bg-card md:block">
    <div class="container flex h-12 items-center gap-8">
        <div
            class="relative"
            x-data="{ open: false }"
            x-on:mouseenter="open = true"
            x-on:mouseleave="open = false"
            x-on:focusin="open = true"
            x-on:focusout="$el.contains($event.relatedTarget) || (open = false)"
            x-on:keydown.escape="open = false"
        >
            <button
                type="button"
                aria-haspopup="true"
                x-bind:aria-expanded="open"
                aria-expanded="false"
                class="flex h-9 items-center gap-2 rounded-lg bg-primary px-4 text-sm font-medium text-white outline-none hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-primary/50"
            >
                <x-lucide-layout-grid class="size-4" /> Browse categories
                <x-lucide-chevron-down class="size-3.5 opacity-80 transition-transform duration-200" x-bind:class="open && 'rotate-180'" />
            </button>

            <div x-show="open" x-cloak class="absolute top-full left-0 z-50 pt-2">
                <div class="w-64 rounded-lg bg-popover p-1.5 text-popover-foreground shadow-md ring-1 ring-foreground/10 animate-in fade-in-0 zoom-in-95 slide-in-from-top-2 duration-150">
                    @foreach ($categories as $category)
                        <a href="{{ route('shop', ['category' => $category['slug']]) }}" wire:navigate x-on:click="open = false" class="{{ $menuItem }}">
                            <span class="flex min-w-0 items-center gap-2.5">
                                <x-category-thumb :category="$category" />
                                <span class="truncate">{{ $category['name'] }}</span>
                            </span>
                            @if (array_key_exists('products_count', $category))
                                <span class="text-xs text-muted-foreground">{{ $category['products_count'] }}</span>
                            @endif
                        </a>
                    @endforeach
                    @if ($categories)
                        <div class="-mx-1.5 my-1 h-px bg-border"></div>
                    @endif
                    <a href="{{ route('categories') }}" wire:navigate x-on:click="open = false" class="{{ $menuItem }} font-medium text-primary">View all categories</a>
                </div>
            </div>
        </div>

        <ul class="flex h-full items-center gap-7">
            @foreach ($links as $link)
                <li class="h-full">
                    <a
                        href="{{ $link['href'] }}"
                        wire:navigate
                        @if ($link['active']) aria-current="page" @endif
                        @class([
                            'relative flex h-full items-center text-sm font-medium transition-colors hover:text-primary',
                            $link['active'] ? 'text-primary after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:rounded-full after:bg-primary' : 'text-foreground/80',
                        ])
                    >
                        {{ $link['label'] }}
                    </a>
                </li>
            @endforeach
        </ul>

        <a href="{{ route('offers') }}" wire:navigate class="ml-auto flex items-center gap-1.5 text-sm font-semibold text-gold hover:text-gold/80">
            <x-lucide-tag class="size-4" /> Today&apos;s offers
        </a>
    </div>
</nav>
