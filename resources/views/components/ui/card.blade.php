{{-- shadcn/ui Card. Compose with <x-ui.card-header>, <x-ui.card-title>, <x-ui.card-description>, <x-ui.card-content>, <x-ui.card-footer>. --}}
@props(['size' => 'default'])

<div data-slot="card" data-size="{{ $size }}" {{ $attributes->twMerge('group/card flex flex-col gap-(--card-spacing) overflow-hidden rounded-xl bg-card py-(--card-spacing) text-sm text-card-foreground ring-1 ring-foreground/10 [--card-spacing:--spacing(4)] has-data-[slot=card-footer]:pb-0 data-[size=sm]:[--card-spacing:--spacing(3)]') }}>
    {{ $slot }}
</div>
