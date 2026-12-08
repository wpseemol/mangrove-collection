{{-- Click to copy a phone number; briefly shows "Copied!". --}}
@props([
    'value',
    'copiedClass' => 'text-brand',
])

<button
    type="button"
    title="Copy phone number"
    aria-label="Copy phone number"
    x-data="{
        copied: false,
        timer: null,
        async copy() {
            try {
                await navigator.clipboard.writeText(@js((string) $value))
                this.copied = true
                clearTimeout(this.timer)
                this.timer = setTimeout(() => (this.copied = false), 1800)
            } catch {
                window.toast?.error(`Couldn't copy. Please copy it manually.`)
            }
        },
    }"
    x-on:click="copy()"
    {{ $attributes->twMerge('text-left') }}
>
    @if ($slot->isNotEmpty())
        {{ $slot }}
    @else
        <span x-show="!copied">{{ $value }}</span>
        <span x-show="copied" x-cloak class="{{ $copiedClass }}">Copied!</span>
    @endif
</button>
