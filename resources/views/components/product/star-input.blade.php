{{--
    Keyboard-accessible 1–5 star picker (radio group semantics) bound to a Livewire property:
    <x-product.star-input model="rating" :invalid="$errors->has('rating')" x-on:rated="..." />
--}}
@props(['model' => 'rating', 'invalid' => false])

@php
    $labels = ['', 'Poor', 'Fair', 'Good', 'Very good', 'Excellent'];
@endphp

<div
    x-data="{
        hover: 0,
        labels: {{ Js::from($labels) }},
        get value() { return Number($wire.{{ $model }}) || 0 },
        get shown() { return this.hover || this.value },
        set(star) { $wire.{{ $model }} = star; $dispatch('rated', star) },
    }"
    {{ $attributes->twMerge('flex items-center gap-3') }}
>
    <div role="radiogroup" aria-label="Your rating" @if ($invalid) aria-invalid="true" @endif class="flex items-center gap-1" x-on:mouseleave="hover = 0">
        @foreach (range(1, 5) as $star)
            <button
                type="button"
                role="radio"
                x-bind:aria-checked="value === {{ $star }}"
                aria-label="{{ $star }} star{{ $star > 1 ? 's' : '' }} – {{ $labels[$star] }}"
                x-bind:tabindex="value === {{ $star }} || (! value && {{ $star }} === 1) ? 0 : -1"
                x-on:mouseenter="hover = {{ $star }}"
                x-on:click="set({{ $star }})"
                x-on:keydown.arrow-right.prevent="set(Math.min(5, (value || 0) + 1))"
                x-on:keydown.arrow-up.prevent="set(Math.min(5, (value || 0) + 1))"
                x-on:keydown.arrow-left.prevent="set(Math.max(1, (value || 2) - 1))"
                x-on:keydown.arrow-down.prevent="set(Math.max(1, (value || 2) - 1))"
                class="rounded-md p-0.5 transition-transform outline-none hover:scale-110 focus-visible:ring-2 focus-visible:ring-ring"
            >
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" class="size-8"
                    x-bind:class="{{ $star }} <= shown ? 'text-gold' : '{{ $invalid ? 'text-destructive/40' : 'text-muted-foreground/30' }}'"><path d="M11.525 2.295a.53.53 0 0 1 .95 0l2.31 4.679a2.123 2.123 0 0 0 1.595 1.16l5.166.756a.53.53 0 0 1 .294.904l-3.736 3.638a2.123 2.123 0 0 0-.611 1.878l.882 5.14a.53.53 0 0 1-.771.56l-4.618-2.428a2.122 2.122 0 0 0-1.973 0L6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.122 2.122 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.122 2.122 0 0 0 1.597-1.16z"/></svg>
            </button>
        @endforeach
    </div>
    <span class="text-sm font-medium text-foreground/80" x-text="labels[shown] || 'Tap to rate'">Tap to rate</span>
</div>
