@props(['icon', 'title'])

<section {{ $attributes->twMerge('rounded-3xl border bg-card p-6 sm:p-7') }}>
    <h2 class="font-heading flex items-center gap-2.5 text-lg font-semibold text-foreground">
        <span class="flex size-9 items-center justify-center rounded-xl bg-secondary text-primary">
            <x-dynamic-component :component="'lucide-'.$icon" class="size-4.5" />
        </span>
        {{ $title }}
    </h2>
    <div class="mt-5">{{ $slot }}</div>
</section>
