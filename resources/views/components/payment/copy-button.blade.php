{{-- Copies `value` to the clipboard and shows "Copied" for a moment. --}}
@props(['value', 'label'])

<x-ui.button
    {{ $attributes }}
    variant="outline"
    size="sm"
    class="h-7 gap-1 px-2 text-xs"
    aria-label="Copy {{ $label }}"
    x-data="{
        copied: false,
        timer: null,
        async copy(value) {
            try {
                await navigator.clipboard.writeText(value)
                this.copied = true
                clearTimeout(this.timer)
                this.timer = setTimeout(() => (this.copied = false), 1800)
            } catch {
                window.toast.error(`Couldn't copy. Please copy it manually.`)
            }
        },
    }"
    x-on:click="copy({{ \Illuminate\Support\Js::from((string) $value) }})"
>
    <x-lucide-check class="size-3.5 text-primary" x-show="copied" x-cloak />
    <x-lucide-copy class="size-3.5" x-show="!copied" />
    <span x-text="copied ? 'Copied' : 'Copy'">Copy</span>
</x-ui.button>
