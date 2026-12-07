{{--
    Account area frame (port of account-shell.tsx): breadcrumb, profile card + side navigation, page content in the slot.
    <x-account.shell> ...page content... </x-account.shell>
--}}
@php
    $user = auth()->user();
    // Livewire updates hit /livewire/update, so the active link comes from the page the component was mounted on.
    $path = trim(\Livewire\Livewire::originalPath(), '/');
    $links = [
        ['href' => route('account'), 'path' => 'account', 'label' => 'Overview', 'icon' => 'layout-dashboard'],
        ['href' => route('account.orders'), 'path' => 'account/orders', 'label' => 'My orders', 'icon' => 'package'],
        ['href' => route('account.addresses'), 'path' => 'account/addresses', 'label' => 'Addresses', 'icon' => 'map-pin'],
        ['href' => route('account.settings'), 'path' => 'account/settings', 'label' => 'Account settings', 'icon' => 'settings'],
    ];
    $isActive = fn (string $href): bool => $href === 'account' ? $path === 'account' : str_starts_with($path, $href);
@endphp

<div class="container">
    <x-breadcrumb :items="[['label' => 'My account']]" />
    <div class="grid gap-8 md:grid-cols-[260px_1fr]">
        <aside class="h-fit overflow-hidden rounded-2xl border bg-card md:sticky md:top-28">
            <div class="flex items-center gap-3 border-b bg-surface/60 p-5">
                <x-account.avatar :src="$user?->avatar" :name="$user?->name" class="size-12 ring-2 ring-card" />
                <div class="min-w-0">
                    <p class="truncate font-medium text-foreground">{{ $user?->name }}</p>
                    <p class="truncate text-xs text-muted-foreground">{{ $user?->email }}</p>
                </div>
            </div>
            <nav class="flex gap-1 overflow-x-auto p-2 md:flex-col">
                @foreach ($links as $link)
                    <a
                        href="{{ $link['href'] }}"
                        wire:navigate
                        wire:key="account-link-{{ $link['path'] }}"
                        @if ($isActive($link['path'])) aria-current="page" @endif
                        @class([
                            'flex shrink-0 items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors',
                            'bg-secondary text-primary' => $isActive($link['path']),
                            'text-foreground/80 hover:bg-muted' => ! $isActive($link['path']),
                        ])
                    >
                        <x-dynamic-component :component="'lucide-'.$link['icon']" class="size-4" />
                        {{ $link['label'] }}
                    </a>
                @endforeach
                <form method="POST" action="{{ route('logout') }}" class="contents">
                    @csrf
                    <button
                        type="submit"
                        class="flex shrink-0 items-center gap-2.5 rounded-lg px-3 py-2.5 text-left text-sm font-medium text-foreground/80 hover:bg-destructive/10 hover:text-destructive md:mt-1 md:border-t md:pt-3"
                    >
                        <x-lucide-log-out class="size-4" />
                        Log out
                    </button>
                </form>
            </nav>
        </aside>
        <div class="min-w-0">{{ $slot }}</div>
    </div>
</div>
