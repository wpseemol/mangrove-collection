{{--
    Modal dialog (shadcn Dialog look) driven by an Alpine boolean in the surrounding scope.

    <div x-data="{ open: false }">                       or  x-data="{ open: $wire.entangle('showReview') }"
        <x-ui.button @click="open = true">Write a review</x-ui.button>
        <x-ui.dialog model="open" title="Write a review" description="..." class="sm:max-w-lg">
            ...content...
            <x-slot:footer>...buttons...</x-slot:footer>
        </x-ui.dialog>
    </div>
--}}
@props(['model' => 'open', 'title' => null, 'description' => null, 'closeButton' => true, 'footer' => null])

<template x-teleport="body">
    <div
        x-show="{{ $model }}"
        x-on:keydown.escape.window="{{ $model }} = false"
        class="fixed inset-0 z-50"
        role="dialog"
        aria-modal="true"
        x-cloak
    >
        <div
            x-show="{{ $model }}"
            x-transition.opacity.duration.100ms
            x-on:click="{{ $model }} = false"
            class="fixed inset-0 bg-black/10 supports-backdrop-filter:backdrop-blur-xs"
        ></div>

        <div
            x-show="{{ $model }}"
            x-trap.noscroll="{{ $model }}"
            x-transition:enter="duration-100 ease-out"
            x-transition:enter-start="scale-95 opacity-0"
            x-transition:leave="duration-100 ease-in"
            x-transition:leave-end="scale-95 opacity-0"
            data-slot="dialog-content"
            {{ $attributes->twMerge('fixed top-1/2 left-1/2 z-50 grid max-h-[calc(100dvh-2rem)] w-full max-w-[calc(100%-2rem)] -translate-x-1/2 -translate-y-1/2 gap-4 overflow-y-auto rounded-xl bg-popover p-4 text-sm text-popover-foreground ring-1 ring-foreground/10 outline-none sm:max-w-sm') }}
        >
            @if ($title || $description)
                <div data-slot="dialog-header" class="flex flex-col gap-2 pr-8">
                    @if ($title)
                        <h2 class="font-heading text-base leading-none font-medium">{{ $title }}</h2>
                    @endif
                    @if ($description)
                        <p class="text-sm text-muted-foreground">{{ $description }}</p>
                    @endif
                </div>
            @endif

            {{ $slot }}

            @if ($footer)
                <div data-slot="dialog-footer" {{ $footer->attributes->twMerge('-mx-4 -mb-4 flex flex-col-reverse gap-2 rounded-b-xl border-t bg-muted/50 p-4 sm:flex-row sm:justify-end') }}>
                    {{ $footer }}
                </div>
            @endif

            @if ($closeButton)
                <x-ui.button variant="ghost" size="icon-sm" class="absolute top-2 right-2" x-on:click="{{ $model }} = false">
                    <x-lucide-x />
                    <span class="sr-only">Close</span>
                </x-ui.button>
            @endif
        </div>
    </div>
</template>
