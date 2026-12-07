<header class="sticky top-0 z-40 border-b bg-background/95 backdrop-blur">
    <div class="container flex h-16 items-center justify-between">
        <x-logo />
        <a href="{{ route('cart') }}" wire:navigate class="relative" x-data="{ count: {{ Site::cartCount() }} }" x-on:cart-updated.window="count = $event.detail.count">
            <x-lucide-shopping-bag class="size-6" />
            <span x-show="count > 0" x-text="count" class="absolute -top-2 -right-2 rounded-full bg-brand px-1.5 text-[10px] text-white"></span>
        </a>
    </div>
</header>
