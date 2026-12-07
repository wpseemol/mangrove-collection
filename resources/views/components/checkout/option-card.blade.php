{{--
    Selectable card wrapping a radio button, bound with wire:model.live:
      <x-checkout.option-card name="shipping" model="shippingId" :value="$method['id']" :checked="...">...</x-checkout.option-card>
--}}
@props(['name', 'model', 'value', 'checked' => false])

<label
    for="option-{{ $name }}-{{ $value }}"
    data-slot="label"
    {{ $attributes->twMerge(
        'flex items-center gap-2 text-sm leading-none font-medium select-none',
        'flex cursor-pointer items-start gap-3 rounded-xl border p-4 font-normal transition-colors',
        $checked ? 'border-primary bg-secondary/60 ring-1 ring-primary' : 'hover:border-primary/40',
    ) }}
>
    <x-ui.radio
        id="option-{{ $name }}-{{ $value }}"
        name="{{ $name }}"
        value="{{ $value }}"
        wire:model.live="{{ $model }}"
        class="mt-0.5"
    />
    <div class="flex-1">{{ $slot }}</div>
</label>
