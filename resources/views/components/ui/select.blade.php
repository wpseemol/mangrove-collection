{{-- Native <select> styled like the shadcn SelectTrigger. Pass <option>s in the slot. --}}
@props(['invalid' => false])

<div class="relative">
    <select
        data-slot="select"
        @if ($invalid) aria-invalid="true" @endif
        {{ $attributes->twMerge('h-10 w-full min-w-0 appearance-none rounded-lg border border-input bg-card py-1 pr-9 pl-3 text-base transition-colors outline-none focus-visible:border-primary/60 focus-visible:ring-3 focus-visible:ring-primary/15 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-3 aria-invalid:ring-destructive/20 md:text-sm') }}
    >{{ $slot }}</select>
    <x-lucide-chevron-down class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground" />
</div>
