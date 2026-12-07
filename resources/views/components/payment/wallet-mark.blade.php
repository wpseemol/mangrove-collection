{{-- Small coloured tile for a payment method: "COD" or the wallet's initials in its brand colour. --}}
@props(['method'])

@if (! \App\Support\Wallets::isWallet($method))
    <span {{ $attributes->twMerge('flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-[11px] font-bold text-primary') }}>COD</span>
@else
    @php($wallet = \App\Support\Wallets::get($method))
    <span
        {{ $attributes->twMerge('flex size-9 shrink-0 items-center justify-center rounded-lg text-[11px] font-bold text-white') }}
        style="background-color: {{ $wallet['color'] }}"
        aria-hidden="true"
    >{{ mb_substr($wallet['name'], 0, 2) }}</span>
@endif
