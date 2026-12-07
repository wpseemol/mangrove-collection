@php
    $settings = Site::settings();
    $threshold = $settings['free_shipping_threshold'] ?? null;
    $user = auth()->user();
    $staff = (bool) $user?->isStaff();
    $greeting = $user ? 'Hi, '.(explode(' ', trim($user->name))[0] ?: 'there') : 'Welcome';

    $menuLinks = [
        ['href' => route('home'), 'label' => 'Home'],
        ['href' => route('categories'), 'label' => 'Categories'],
        ['href' => route('shop'), 'label' => 'Shop'],
        ['href' => route('blog'), 'label' => 'Blog'],
        ['href' => route('about'), 'label' => 'Our story'],
        ['href' => route('contact'), 'label' => 'Contact'],
        ['href' => route('offers'), 'label' => 'Offers'],
        ['href' => route('track-order'), 'label' => 'Track order'],
    ];
@endphp

<header class="relative z-20 border-b bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/85">
    {{-- `relative` anchors the full-width search results panel. --}}
    <div class="container relative flex h-16 items-center gap-2 md:h-[72px] md:gap-3 lg:gap-8">
        <x-ui.button variant="ghost" size="icon" class="-ml-2 md:hidden" aria-label="Open menu" x-on:click="menu = true" x-bind:aria-expanded="menu">
            <x-lucide-menu class="size-5" />
        </x-ui.button>
        <x-ui.sheet model="menu" side="left" class="w-80">
            <div data-slot="sheet-header" class="flex flex-col gap-0.5 border-b p-4">
                <x-logo x-on:click="menu = false" />
            </div>
            <nav class="flex flex-col px-2">
                @foreach ($menuLinks as $link)
                    <a href="{{ $link['href'] }}" wire:navigate x-on:click="menu = false" class="rounded-lg px-3 py-3 text-[15px] font-medium text-foreground hover:bg-muted hover:text-primary">
                        {{ $link['label'] }}
                    </a>
                @endforeach
                @if ($staff)
                    <a href="{{ route('dashboard') }}" class="mt-2 flex items-center gap-2 rounded-lg bg-secondary px-3 py-3 text-[15px] font-medium text-primary">
                        <x-lucide-layout-dashboard class="size-4" /> Open dashboard
                    </a>
                @endif
                @if ($user && Route::has('logout'))
                    <form method="POST" action="{{ route('logout') }}" class="mt-2 border-t pt-2">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-3 text-left text-[15px] font-medium text-muted-foreground hover:bg-muted hover:text-destructive">
                            <x-lucide-log-out class="size-4" /> Sign out
                        </button>
                    </form>
                @endif
            </nav>
        </x-ui.sheet>

        <x-logo class="shrink-0" />

        <div class="mx-auto hidden w-full max-w-xl flex-1 md:block">
            <livewire:search-box />
        </div>

        <nav class="ml-auto flex items-center gap-1 md:ml-0" aria-label="Shortcuts">
            @if ($staff)
                @include('partials.header-action', ['href' => route('dashboard'), 'icon' => 'layout-dashboard', 'caption' => $greeting, 'label' => 'Dashboard', 'class' => 'hidden md:flex', 'external' => true])
            @else
                @include('partials.header-action', [
                    'href' => $user ? route('account') : route('login'),
                    'icon' => 'user-round',
                    'caption' => $greeting,
                    'label' => $user ? 'My account' : 'Sign in',
                    'class' => 'hidden md:flex',
                ])
                @include('partials.header-action', [
                    'href' => $user ? route('account.orders') : route('track-order'),
                    'icon' => 'package',
                    'caption' => 'Track your',
                    'label' => 'Orders',
                    'class' => 'hidden lg:flex',
                ])
            @endif
            @include('partials.header-action', [
                'href' => route('cart'),
                'icon' => 'shopping-bag',
                'caption' => Site::cartCount().' item'.(Site::cartCount() === 1 ? '' : 's'),
                'label' => Site::price(app(\App\Services\CartService::class)->subtotal()),
                'class' => 'hidden md:flex',
                'cart' => true,
            ])
        </nav>
    </div>

    <div class="container relative pb-3 md:hidden">
        <livewire:search-box />
    </div>
</header>
