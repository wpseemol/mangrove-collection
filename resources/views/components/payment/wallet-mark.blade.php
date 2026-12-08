{{-- Brand mark for a payment method: COD / bKash / Nagad / Rocket. --}}
@props(['method'])

@php
    $icon = match ((string) $method) {
        'bkash' => 'payment.icons.bkash',
        'nagad' => 'payment.icons.nagad',
        'rocket' => 'payment.icons.rocket',
        default => 'payment.icons.cod',
    };
@endphp

<x-dynamic-component :component="$icon" {{ $attributes }} />
