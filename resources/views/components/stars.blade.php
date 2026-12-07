{{-- Read-only stars; fractional ratings fill the last star partially. --}}
@props(['value' => 0, 'starClass' => 'size-4'])

<span {{ $attributes->twMerge('inline-flex items-center gap-0.5') }} role="img" aria-label="Rated {{ number_format((float) $value, 1) }} out of 5">
    @foreach (range(1, 5) as $star)
        @php($fill = max(0, min(1, (float) $value - $star + 1)))
        <span class="relative inline-block {{ $starClass }}">
            <svg viewBox="0 0 24 24" class="absolute inset-0 size-full text-gold/30" fill="currentColor" aria-hidden="true"><path d="M11.525 2.295a.53.53 0 0 1 .95 0l2.31 4.679a2.123 2.123 0 0 0 1.595 1.16l5.166.756a.53.53 0 0 1 .294.904l-3.736 3.638a2.123 2.123 0 0 0-.611 1.878l.882 5.14a.53.53 0 0 1-.771.56l-4.618-2.428a2.122 2.122 0 0 0-1.973 0L6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.122 2.122 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.122 2.122 0 0 0 1.597-1.16z"/></svg>
            @if ($fill > 0)
                <span class="absolute inset-0 overflow-hidden" style="width: {{ $fill * 100 }}%">
                    <svg viewBox="0 0 24 24" class="size-full min-w-full text-gold" style="width: 100%; min-width: 100%" fill="currentColor" aria-hidden="true"><path d="M11.525 2.295a.53.53 0 0 1 .95 0l2.31 4.679a2.123 2.123 0 0 0 1.595 1.16l5.166.756a.53.53 0 0 1 .294.904l-3.736 3.638a2.123 2.123 0 0 0-.611 1.878l.882 5.14a.53.53 0 0 1-.771.56l-4.618-2.428a2.122 2.122 0 0 0-1.973 0L6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.122 2.122 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.122 2.122 0 0 0 1.597-1.16z"/></svg>
                </span>
            @endif
        </span>
    @endforeach
</span>
