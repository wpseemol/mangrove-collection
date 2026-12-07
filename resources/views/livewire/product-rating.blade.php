<a href="#reviews" class="mt-2 inline-flex items-center gap-2 text-sm text-muted-foreground hover:text-primary">
    @if ($count > 0)
        <x-stars :value="$average" />
        <span class="font-medium text-foreground">{{ number_format($average, 1) }}</span>
        <span>({{ $count }} review{{ $count === 1 ? '' : 's' }})</span>
    @else
        <span>No reviews yet — be the first</span>
    @endif
</a>
