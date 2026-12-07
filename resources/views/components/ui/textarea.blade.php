@props(['invalid' => false])

<textarea
    data-slot="textarea"
    @if ($invalid) aria-invalid="true" @endif
    {{ $attributes->twMerge('flex field-sizing-content min-h-16 w-full rounded-lg border border-input bg-transparent px-2.5 py-2 text-base transition-colors outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:bg-input/50 disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-3 aria-invalid:ring-destructive/20 md:text-sm') }}
>{{ $slot }}</textarea>
