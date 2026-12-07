<div>
    <x-auth.switcher mode="register" :redirect="$redirect">
        @if ($methods['none'])
            <x-auth.sign-in-unavailable />
        @elseif (! $methods['password'])
            <x-auth.google-button label="Sign up with Google" :divider="false" :redirect="$redirect" />
            <p class="mt-6 text-center text-sm text-muted-foreground">
                Already have an account?
                <a href="{{ route('login', array_filter(['redirect' => $redirect])) }}" wire:navigate.preserve-scroll class="font-medium text-primary hover:underline">Log in</a>
            </p>
        @else
            @error('form')
                <x-ui.alert variant="destructive" class="mb-4">{{ $message }}</x-ui.alert>
            @enderror
            <form wire:submit="register" class="space-y-4">
                <x-form-field id="register-name" label="Full name" required :error="$errors->first('name')">
                    <x-ui.input id="register-name" wire:model="name" autocomplete="name" required :invalid="$errors->has('name')" />
                </x-form-field>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form-field id="register-email" label="Email" required :error="$errors->first('email')">
                        <x-ui.input id="register-email" type="email" wire:model="email" autocomplete="email" required :invalid="$errors->has('email')" />
                    </x-form-field>
                    <x-form-field id="register-phone" label="Phone" :error="$errors->first('phone')">
                        <x-ui.input id="register-phone" type="tel" wire:model="phone" autocomplete="tel" placeholder="01XXXXXXXXX" :invalid="$errors->has('phone')" />
                    </x-form-field>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form-field id="register-password" label="Password" required :error="$errors->first('password')">
                        <x-auth.password-input id="register-password" wire:model="password" autocomplete="new-password" minlength="8" required :invalid="$errors->has('password')" />
                    </x-form-field>
                    <x-form-field id="register-password_confirmation" label="Confirm password" required>
                        <x-auth.password-input id="register-password_confirmation" wire:model="password_confirmation" autocomplete="new-password" required />
                    </x-form-field>
                </div>
                <x-ui.button type="submit" size="lg" class="w-full" wire:loading.attr="disabled" wire:target="register">
                    <x-lucide-loader-circle class="size-4 animate-spin" wire:loading wire:target="register" />
                    Create account
                </x-ui.button>
            </form>

            <x-auth.google-button label="Sign up with Google" :redirect="$redirect" />

            <p class="mt-6 text-center text-sm text-muted-foreground">
                Already have an account?
                <a href="{{ route('login', array_filter(['redirect' => $redirect])) }}" wire:navigate.preserve-scroll class="font-medium text-primary hover:underline">Log in</a>
            </p>
        @endif
    </x-auth.switcher>
</div>
