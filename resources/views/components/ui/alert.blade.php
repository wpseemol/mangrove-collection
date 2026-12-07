{{-- shadcn Alert. Optional `title`; put an icon (e.g. <x-lucide-info />) first in the slot via the `icon` slot. --}}
@props(['variant' => 'default', 'title' => null, 'icon' => null])

<div role="alert" data-slot="alert" {{ $attributes->twMerge(
    'relative grid w-full gap-0.5 rounded-lg border px-2.5 py-2 text-left text-sm',
    $icon ? 'grid-cols-[auto_1fr] gap-x-2 *:[svg]:row-span-2 *:[svg]:size-4 *:[svg]:translate-y-0.5 *:[svg]:text-current' : '',
    $variant === 'destructive' ? 'bg-card text-destructive' : 'bg-card text-card-foreground',
) }}>
    {{ $icon }}
    @if ($title)
        <div class="font-medium {{ $icon ? 'col-start-2' : '' }}">{{ $title }}</div>
    @endif
    <div class="text-sm text-balance md:text-pretty {{ $icon ? 'col-start-2' : '' }} {{ $variant === 'destructive' ? 'text-destructive/90' : 'text-muted-foreground' }} [&_a]:underline [&_a]:underline-offset-3 [&_a]:hover:text-foreground">
        {{ $slot }}
    </div>
</div>
