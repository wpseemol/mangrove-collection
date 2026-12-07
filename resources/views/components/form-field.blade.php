{{--
    Label + control + error message. Pass the error explicitly or let it read the Laravel/Livewire error bag:
    <x-form-field id="phone" label="Phone" required :error="$errors->first('phone')"><x-ui.input id="phone" wire:model="phone" /></x-form-field>
--}}
@props(['id', 'label', 'error' => null, 'required' => false, 'hint' => null])

<div {{ $attributes->twMerge('space-y-1.5') }}>
    <div class="flex items-center justify-between gap-2">
        <x-ui.label :for="$id" class="text-sm text-foreground">
            {{ $label }}@if ($required)<span class="text-destructive">*</span>@endif
        </x-ui.label>
        {{ $hint }}
    </div>
    {{ $slot }}
    @if ($error)
        <p id="{{ $id }}-error" class="text-xs text-destructive">{{ $error }}</p>
    @endif
</div>
