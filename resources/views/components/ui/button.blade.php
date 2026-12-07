{{-- shadcn/ui Button. Renders an <a> when `href` is set (add `wire:navigate` for SPA links). --}}
@props(['variant' => 'default', 'size' => 'default', 'href' => null, 'type' => 'button'])

@php
    $base = "group/button inline-flex shrink-0 items-center justify-center rounded-lg border border-transparent bg-clip-padding text-sm font-medium whitespace-nowrap transition-all outline-none select-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50 active:not-aria-[haspopup]:translate-y-px disabled:pointer-events-none disabled:opacity-50 aria-disabled:pointer-events-none aria-disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-3 aria-invalid:ring-destructive/20 [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-4";

    $variants = [
        'default' => 'bg-primary text-primary-foreground hover:bg-primary/90',
        'outline' => 'border-border bg-background hover:bg-muted hover:text-foreground aria-expanded:bg-muted aria-expanded:text-foreground',
        'secondary' => 'bg-secondary text-secondary-foreground hover:bg-[color-mix(in_oklch,var(--secondary),var(--foreground)_5%)] aria-expanded:bg-secondary aria-expanded:text-secondary-foreground',
        'ghost' => 'hover:bg-muted hover:text-foreground aria-expanded:bg-muted aria-expanded:text-foreground',
        'destructive' => 'bg-destructive/10 text-destructive hover:bg-destructive/20 focus-visible:border-destructive/40 focus-visible:ring-destructive/20',
        'link' => 'text-primary underline-offset-4 hover:underline',
    ];

    $sizes = [
        'default' => 'h-9 gap-1.5 px-4',
        'xs' => "h-6 gap-1 rounded-[min(var(--radius-md),10px)] px-2 text-xs [&_svg:not([class*='size-'])]:size-3",
        'sm' => "h-8 gap-1 rounded-[min(var(--radius-md),12px)] px-3 text-[0.8rem] [&_svg:not([class*='size-'])]:size-3.5",
        'lg' => 'h-11 gap-2 px-6 text-[15px]',
        'icon' => 'size-9',
        'icon-xs' => "size-6 rounded-[min(var(--radius-md),10px)] [&_svg:not([class*='size-'])]:size-3",
        'icon-sm' => 'size-7 rounded-[min(var(--radius-md),12px)]',
        'icon-lg' => 'size-11',
    ];

    $attributes = $attributes->twMerge($base, $variants[$variant] ?? $variants['default'], $sizes[$size] ?? $sizes['default']);
@endphp

@if ($href !== null)
    <a href="{{ $href }}" data-slot="button" {{ $attributes }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" data-slot="button" {{ $attributes }}>{{ $slot }}</button>
@endif
