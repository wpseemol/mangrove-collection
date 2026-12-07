{{-- Password field with a show/hide toggle. Attributes (id, wire:model, autocomplete...) go to the <input>. --}}
@props(['invalid' => false])

<div class="relative" x-data="{ visible: false }">
    <x-ui.input
        type="password"
        x-bind:type="visible ? 'text' : 'password'"
        :invalid="$invalid"
        {{ $attributes->twMerge('pr-10') }}
    />
    <button
        type="button"
        x-on:click="visible = ! visible"
        x-bind:aria-label="visible ? 'Hide password' : 'Show password'"
        aria-label="Show password"
        class="absolute inset-y-0 right-0 flex w-10 items-center justify-center text-muted-foreground hover:text-foreground"
    >
        <x-lucide-eye class="size-4" x-show="! visible" />
        <x-lucide-eye-off class="size-4" x-show="visible" x-cloak />
    </button>
</div>
