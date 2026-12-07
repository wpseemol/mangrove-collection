@props(['title', 'description' => null])

<section {{ $attributes->twMerge('rounded-2xl border bg-card p-6') }}>
    <h2 class="text-lg font-semibold text-foreground">{{ $title }}</h2>
    @if ($description)
        <p class="mt-1 text-sm text-muted-foreground">{{ $description }}</p>
    @endif
    <div class="mt-5">{{ $slot }}</div>
</section>
