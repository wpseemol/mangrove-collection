{{--
    Storefront social sign-in buttons for every provider the admin has switched on and configured.
    `redirect` is the same-site path to land on after signing in. Renders nothing when none are ready.
--}}
@props(['divider' => true, 'redirect' => null, 'signup' => false])

@php
    $methods = app(\App\Services\AuthService::class)->loginMethods();
    $providers = array_values(array_filter([
        $methods['google'] ? [
            'key' => 'google',
            'label' => $signup ? 'Sign up with Google' : 'Continue with Google',
            'icon' => 'google',
        ] : null,
        $methods['facebook'] ? [
            'key' => 'facebook',
            'label' => $signup ? 'Sign up with Facebook' : 'Continue with Facebook',
            'icon' => 'facebook',
        ] : null,
        $methods['twitter'] ? [
            'key' => 'twitter',
            'label' => $signup ? 'Sign up with X' : 'Continue with X',
            'icon' => 'twitter',
        ] : null,
    ]));
@endphp

@if ($providers !== [])
    @if ($divider)
        <div class="my-5 flex items-center gap-3 text-xs text-muted-foreground uppercase">
            <span class="h-px flex-1 bg-border"></span> or <span class="h-px flex-1 bg-border"></span>
        </div>
    @endif

    <div class="space-y-3" x-data="{ pending: null }" x-on:pageshow.window="pending = null">
        @foreach ($providers as $provider)
            <x-ui.button
                :href="route('auth.social.redirect', array_filter(['provider' => $provider['key'], 'redirect' => $redirect]))"
                variant="outline"
                size="lg"
                class="w-full"
                x-on:click="pending = '{{ $provider['key'] }}'"
                x-bind:aria-disabled="pending !== null"
            >
                <x-lucide-loader-circle class="size-4 animate-spin" x-show="pending === '{{ $provider['key'] }}'" x-cloak />
                <span x-show="pending !== '{{ $provider['key'] }}'" class="contents">
                    @if ($provider['icon'] === 'google')
                        <svg viewBox="0 0 24 24" class="size-4" aria-hidden="true">
                            <path fill="#EA4335" d="M12 10.2v3.9h5.5c-.2 1.3-1.6 3.8-5.5 3.8-3.3 0-6-2.7-6-6.1s2.7-6.1 6-6.1c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.8 3.2 14.6 2.2 12 2.2 6.6 2.2 2.2 6.6 2.2 12s4.4 9.8 9.8 9.8c5.7 0 9.4-4 9.4-9.6 0-.6-.1-1.1-.2-1.6H12z" />
                            <path fill="#34A853" d="M3.3 7.4l3.2 2.3C7.4 7.6 9.5 6 12 6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.8 3.2 14.6 2.2 12 2.2 8.2 2.2 4.9 4.3 3.3 7.4z" opacity=".9" />
                            <path fill="#FBBC05" d="M12 21.8c2.5 0 4.7-.8 6.3-2.3l-2.9-2.4c-.8.6-1.9 1-3.4 1-3.9 0-5.3-2.6-5.5-3.8l-3.2 2.5c1.6 3.1 4.9 5 8.7 5z" opacity=".9" />
                        </svg>
                    @elseif ($provider['icon'] === 'facebook')
                        <svg viewBox="0 0 24 24" class="size-4" aria-hidden="true" fill="#1877F2">
                            <path d="M24 12.07C24 5.4 18.63 0 12 0S0 5.4 0 12.07C0 18.1 4.39 23.1 10.13 24v-8.44H7.08v-3.49h3.05V9.41c0-3.02 1.8-4.7 4.54-4.7 1.31 0 2.68.24 2.68.24v2.95h-1.51c-1.49 0-1.95.93-1.95 1.88v2.26h3.32l-.53 3.49h-2.79V24C19.61 23.1 24 18.1 24 12.07z" />
                        </svg>
                    @else
                        <svg viewBox="0 0 24 24" class="size-4" aria-hidden="true" fill="currentColor">
                            <path d="M18.244 2H21.5l-6.92 7.91L22.5 22h-6.59l-5.16-6.74L4.5 22H1.24l7.4-8.46L1.5 2h6.75l4.66 6.17L18.244 2zm-1.16 18h1.82L7.01 3.94H5.06L17.084 20z" />
                        </svg>
                    @endif
                </span>
                {{ $provider['label'] }}
            </x-ui.button>
        @endforeach
    </div>
@endif
