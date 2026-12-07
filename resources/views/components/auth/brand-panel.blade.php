{{-- Green left-hand panel of the auth card: logo on top, the slot in the middle, selling points at the bottom. --}}
@php
    $points = [
        ['icon' => 'leaf', 'text' => 'Collected directly from the Sundarbans'],
        ['icon' => 'truck', 'text' => 'Home delivery all over Bangladesh'],
        ['icon' => 'shield-check', 'text' => 'Cash on delivery & mobile banking'],
    ];
@endphp

<div class="relative hidden flex-col justify-between overflow-hidden bg-gradient-to-br from-[#0d4a36] to-forest p-10 text-white md:flex">
    <div class="pointer-events-none absolute -top-20 -right-20 size-64 rounded-full bg-brand/25 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-24 -left-10 size-64 rounded-full bg-gold/20 blur-3xl"></div>

    <div class="relative flex items-center gap-3">
        <img src="{{ asset('assets/logo.png') }}" alt="" width="48" height="48" class="size-12 rounded-full bg-white object-contain">
        <span class="flex flex-col leading-none">
            <span class="font-heading text-xl font-semibold">Mangrove</span>
            <span class="mt-1 text-[10px] font-medium tracking-[0.32em] text-white/70 uppercase">Collection</span>
        </span>
    </div>

    {{ $slot }}

    <ul class="relative space-y-3.5 text-sm text-white/85">
        @foreach ($points as $point)
            <li class="flex items-center gap-3">
                <span class="flex size-8 items-center justify-center rounded-full bg-white/10">
                    <x-dynamic-component :component="'lucide-'.$point['icon']" class="size-4 text-gold" />
                </span>
                {{ $point['text'] }}
            </li>
        @endforeach
    </ul>
</div>
