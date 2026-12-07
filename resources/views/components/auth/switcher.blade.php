{{--
    Log in / sign up card (port of auth-switcher.tsx): mobile tabs, brand panel with the "switch" call to action,
    title + subtitle, and the form in the slot. `redirect` is kept on the links that switch between the two pages.
    <x-auth.switcher mode="login" :redirect="$redirect"> ...form... </x-auth.switcher>
--}}
@props(['mode' => 'login', 'redirect' => null])

@php
    $copy = [
        'login' => [
            'title' => 'Welcome back',
            'subtitle' => 'Log in to track orders and check out faster.',
            'panelTitle' => 'New to Mangrove Collection?',
            'panelText' => 'Create a free account to save your addresses, check out faster and follow every order to your door.',
            'cta' => 'Create an account',
            'switchTo' => 'register',
        ],
        'register' => [
            'title' => 'Create your account',
            'subtitle' => 'Join us for faster checkout and order tracking.',
            'panelTitle' => 'Already one of us?',
            'panelText' => 'Log in to see your orders, reuse saved addresses and get your Sundarban favourites again in seconds.',
            'cta' => 'Log in instead',
            'switchTo' => 'login',
        ],
    ][$mode];

    $fade = 'animate-in fade-in slide-in-from-bottom-2 duration-300 ease-out motion-reduce:animate-none';
    $switchUrl = fn (string $target) => route($target, array_filter(['redirect' => $redirect]));
@endphp

<div class="container py-6 sm:py-12 md:py-16">
    <div class="mx-auto mb-4 max-w-md md:hidden">
        <div class="relative grid grid-cols-2 rounded-full border bg-card p-1">
            <span
                aria-hidden="true"
                @class([
                    'absolute inset-y-1 left-1 w-[calc(50%-0.25rem)] rounded-full bg-primary shadow-md shadow-primary/30 transition-transform duration-300 ease-out motion-reduce:transition-none',
                    'translate-x-full' => $mode === 'register',
                ])
            ></span>
            @foreach (['login' => 'Log in', 'register' => 'Sign up'] as $target => $label)
                <a
                    href="{{ $switchUrl($target) }}"
                    wire:navigate.preserve-scroll
                    @if ($mode === $target) aria-current="page" @endif
                    @class([
                        'relative z-10 rounded-full py-2.5 text-center text-sm font-semibold transition-colors duration-300',
                        $mode === $target ? 'text-white' : 'text-muted-foreground',
                    ])
                >{{ $label }}</a>
            @endforeach
        </div>
    </div>

    <div class="mx-auto grid max-w-5xl overflow-hidden rounded-2xl border bg-card shadow-xl shadow-black/10 sm:rounded-3xl md:min-h-[620px] md:grid-cols-[5fr_6fr]">
        <x-auth.brand-panel>
            <div class="relative py-10 {{ $fade }}">
                <p class="text-xs font-semibold tracking-[0.2em] text-gold uppercase">From the heart of Sundarban</p>
                <h2 class="font-heading mt-3 text-3xl leading-tight font-semibold">{{ $copy['panelTitle'] }}</h2>
                <p class="mt-3 text-sm leading-relaxed text-white/75">{{ $copy['panelText'] }}</p>
                <a
                    href="{{ $switchUrl($copy['switchTo']) }}"
                    wire:navigate.preserve-scroll
                    class="group mt-6 inline-flex h-11 items-center gap-2 rounded-full border border-white/40 px-6 text-sm font-semibold transition-colors hover:bg-white hover:text-[#0d4a36]"
                >
                    {{ $copy['cta'] }}
                    <x-lucide-arrow-right class="size-4 transition-transform group-hover:translate-x-1" />
                </a>
            </div>
        </x-auth.brand-panel>

        <div class="p-6 sm:p-10 md:p-12 {{ $fade }}">
            <h1 class="font-heading text-2xl font-semibold tracking-tight text-foreground sm:text-3xl">{{ $copy['title'] }}</h1>
            <p class="mt-2 text-[15px] text-muted-foreground">{{ $copy['subtitle'] }}</p>
            <div class="mt-6 sm:mt-8">{{ $slot }}</div>
        </div>
    </div>
</div>
