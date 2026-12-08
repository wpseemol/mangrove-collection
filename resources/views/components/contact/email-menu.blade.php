{{-- Click for Open email / Copy email. --}}
@props([
    'value',
    'tone' => 'dark',
    'placement' => 'top',
    'copiedClass' => null,
])

@php
    $copiedClass ??= $tone === 'dark' ? 'text-brand' : 'text-primary';
    $menuPosition = $placement === 'bottom' ? 'top-full left-0 mt-2' : 'bottom-full left-0 mb-2';
    $menuSurface = $tone === 'dark'
        ? 'border-white/15 bg-forest shadow-lg shadow-black/30'
        : 'border bg-card text-foreground shadow-lg shadow-black/10';
    $menuItem = $tone === 'dark'
        ? 'text-white/85 hover:bg-white/10 hover:text-white'
        : 'text-foreground hover:bg-muted';
    $menuIcon = $tone === 'dark' ? 'text-brand' : 'text-primary';
@endphp

<div
    {{ $attributes->twMerge('relative') }}
    x-data="{
        open: false,
        copied: false,
        timer: null,
        async copy() {
            try {
                await navigator.clipboard.writeText(@js((string) $value))
                this.copied = true
                this.open = false
                clearTimeout(this.timer)
                this.timer = setTimeout(() => (this.copied = false), 1800)
            } catch {
                window.toast?.error(`Couldn't copy. Please copy it manually.`)
            }
        },
    }"
>
    <button
        type="button"
        class="text-left"
        title="Email options"
        aria-label="Email options"
        aria-haspopup="menu"
        x-bind:aria-expanded="open.toString()"
        x-on:click="open = !open"
    >
        @if ($slot->isNotEmpty())
            {{ $slot }}
        @else
            <span x-show="!copied">{{ $value }}</span>
            <span x-show="copied" x-cloak class="{{ $copiedClass }}">Copied!</span>
        @endif
    </button>
    <div
        x-show="open"
        x-cloak
        x-on:click.outside="open = false"
        x-on:keydown.escape.window="open = false"
        role="menu"
        class="absolute z-20 min-w-44 overflow-hidden rounded-lg {{ $menuPosition }} {{ $menuSurface }}"
    >
        <a
            href="mailto:{{ $value }}"
            role="menuitem"
            class="flex items-center gap-2 px-3 py-2 text-sm transition-colors {{ $menuItem }}"
            x-on:click="open = false"
        >
            <x-lucide-mail class="size-3.5 shrink-0 {{ $menuIcon }}" />
            Open email
        </a>
        <button
            type="button"
            role="menuitem"
            class="flex w-full items-center gap-2 px-3 py-2 text-left text-sm transition-colors {{ $menuItem }}"
            x-on:click="copy()"
        >
            <x-lucide-copy class="size-3.5 shrink-0 {{ $menuIcon }}" />
            Copy email
        </button>
    </div>
</div>
