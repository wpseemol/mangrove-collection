{{-- Average rating with a per-star breakdown; each bar toggles the star filter of the ProductReviews component. --}}
@props(['summary', 'activeRating' => null])

<div {{ $attributes->twMerge('space-y-4 md:sticky md:top-32 md:self-start') }}>
    <div class="flex items-center gap-4">
        <span class="text-5xl font-semibold text-foreground">{{ number_format($summary['average'], 1) }}</span>
        <div class="space-y-1">
            <x-stars :value="$summary['average']" star-class="size-5" />
            <p class="text-sm text-muted-foreground">{{ $summary['count'] }} review{{ $summary['count'] === 1 ? '' : 's' }}</p>
        </div>
    </div>
    <ul class="space-y-1.5">
        @foreach ([5, 4, 3, 2, 1] as $star)
            @php
                $total = $summary['breakdown'][$star] ?? 0;
                $percent = $summary['count'] ? (int) round($total / $summary['count'] * 100) : 0;
            @endphp
            <li wire:key="breakdown-{{ $star }}">
                <button type="button" wire:click="setRatingFilter({{ $star }})" @disabled($total === 0)
                    aria-pressed="{{ $activeRating === $star ? 'true' : 'false' }}" aria-label="Show {{ $star }} star reviews ({{ $total }})"
                    @class([
                        'flex w-full items-center gap-2.5 rounded-md px-1.5 py-1 text-xs transition-colors enabled:hover:bg-secondary disabled:cursor-default disabled:opacity-50',
                        'bg-secondary' => $activeRating === $star,
                    ])>
                    <span class="flex w-7 items-center gap-0.5 font-medium text-foreground/80">
                        {{ $star }}
                        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" class="size-3 text-gold"><path d="M11.525 2.295a.53.53 0 0 1 .95 0l2.31 4.679a2.123 2.123 0 0 0 1.595 1.16l5.166.756a.53.53 0 0 1 .294.904l-3.736 3.638a2.123 2.123 0 0 0-.611 1.878l.882 5.14a.53.53 0 0 1-.771.56l-4.618-2.428a2.122 2.122 0 0 0-1.973 0L6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.122 2.122 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.122 2.122 0 0 0 1.597-1.16z"/></svg>
                    </span>
                    <span class="h-2 flex-1 overflow-hidden rounded-full bg-muted">
                        <span class="block h-full rounded-full bg-gold" style="width: {{ $percent }}%"></span>
                    </span>
                    <span class="w-8 text-right text-muted-foreground">{{ $total }}</span>
                </button>
            </li>
        @endforeach
    </ul>
</div>
