<div>
    <x-auth.shell title="Choose a new password" subtitle="Your new password must be at least 8 characters.">
        @if ($token === '')
            <x-ui.alert variant="destructive">
                This reset link is invalid.
                <a href="{{ route('password.request') }}" wire:navigate class="underline">Request a new one</a>.
            </x-ui.alert>
        @elseif ($done)
            <div class="text-center">
                <x-lucide-circle-check class="mx-auto mb-3 size-12 text-primary" />
                <p class="text-sm text-foreground/80">Your password has been reset. You can now log in with your new password.</p>
                <x-ui.button :href="route('login')" wire:navigate class="mt-5">Log in</x-ui.button>
            </div>
        @else
            <form wire:submit="resetPassword" class="space-y-4">
                <x-form-field id="email" label="Email" :error="$errors->first('email') ?: $errors->first('token')">
                    <x-ui.input id="email" type="email" wire:model="email" autocomplete="email" required :invalid="$errors->has('email')" />
                </x-form-field>
                <x-form-field id="password" label="New password" :error="$errors->first('password')">
                    <x-auth.password-input id="password" wire:model="password" autocomplete="new-password" minlength="8" required :invalid="$errors->has('password')" />
                </x-form-field>
                <x-form-field id="password_confirmation" label="Confirm new password">
                    <x-auth.password-input id="password_confirmation" wire:model="password_confirmation" autocomplete="new-password" required />
                </x-form-field>
                <x-ui.button type="submit" size="lg" class="w-full" wire:loading.attr="disabled" wire:target="resetPassword">
                    <x-lucide-loader-circle class="size-4 animate-spin" wire:loading wire:target="resetPassword" />
                    Reset password
                </x-ui.button>
            </form>
        @endif
    </x-auth.shell>
</div>
