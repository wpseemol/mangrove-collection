{{--
    Coloured order / payment status pill.
      <x-order.status-badge :status="$order['status']" />
      <x-order.status-badge kind="payment" :status="$order['payment_status']" />
--}}
@props(['status', 'kind' => 'order'])

@php
    $amber = 'bg-amber-100 text-amber-800';
    $green = 'bg-green-100 text-green-800';
    $red = 'bg-red-100 text-red-700';

    $styles = $kind === 'payment'
        ? ['pending' => $amber, 'verifying' => 'bg-sky-100 text-sky-800', 'paid' => $green, 'failed' => $red, 'refunded' => 'bg-muted text-foreground/80']
        : ['pending' => $amber, 'processing' => 'bg-blue-100 text-blue-800', 'shipped' => 'bg-indigo-100 text-indigo-800', 'delivered' => $green, 'cancelled' => $red];

    $label = $kind === 'payment' ? \App\Support\Format::paymentStatus($status) : \App\Support\Format::orderStatus($status);
@endphp

<x-ui.badge {{ $attributes->twMerge('border-0', $styles[$status] ?? '') }}>{{ $label }}</x-ui.badge>
