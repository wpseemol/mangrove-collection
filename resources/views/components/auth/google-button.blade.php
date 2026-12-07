{{--
    "Continue with Google": a full-page link into the server-side OAuth flow. Renders nothing unless Google
    sign-in is switched on and configured. `redirect` is the same-site path to land on after signing in.
--}}
@props(['label' => 'Continue with Google', 'divider' => true, 'redirect' => null])

@if (app(\App\Services\AuthService::class)->googleConfigured())
    @if ($divider)
        <div class="my-5 flex items-center gap-3 text-xs text-muted-foreground uppercase">
            <span class="h-px flex-1 bg-border"></span> or <span class="h-px flex-1 bg-border"></span>
        </div>
    @endif
    <div x-data="{ pending: false }" x-on:pageshow.window="pending = false">
        <x-ui.button
            :href="route('auth.google.redirect', array_filter(['redirect' => $redirect]))"
            variant="outline"
            size="lg"
            class="w-full"
            x-on:click="pending = true"
            x-bind:aria-disabled="pending"
        >
            <x-lucide-loader-circle class="size-4 animate-spin" x-show="pending" x-cloak />
            <svg viewBox="0 0 24 24" class="size-4" aria-hidden="true" x-show="! pending">
                <path fill="#EA4335" d="M12 10.2v3.9h5.5c-.2 1.3-1.6 3.8-5.5 3.8-3.3 0-6-2.7-6-6.1s2.7-6.1 6-6.1c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.8 3.2 14.6 2.2 12 2.2 6.6 2.2 2.2 6.6 2.2 12s4.4 9.8 9.8 9.8c5.7 0 9.4-4 9.4-9.6 0-.6-.1-1.1-.2-1.6H12z" />
                <path fill="#34A853" d="M3.3 7.4l3.2 2.3C7.4 7.6 9.5 6 12 6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.8 3.2 14.6 2.2 12 2.2 8.2 2.2 4.9 4.3 3.3 7.4z" opacity=".9" />
                <path fill="#FBBC05" d="M12 21.8c2.5 0 4.7-.8 6.3-2.3l-2.9-2.4c-.8.6-1.9 1-3.4 1-3.9 0-5.3-2.6-5.5-3.8l-3.2 2.5c1.6 3.1 4.9 5 8.7 5z" opacity=".9" />
            </svg>
            {{ $label }}
        </x-ui.button>
    </div>
@endif
