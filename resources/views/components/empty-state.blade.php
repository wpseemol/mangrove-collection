{{-- `icon` is a Lucide icon name, e.g. icon="package-search". The slot holds the action (button/link). --}}
@props(['icon' => 'package-search', 'title', 'description' => null])

<div {{ $attributes->twMerge('flex flex-col items-center justify-center rounded-2xl border border-dashed bg-surface/60 px-6 py-16 text-center') }}>
    <div class="mb-5 flex size-16 items-center justify-center rounded-full bg-card text-primary shadow-sm ring-1 ring-border">
        <x-dynamic-component :component="'lucide-'.$icon" class="size-7" stroke-width="1.6" />
    </div>
    <h3 class="font-heading text-xl font-semibold text-foreground">{{ $title }}</h3>
    @if ($description)
        <p class="mt-2 max-w-sm text-sm text-muted-foreground">{{ $description }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-6">{{ $slot }}</div>
    @endif
</div>
