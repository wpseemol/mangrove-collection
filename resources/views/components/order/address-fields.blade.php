{{--
    Delivery address inputs (name, phone, email, division, district/city, area, landmark, full address),
    bound with wire:model to a Livewire array property:

      <x-order.address-fields model="address" />               wire:model="address.name", errors from $errors->first('address.name')
      <x-order.address-fields model="form" id-prefix="edit" />

    Props:
      model         Livewire array property holding the fields; each input binds to "{model}.{field}". Default "address".
      error-prefix  Error-bag prefix used to look up messages ("{errorPrefix}.{field}"). Defaults to `model`;
                    pass "" when the errors are keyed by the bare field name.
      id-prefix     Prefix for the input ids ("{idPrefix}-{field}"). Default "address".
--}}
@props(['model' => 'address', 'errorPrefix' => null, 'idPrefix' => 'address'])

@php
    $errorPrefix ??= $model;
    $errorFor = fn (string $field) => $errors->first($errorPrefix === '' ? $field : $errorPrefix.'.'.$field) ?: null;
@endphp

<div {{ $attributes->twMerge('grid gap-4 sm:grid-cols-2') }}>
    <x-form-field :id="$idPrefix.'-name'" label="Full name" required :error="$errorFor('name')">
        <x-ui.input id="{{ $idPrefix }}-name" wire:model="{{ $model }}.name" :invalid="(bool) $errorFor('name')" autocomplete="name" placeholder="Your name" />
    </x-form-field>
    <x-form-field :id="$idPrefix.'-phone'" label="Phone number" required :error="$errorFor('phone')">
        <x-ui.input id="{{ $idPrefix }}-phone" wire:model="{{ $model }}.phone" :invalid="(bool) $errorFor('phone')" type="tel" autocomplete="tel" placeholder="01XXXXXXXXX" />
    </x-form-field>
    <x-form-field :id="$idPrefix.'-email'" label="Email" :error="$errorFor('email')" class="sm:col-span-2">
        <x-ui.input id="{{ $idPrefix }}-email" wire:model="{{ $model }}.email" :invalid="(bool) $errorFor('email')" type="email" autocomplete="email" placeholder="you@example.com" />
    </x-form-field>
    <x-form-field :id="$idPrefix.'-region'" label="Division" :error="$errorFor('region')">
        <x-ui.input id="{{ $idPrefix }}-region" wire:model="{{ $model }}.region" :invalid="(bool) $errorFor('region')" autocomplete="address-level1" placeholder="e.g. Khulna" />
    </x-form-field>
    <x-form-field :id="$idPrefix.'-city'" label="District / City" :error="$errorFor('city')">
        <x-ui.input id="{{ $idPrefix }}-city" wire:model="{{ $model }}.city" :invalid="(bool) $errorFor('city')" autocomplete="address-level2" placeholder="e.g. Satkhira" />
    </x-form-field>
    <x-form-field :id="$idPrefix.'-zone'" label="Area / Thana" :error="$errorFor('zone')">
        <x-ui.input id="{{ $idPrefix }}-zone" wire:model="{{ $model }}.zone" :invalid="(bool) $errorFor('zone')" placeholder="e.g. Shyamnagar" />
    </x-form-field>
    <x-form-field :id="$idPrefix.'-landmark'" label="Landmark" :error="$errorFor('landmark')">
        <x-ui.input id="{{ $idPrefix }}-landmark" wire:model="{{ $model }}.landmark" :invalid="(bool) $errorFor('landmark')" placeholder="Near ..." />
    </x-form-field>
    <x-form-field :id="$idPrefix.'-full_address'" label="Full address" required :error="$errorFor('full_address')" class="sm:col-span-2">
        <x-ui.textarea id="{{ $idPrefix }}-full_address" wire:model="{{ $model }}.full_address" :invalid="(bool) $errorFor('full_address')" autocomplete="street-address" rows="3" placeholder="House, road, village" />
    </x-form-field>
</div>
