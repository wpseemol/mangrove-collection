<div>
    <x-auth.shell title="Forgot your password?" subtitle="Enter your email and we'll send you a link to reset it.">
        @if (! $methods['password'])
            <div class="text-center">
                <p class="text-sm text-foreground/80">Password sign-in is turned off for customers{{ $methods['google'] ? ', so there is no password to reset. Sign in with Google instead.' : '.' }}</p>
                <x-ui.button :href="route('login')" wire:navigate variant="link" class="mt-4">Back to log in</x-ui.button>
            </div>
        @elseif ($status)
            <div class="text-center">
                <x-lucide-mail-check class="mx-auto mb-3 size-12 text-primary" />
                <p class="text-sm text-foreground/80">{{ $status }}</p>
                <x-ui.button :href="route('login')" wire:navigate variant="link" class="mt-4">Back to log in</x-ui.button>
            </div>
        @else
            <form wire:submit="sendLink" class="space-y-4">
                <x-form-field id="email" label="Email" :error="$errors->first('email')">
                    <x-ui.input id="email" type="email" wire:model="email" autocomplete="email" required :invalid="$errors->has('email')" />
                </x-form-field>
                <x-ui.button type="submit" size="lg" class="w-full" wire:loading.attr="disabled" wire:target="sendLink">
                    <x-lucide-loader-circle class="size-4 animate-spin" wire:loading wire:target="sendLink" />
                    Send reset link
                </x-ui.button>
                <p class="text-center text-sm text-muted-foreground">
                    Remembered it?
                    <a href="{{ route('login') }}" wire:navigate class="font-medium text-primary hover:underline">Log in</a>
                </p>
            </form>
        @endif
    </x-auth.shell>
</div>
