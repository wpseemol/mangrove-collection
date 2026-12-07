@props(['variant' => 'default'])

@php
    $variants = [
        'default' => 'bg-primary text-primary-foreground [a]:hover:bg-primary/80',
        'secondary' => 'bg-secondary text-secondary-foreground [a]:hover:bg-secondary/80',
        'destructive' => 'bg-destructive/10 text-destructive [a]:hover:bg-destructive/20',
        'outline' => 'border-border text-foreground [a]:hover:bg-muted [a]:hover:text-muted-foreground',
        'ghost' => 'hover:bg-muted hover:text-muted-foreground',
        'link' => 'text-primary underline-offset-4 hover:underline',
    ];
@endphp

<span data-slot="badge" {{ $attributes->twMerge(
    'inline-flex h-5 w-fit shrink-0 items-center justify-center gap-1 overflow-hidden rounded-4xl border border-transparent px-2 py-0.5 text-xs font-medium whitespace-nowrap transition-all [&>svg]:pointer-events-none [&>svg]:size-3!',
    $variants[$variant] ?? $variants['default'],
) }}>{{ $slot }}</span>
