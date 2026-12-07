@props(['n'])

<li class="flex gap-3">
    <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary">{{ $n }}</span>
    <div class="min-w-0 flex-1 pt-0.5 text-foreground/80">{{ $slot }}</div>
</li>
