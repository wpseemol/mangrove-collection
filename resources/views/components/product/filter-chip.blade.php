{{-- Pill toggle used by the review filters. --}}
@props(['active' => false])

<button type="button" aria-pressed="{{ $active ? 'true' : 'false' }}" {{ $attributes->twMerge(
    'inline-flex h-9 items-center gap-1.5 rounded-full border px-3.5 text-xs font-medium transition-colors',
    $active ? 'border-primary bg-primary text-white' : 'border-input bg-card text-foreground/80 hover:border-primary hover:text-primary',
) }}>{{ $slot }}</button>
