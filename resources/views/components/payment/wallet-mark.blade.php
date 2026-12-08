{{-- Brand mark for a payment method: COD SVG or official bKash / Nagad / Rocket PNGs in public/assets/payment. --}}
@props(['method'])

@php
    $method = (string) $method;
    $src = match ($method) {
        'bkash' => asset('assets/payment/bkash.png'),
        'nagad' => asset('assets/payment/nagad.png'),
        'rocket' => asset('assets/payment/rocket.png'),
        default => null,
    };
    $label = match ($method) {
        'bkash' => 'bKash',
        'nagad' => 'Nagad',
        'rocket' => 'Rocket',
        default => 'Cash on delivery',
    };
@endphp

@if ($src)
    <img
        src="{{ $src }}"
        alt="{{ $label }}"
        {{ $attributes->twMerge('size-9 shrink-0 rounded-lg object-cover') }}
    />
@else
    <x-payment.icons.cod {{ $attributes }} />
@endif
