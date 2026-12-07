{{--
    Slide-over panel (shadcn Sheet look) driven by an Alpine boolean in the surrounding scope.

    <div x-data="{ menu: false }">
        <button @click="menu = true">Menu</button>
        <x-ui.sheet model="menu" side="left" title="Menu">...</x-ui.sheet>
    </div>
--}}
@props(['model' => 'open', 'side' => 'right', 'title' => null, 'description' => null, 'closeButton' => true])

@php
    $position = [
        'right' => 'inset-y-0 right-0 h-full w-3/4 border-l sm:max-w-sm',
        'left' => 'inset-y-0 left-0 h-full w-3/4 border-r sm:max-w-sm',
        'top' => 'inset-x-0 top-0 h-auto border-b',
        'bottom' => 'inset-x-0 bottom-0 h-auto border-t',
    ][$side];

    $hidden = [
        'right' => 'translate-x-full',
        'left' => '-translate-x-full',
        'top' => '-translate-y-full',
        'bottom' => 'translate-y-full',
    ][$side];
@endphp

<template x-teleport="body">
    <div x-show="{{ $model }}" x-on:keydown.escape.window="{{ $model }} = false" class="fixed inset-0 z-50" role="dialog" aria-modal="true" x-cloak>
        <div
            x-show="{{ $model }}"
            x-transition.opacity.duration.200ms
            x-on:click="{{ $model }} = false"
            class="fixed inset-0 bg-black/10 supports-backdrop-filter:backdrop-blur-xs"
        ></div>

        <div
            x-show="{{ $model }}"
            x-trap.noscroll="{{ $model }}"
            x-transition:enter="transition duration-200 ease-in-out"
            x-transition:enter-start="{{ $hidden }}"
            x-transition:leave="transition duration-200 ease-in-out"
            x-transition:leave-end="{{ $hidden }}"
            data-slot="sheet-content"
            {{ $attributes->twMerge('fixed z-50 flex flex-col gap-4 bg-popover bg-clip-padding text-sm text-popover-foreground shadow-lg outline-none', $position) }}
        >
            @if ($title || $description)
                <div data-slot="sheet-header" class="flex flex-col gap-0.5 p-4">
                    @if ($title)
                        <h2 class="font-heading text-base font-medium text-foreground">{{ $title }}</h2>
                    @endif
                    @if ($description)
                        <p class="text-sm text-muted-foreground">{{ $description }}</p>
                    @endif
                </div>
            @endif

            {{ $slot }}

            @if ($closeButton)
                <x-ui.button variant="ghost" size="icon-sm" class="absolute top-3 right-3" x-on:click="{{ $model }} = false">
                    <x-lucide-x />
                    <span class="sr-only">Close</span>
                </x-ui.button>
            @endif
        </div>
    </div>
</template>
